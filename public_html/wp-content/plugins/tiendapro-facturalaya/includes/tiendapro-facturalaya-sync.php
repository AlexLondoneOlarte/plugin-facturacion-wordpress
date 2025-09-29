<?php
if (!defined('ABSPATH')) exit;

class TiendaPro_Facturalaya_Sync {
    
    private $token;
    private $base_url = 'https://tufacturaaltoque.com/facturacion/api/';
    
    public function __construct() {
        $options = get_option(TIENDAPRO_FACTURALAYA_SETTINGS);
        $this->token = isset($options['tiendapro_facturalaya_tokem']) ? $options['tiendapro_facturalaya_tokem'] : '';
        
        if (empty($this->token)) {
            $this->log('❌ Token no configurado - Sync desactivado');
            return;
        }
        
        $this->log('🔧 Clase de sincronización inicializada');
        $this->setup_hooks();
    }
    
    private function setup_hooks() {
        // Sincronización manual desde admin
        add_action('wp_ajax_tiendapro_sync_products', array($this, 'ajax_sync_products'));
        add_action('wp_ajax_tiendapro_test_connection', array($this, 'ajax_test_connection'));
        
        $this->log('✅ Hooks de sincronización configurados');
    }
    
    /**
     * TEST: Probar conexión con API
     */
    public function ajax_test_connection() {
        if (!current_user_can('manage_options')) {
            wp_die('No tienes permisos');
        }
        
        $this->log('🧪 Iniciando test de conexión API');
        
        // Probar endpoint de número de productos
        $total_products = $this->get_total_products();
        
        if ($total_products > 0) {
            $message = "✅ Conexión exitosa. Productos en sistema: {$total_products}";
            $this->log($message);
            wp_die($message);
        } else {
            $message = "❌ No se pudo conectar con la API";
            $this->log($message);
            wp_die($message);
        }
    }
    
    /**
     * SINCRONIZAR PRODUCTOS - FASE 1
     */
    public function ajax_sync_products() {
        if (!current_user_can('manage_options')) {
            wp_die('No tienes permisos');
        }
        
        $this->log('🔄 Iniciando sincronización de productos');
        
        // Solo sincronizar primeros 5 productos para prueba
        $result = $this->sync_products_batch(1, 5);
        
        if ($result['success']) {
            wp_die('✅ ' . $result['message']);
        } else {
            wp_die('❌ ' . $result['message']);
        }
    }
    
    /**
     * Sincronizar lote de productos (para pruebas)
     */
    private function sync_products_batch($start = 1, $limit = 5) {
        $this->log("📦 Sincronizando productos {$start} a " . ($start + $limit - 1));
        
        $products = $this->get_products_batch($start, $limit);
        
        if (empty($products)) {
            return array(
                'success' => false,
                'message' => 'No se pudieron obtener productos del API'
            );
        }
        
        $synced_count = 0;
        $errors = array();
        
        foreach ($products as $product_data) {
            $result = $this->sync_single_product($product_data);
            
            if ($result['success']) {
                $synced_count++;
                $this->log("✅ {$product_data['nombre']} - " . $result['message']);
            } else {
                $errors[] = $product_data['nombre'] . ': ' . $result['message'];
                $this->log("❌ {$product_data['nombre']} - " . $result['message']);
            }
        }
        
        $message = "Sincronizado: {$synced_count} de " . count($products) . " productos";
        
        if (!empty($errors)) {
            $message .= ". Errores: " . implode(', ', $errors);
        }
        
        return array(
            'success' => $synced_count > 0,
            'message' => $message
        );
    }
    
    /**
     * Sincronizar un producto individual
     */
    private function sync_single_product($product_data) {
        $this->log("🔄 Procesando: {$product_data['nombre']}");
        
        // 1. Buscar si ya existe en WooCommerce
        $existing_product = $this->find_existing_product($product_data);
        
        if ($existing_product) {
            return $this->update_existing_product($existing_product, $product_data);
        } else {
            return $this->create_new_product($product_data);
        }
    }
    
