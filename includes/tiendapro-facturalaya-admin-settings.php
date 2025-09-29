<?php

//-------------------------------------------------------------------------------------------------------
add_action( 'admin_menu', 'facturalaya_cpe_plugin_settings_page'  );
function facturalaya_cpe_plugin_settings_page() {
    if (CPEP_PLATAFORMA == "facturalaya.com") {
      $page_title = 'Opciones de TiendaPro - FacturalaYa';
      $menu_title = 'TiendaPro - FacturalaYa';
    }
    $capability = 'edit_posts';
    $slug = 'tiendapro_facturalaya_fields';
    $callback = 'facturalaya_cpe_settings_page_content';
    $icon = 'dashicons-admin-plugins';
    $position = 100;

    //add_menu_page( $page_title, $menu_title, $capability, $slug, $callback, $icon, $position );
    //Add menu to settings option on wordpress
    add_submenu_page( 'options-general.php', $page_title, $menu_title, $capability, $slug, $callback );
}
//-------------------------------------------------------------------------------------------------------

function facturalaya_cpe_settings_page_content() { ?>
    <div class="wrap">
        <h2><?php _e('Datos de su sistema de Facturación', CPEP_TEXTDOMAIN); ?></h2>
        <p><?php
        /*
          _e('Para obtener tu token y datos de configuraicón ingresa a: 
              <a href="https://facturalaya.com/sys/login"
                target="_blank">Sistema FacturalaYa.com</a></p>', CPEP_TEXTDOMAIN) 
        */
        ?>
        <form action='options.php' method='post'>
            <?php
            //echo FACTURALAYA_SUNAT_CHECK['status_code'].'<br/>';
                settings_fields( 'tiendapro_facturalaya_fields' );
                do_settings_sections( 'tiendapro_facturalaya_fields' );
                submit_button();
            ?>
        </form>
 <hr><h3>Pruebas de Sincronización - FASE 1</h3>

        <p><button type="button" id="test-connection-btn" class="button">Probar Conexión API</button></p>
        <p><button type="button" id="sync-products-btn" class="button button-primary">Sincronizar 5 Productos (Prueba)</button></p>

        <div id="sync-test-result" style="margin-top: 10px; padding: 10px; background: #f5f5f5; border-radius: 4px; min-height: 20px;"></div>

       echo '<script>
console.log("🔧 Script de sincronización cargado");

jQuery(document).ready(function($) {
    console.log("✅ jQuery listo - Botones configurados");
    
    // Verificar que los botones existen
    console.log("🔍 Buscando botones...");
    console.log("📍 test-connection-btn:", $("#test-connection-btn").length);
    console.log("📍 sync-products-btn:", $("#sync-products-btn").length);
    
    // Probar conexión
    $("#test-connection-btn").click(function(e) {
        e.preventDefault();
        console.log("🖱️ Botón Probar Conexión clickeado");
        
        var $btn = $(this);
        var $result = $("#sync-test-result");
        
        $btn.prop("disabled", true).text("Probando...");
        $result.html("🔍 Probando conexión con API...");
        
        console.log("📨 Enviando AJAX a: tiendapro_test_connection");
        
        $.post(ajaxurl, { 
            action: "tiendapro_test_connection"
        }, function(response) {
            console.log("✅ Respuesta AJAX:", response);
            $result.html(response);
            $btn.prop("disabled", false).text("Probar Conexión API");
        }).fail(function(xhr, status, error) {
            console.log("❌ Error AJAX:", status, error, xhr.responseText);
            $result.html("❌ Error: " + error);
            $btn.prop("disabled", false).text("Probar Conexión API");
        });
    });
    
    // Sincronizar productos
    $("#sync-products-btn").click(function(e) {
        e.preventDefault();
        console.log("🖱️ Botón Sincronizar clickeado");
        
        var $btn = $(this);
        var $result = $("#sync-test-result");
        
        $btn.prop("disabled", true).text("Sincronizando...");
        $result.html("🔄 Sincronizando primeros 5 productos...");
        
        console.log("📨 Enviando AJAX a: tiendapro_sync_products");
        
        $.post(ajaxurl, { 
            action: "tiendapro_sync_products"
        }, function(response) {
            console.log("✅ Respuesta AJAX:", response);
            $result.html(response);
            $btn.prop("disabled", false).text("Sincronizar 5 Productos (Prueba)");
        }).fail(function(xhr, status, error) {
            console.log("❌ Error AJAX:", status, error, xhr.responseText);
            $result.html("❌ Error: " + error);
            $btn.prop("disabled", false).text("Sincronizar 5 Productos (Prueba)");
        });
    });
});
</script>';
        <!-- ✅ FIN DEL NUEVO CÓDIGO -->

    </div> <?php

}
//-------------------------------------------------------------------------------------------------------

add_action( 'admin_init', 'setup_sections' );
function setup_sections() {

  register_setting( 'tiendapro_facturalaya_fields', TIENDAPRO_FACTURALAYA_SETTINGS, 'tiendapro_facturalaya_validate_fields' );

  $stProcess = Plugin_facturalaya_cpe_Peru::getPluginSt();
  if (($stProcess != 's203' && ($stProcess != 'e110') && $stProcess != 'e204' && $stProcess != 'e002' && $stProcess != 'e312' && $stProcess != 'e001')
      || (get_option( 'tiendapro_facturalaya_sunnat_con') == 1 && $stProcess == 'e312')) {

  } else {
	update_option( 'tiendapro_facturalaya_sunnat_con', 1 );
	add_settings_section( 'section_sunat_connection', 'ACTIVAR LICENCIA', 'section_license_callback', 'tiendapro_facturalaya_fields' );
  }

	add_settings_section( 'section_configuracion', 'CONFIGURACIÓN', 'section_configuracion_callback', 'tiendapro_facturalaya_fields' );
	add_settings_section( 'section_connection', 'CONEXIÓN', 'section_connection_callback', 'tiendapro_facturalaya_fields' );
	add_settings_section( 'section_config_cpe', 'CONFIGURACION CPE', 'section_config_cpe_callback', 'tiendapro_facturalaya_fields' );
	add_settings_section( 'section_currency', 'OTROS DATOS', 'section_currency_callback', 'tiendapro_facturalaya_fields' );
}
//-------------------------------------------------------------------------------------------------------

function section_configuracion_callback(  ) {
    echo __('Configura el comportamiento del plugin',CPEP_TEXTDOMAIN);
}

function section_config_cpe_callback(  ) {
    echo 'Ingresa la series con las cuales trabajarás, previamente ingresalo en tu sistema de facturación electrónica';
}

function section_currency_callback (  ) {
    echo 'Ingresa la moneda oficial de tu tienda virtual USD (Dólares americanos), PEN (Soles Peruanos), etc y la unidad de medida global de tus productos ZZ (Servicios) ó NIU (Productos), si desea alguna otra unidad revisar su sistema de facturación y colocar el que encuentre en su catálogo.';
}

function section_connection_callback(  ) {
    echo 'Debes Ingresar la RUTA de Conexión, y tu TOKEN, estos datos puedes encontrarlos en la opción de "Configuración de Empresa - Integración API Rest"';
}

function section_license_callback(  ) {
    echo 'Ingresa los datos de tu licencia';
}

//-------------------------------------------------------------------------------------------------------