    /**
     * Buscar producto existente en WooCommerce
     */
    private function find_existing_product($product_data) {
        // 1. Buscar por ID externo (si ya fue sincronizado antes)
        $product_id = $this->find_by_external_id($product_data['id']);
        if ($product_id) {
            $this->log("📌 Encontrado por ID externo: {$product_data['id']}");
            return wc_get_product($product_id);
        }
        
        // 2. Buscar por SKU
        if (!empty($product_data['codigo'])) {
            $product_id = wc_get_product_id_by_sku($product_data['codigo']);
            if ($product_id) {
                $this->log("📌 Encontrado por SKU: {$product_data['codigo']}");
                return wc_get_product($product_id);
            }
        }
        
        $this->log("❌ Producto no encontrado, se creará nuevo");
        return false;
    }
    
    /**
     * Buscar por ID externo en metadata
     */
    private function find_by_external_id($external_id) {
        global $wpdb;
        
        return $wpdb->get_var($wpdb->prepare("
            SELECT post_id 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = '_facturalaya_external_id' 
            AND meta_value = %s
        ", $external_id));
    }
    
    /**
     * Actualizar producto existente
     */
    private function update_existing_product($product, $product_data) {
        try {
            $product->set_name($product_data['nombre']);
            $product->set_regular_price($product_data['precio_venta']);
            $product->set_stock_quantity($product_data['stock']);
            $product->set_manage_stock(true);
            
            // Guardar metadata de relación
            $product->update_meta_data('_facturalaya_external_id', $product_data['id']);
            $product->update_meta_data('_facturalaya_last_sync', current_time('timestamp'));
            
            $product_id = $product->save();
            
            return array(
                'success' => true,
                'message' => 'Actualizado',
                'product_id' => $product_id
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Crear nuevo producto
     */
    private function create_new_product($product_data) {
        try {
            $product = new WC_Product_Simple();
            $product->set_name($product_data['nombre']);
            $product->set_sku($product_data['codigo']);
            $product->set_regular_price($product_data['precio_venta']);
            $product->set_stock_quantity($product_data['stock']);
            $product->set_manage_stock(true);
            $product->set_status('publish');
            
            // Guardar metadata de relación
            $product->update_meta_data('_facturalaya_external_id', $product_data['id']);
            $product->update_meta_data('_facturalaya_last_sync', current_time('timestamp'));
            
            $product_id = $product->save();
            
            return array(
                'success' => true,
                'message' => 'Creado',
                'product_id' => $product_id
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Obtener número total de productos
     */
    private function get_total_products() {
        $data = array("token_contribuyente" => $this->token);
        $response = $this->make_api_request('get_num_productos', $data);
        
        $this->log("📡 Respuesta get_num_productos: " . print_r($response, true));
        
        if ($response && isset($response['respuesta']) && $response['respuesta'] == 'ok') {
            return intval($response['total']);
        }
        
        return 0;
    }
    
    /**
     * Obtener lote de productos
     */
    private function get_products_batch($limit_inferior, $limit_superior) {
        $data = array(
            "limite_inferior" => $limit_inferior,
            "limite_superior" => $limit_superior
        );
        
        $response = $this->make_api_request('get_productos', $data);
        
        if ($response && isset($response['respuesta']) && $response['respuesta'] == 'ok') {
            return $response['productos'];
        }
        
        $this->log("❌ Error obteniendo productos: " . print_r($response, true));
        return array();
    }
    
    /**
     * Función básica para hacer requests a la API
     */
    private function make_api_request($endpoint, $data) {
        $url = $this->base_url . $endpoint;
        $data_json = json_encode($data);
        
        $this->log("🔄 Request a: {$endpoint}");
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer " . $this->token,
            "Content-Type: application/json",
            "cache-control: no-cache"
        ));
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data_json);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        
        if (curl_error($ch)) {
            $this->log("❌ CURL Error: " . curl_error($ch));
            curl_close($ch);
            return false;
        }
        
        curl_close($ch);
        
        return json_decode($response, true);
    }
    
    /**
     * Logging para debug
     */
    private function log($message) {
        error_log('[TiendaPro-Sync] ' . $message);
    }
}

// ✅ INICIALIZAR LA CLASE
new TiendaPro_Facturalaya_Sync();
?>