add_action( 'admin_init', 'tiendapro_facturalaya_setup_fields' );
function tiendapro_facturalaya_setup_fields() {


    $stProcess = Plugin_facturalaya_cpe_Peru::getPluginSt();

  if (($stProcess != 's203' && ($stProcess != 'e110') && $stProcess != 'e204' && $stProcess != 'e002' && $stProcess != 'e312' && $stProcess != 'e001')
      || (get_option( 'tiendapro_facturalaya_sunnat_con') == 1 && $stProcess == 'e312')) {

      //configuración fields
      add_settings_field( 'tiendapro_facturalaya_enabled_checkout', 'Habilitar', 'tiendapro_facturalaya_enabled_checkout_render', 'tiendapro_facturalaya_fields', 'section_configuracion' );
	  add_settings_field( 'tiendapro_facturalaya_enabled_status_processing', 'Estado del pedido', 'tiendapro_facturalaya_enabled_status_processing_render', 'tiendapro_facturalaya_fields', 'section_configuracion' );
	  
	  //series fields
	  /*
      add_settings_field( 'tiendapro_facturalaya_invoice_serie', 'Facturas', 'tiendapro_facturalaya_invoice_serie_render', 'tiendapro_facturalaya_fields', 'section_config_cpe' );
	  add_settings_field( 'tiendapro_facturalaya_boleta_serie', 'Boletas', 'tiendapro_facturalaya_boleta_serie_render', 'tiendapro_facturalaya_fields', 'section_config_cpe' );
	  */
	  add_settings_field( 'tiendapro_facturalaya_sucursal', 'ID Sucursal', 'tiendapro_facturalaya_sucursal_render', 'tiendapro_facturalaya_fields', 'section_config_cpe' );
	  add_settings_field( 'tiendapro_facturalaya_vendedor', 'ID Usuario Ventas', 'tiendapro_facturalaya_vendedor_render', 'tiendapro_facturalaya_fields', 'section_config_cpe' );
	  

      //moneda - seccion 2
      add_settings_field( 'tiendapro_facturalaya_currency', 'Moneda', 'tiendapro_facturalaya_currency_render', 'tiendapro_facturalaya_fields', 'section_currency' );
      add_settings_field( 'tiendapro_facturalaya_cambio', 'Tipo de Cambio', 'tiendapro_facturalaya_cambio_render', 'tiendapro_facturalaya_fields', 'section_currency' );
	  add_settings_field( 'tiendapro_facturalaya_und', 'Unidad de Medida', 'tiendapro_facturalaya_und_render', 'tiendapro_facturalaya_fields', 'section_currency' );
	  
      //Conexión
      add_settings_field( 'tiendapro_facturalaya_url', 'URL', 'tiendapro_facturalaya_url_render', 'tiendapro_facturalaya_fields', 'section_connection' );
      add_settings_field( 'tiendapro_facturalaya_tokem', 'TOKEN', 'tiendapro_facturalaya_tokem_render', 'tiendapro_facturalaya_fields', 'section_connection' );

      if (CPEP_PLATAFORMA == 'facturalaya.com') {
        //add_settings_field( 'tiendapro_facturalaya_apidevurl', 'TOKEM CONSULTAS', 'tiendapro_facturalaya_apidevurl_render', 'tiendapro_facturalaya_fields', 'section_connection' );
        add_settings_field( 'tiendapro_facturalaya_nf_sunatcliente', 'Adicionales', 'tiendapro_facturalaya_nf_sunatcliente_render', 'tiendapro_facturalaya_fields', 'section_connection' );
      }

    }
    add_settings_field( 'tiendapro_facturalaya_sunat_conn', 'N° LICENCIA', 'tiendapro_facturalaya_sunat_conn_render', 'tiendapro_facturalaya_fields', 'section_sunat_connection' );
}




//-------------------------------------------------------------------------------------------------------
//validated when the options is saving
function tiendapro_facturalaya_validate_fields( $input ) {

  $stProcess = Plugin_facturalaya_cpe_Peru::getPluginSt();

  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );

  if (!($stProcess == 's101') && !($stProcess == 's100')) {

   /* $datosSUNAT = Plugin_facturalaya_cpe_Peru::tiendapro_facturalaya_conSunat($input['tiendapro_facturalaya_sunat_connection'],'activate');*/
   
   $plugin_instance = new Plugin_facturalaya_cpe_Peru();
$datosSUNAT = $plugin_instance->tiendapro_facturalaya_conSunat($input['tiendapro_facturalaya_sunat_connection'],'activate');

    $status = $datosSUNAT['status'];
    $type = $status;

    if ($status == 'success')  $type = 'updated';

    /*
    add_settings_error(
              'notified',
              esc_attr( 'settings_updated' ),
              "Cambios actualizados y ". $datosSUNAT['status_code'].'/'.$datosSUNAT['message'],
              $type
          );
      */
  }

  if ($datosSUNAT['status_code'] == 's100' || $datosSUNAT['status_code'] == 's101') {
    update_option( 'tiendapro_facturalaya_sunnat_con', 1 );
  }

  return $input;

}

//-------------------------------------------------------------------------------------------------------

function tiendapro_facturalaya_enabled_checkout_render(  ) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo '<input type="checkbox" name="tiendapro_facturalaya_settings[tiendapro_facturalaya_enabled_checkout]" value="1"' . checked( 1, checkOptionArrayClean($options,'tiendapro_facturalaya_enabled_checkout'), false ) . '/> Formulario en el Checkout<br/>';
  echo '<input type="checkbox" name="tiendapro_facturalaya_settings[tiendapro_facturalaya_enabled_shipping]" value="1"' . checked( 1, checkOptionArrayClean($options,'tiendapro_facturalaya_enabled_shipping'), false ) . '/> Agregar el costo de envío como un item en el detalle de tu CPE';
}

function tiendapro_facturalaya_enabled_status_processing_render(  ) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo "<b>Generar comprobante según el estado del pedido:</b><br/>";
  echo '<input type="checkbox" name="tiendapro_facturalaya_settings[tiendapro_facturalaya_enabled_status_processing]" value="1"' . checked( 1, checkOptionArrayClean($options, 'tiendapro_facturalaya_enabled_status_processing'), false ) . '/> Procesando<br/>';
  echo '<input type="checkbox" name="tiendapro_facturalaya_settings[tiendapro_facturalaya_enabled_status_completed]" value="1"' . checked( 1, checkOptionArrayClean($options, 'tiendapro_facturalaya_enabled_status_completed'), false ) . '/> Completado<br/>';
  echo '<input type="checkbox" name="tiendapro_facturalaya_settings[tiendapro_facturalaya_enabled_status_payment]" value="1"' . checked( 1, checkOptionArrayClean($options,'tiendapro_facturalaya_enabled_status_payment'), false ) . '/> Cuando el pago es confirmado';
}

/*
function tiendapro_facturalaya_invoice_serie_render(  ) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_invoice_serie]" placeholder="Ejemplo: F001" type="text" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_invoice_serie') . '" />';
  if (CPEP_PLATAFORMA == "facturalaya.com") {
    echo '-<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_invoice_serie_num]" type="text" placeholder="1" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_invoice_serie_num') . '" />';
  }
}

function tiendapro_facturalaya_boleta_serie_render(  ) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_boleta_serie]" placeholder="Ejemplo: B001" type="text" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_boleta_serie') . '" />';
  if (CPEP_PLATAFORMA == "facturalaya.com") {
    echo '-<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_boleta_serie_num]" type="text" placeholder="1" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_boleta_serie_num') . '" />';
  }
}
*/

function tiendapro_facturalaya_sucursal_render() {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_sucursal]" placeholder="Ejemplo: 1, 2, 39" type="text" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_sucursal') . '" />';
}
function tiendapro_facturalaya_tokem_render() {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_tokem]" type="text" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_tokem') . '"style="min-width:350px" />';
}
function tiendapro_facturalaya_vendedor_render() {
	$options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  	echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_vendedor]" placeholder="Ejemplo: 1, 2, 39" type="text" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_vendedor') . '" />';
}

function tiendapro_facturalaya_currency_render(  ) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_currency]" type="text" placeholder="Ejemplo: PEN" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_currency') . '" />';
}

function tiendapro_facturalaya_cambio_render(  ) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_tipo_cambio]" type="text" placeholder="3.35" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_tipo_cambio') . '" />';
}

function tiendapro_facturalaya_und_render(  ) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_und]" type="text" placeholder="Ejemplo: NIU o ZZ" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_und') . '" />';
}

function tiendapro_facturalaya_url_render(  ) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo 'https://tufacturaaltoque.com/facturacion/api/procesar_venta';
  echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_url]" type="hidden" value="https://tufacturaaltoque.com/facturacion/api/procesar_venta" style="min-width:350px" />';
}



function tiendapro_facturalaya_apidevurl_render(  ) {
  /*
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_apidevurl]" type="text" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_apidevurl') . '" style="min-width:250px" /><br/>';
  if (CPEP_PLATAFORMA == "facturalaya.com") {
    echo "NubeFact no provee una forma de consultar RUC y DNI, cobra un fee adicional por realizar dichas consultas, por lo tanto es necesario usar un servicio externo, registrate en https://apiperu.dev, este sistema brinda 1500 consultas gratuitas x mes";
  }
  */
}

function tiendapro_facturalaya_nf_sunatcliente_render(  ) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  if (CPEP_PLATAFORMA == "facturalaya.com") {
    //echo '<input type="checkbox" name="tiendapro_facturalaya_settings[tiendapro_facturalaya_ambiente_pruebas]" value="1"' . checked( 1, checkOptionArrayClean($options,'tiendapro_facturalaya_ambiente_pruebas'), false ) . '/> Enviar al Ambiente de PRUEBAS<br/>';
    echo '<input type="checkbox" name="tiendapro_facturalaya_settings[tiendapro_facturalaya_nf_clientedirecto]" value="1"' . checked( 1, checkOptionArrayClean($options,'tiendapro_facturalaya_nf_clientedirecto'), false ) . '/> Enviar Email automaticamente al cliente';
  }
}

function tiendapro_facturalaya_sunat_conn_render(  ) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  echo '<input name="tiendapro_facturalaya_settings[tiendapro_facturalaya_sunat_connection]" type="text" value="' . checkOptionArrayClean($options,'tiendapro_facturalaya_sunat_connection') . '" style="min-width:250px" /><br/>';
  //echo FACTURALAYA_SUNAT_CHECK['message'].'<br/>';
  echo "Encuentra la clave de tu licencia en el detalle de tu pedido de <a href='https://facturalaya.site/mi-cuenta' target='_blank'>https://facturalaya.site/mi-cuenta</a>, recuerda que algunas funcionalidades no estan disponibles si no activas tu licencia.";

}
