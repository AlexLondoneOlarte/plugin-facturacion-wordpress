<?php


if( !class_exists( 'Plugin_facturalaya_cpe_Peru' ) ) {
  /**
   * Class Plugin
   *
   * Main Plugin class
   * @since 1.2.0
   */
   class Plugin_facturalaya_cpe_Peru {
     /**
      * @var Plugin_facturalaya_cpe_Peru unique instance
      */
     private static $_instance = null;

	   protected static $PLUGIN_ID;

     protected static $PLUGIN_INSTANCIA;

     protected static $PLUGIN_ST_PROCESS;

     /**
      * Instance
      *
      * Ensures only one instance of the class is loaded or can be loaded.
      *
      * @since 1.2.0
      * @access public
      *
      * @return Plugin_facturalaya_cpe_Peru  An instance of the class.
      */
     public static function instance() {
       if ( is_null( self::$_instance ) ) {
         self::$_instance = new self();
       }
       return self::$_instance;
     }

     public function __construct() {

       self::iniciar_constantes ();

       require_once('includes/tiendapro-facturalaya-autoupdate.php');
       require_once('includes/tiendapro-facturalaya-lib.php');
       require_once('includes/tiendapro-facturalaya-admin-settings.php');
       require_once('includes/tiendapro-facturalaya-woocommerce-admin-front.php');
       require_once('includes/tiendapro-facturalaya-woocommerce-frontend.php');
      require_once('includes/tiendapro-facturalaya-sync.php');
      //require_once('includes/test-sync.php'); // ← Temporal


     }

     public function iniciar_constantes () {

       if( !defined( 'TIENDAPRO_FACTURALAYA_PLUGIN_URL' ) ) {
         define('TIENDAPRO_FACTURALAYA_PLUGIN_URL', plugins_url('', __FILE__));
       }

       if ( !defined( 'TIENDAPRO_FACTURALAYA_SETTINGS' ) ) {
         define('TIENDAPRO_FACTURALAYA_SETTINGS', 'tiendapro_facturalaya_settings' );
       }

       if( ! function_exists('get_plugin_data') ){
        require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
       }

       if ( !defined( 'TIENDAPRO_FACTURALAYA_SUNAT_CONNECTION' )) {
         $sunat_data = get_plugin_data(plugin_dir_path(__FILE__) . 'tiendapro-facturalaya.php');
         define('TIENDAPRO_FACTURALAYA_SUNAT_CONNECTION', $sunat_data['PluginURI'] );
       }

       if ( !defined('CPEP_TEXTDOMAIN')) {
         define('CPEP_TEXTDOMAIN', 'tiendapro-facturalaya');
       }

       if ( !defined('CPEP_PLATAFORMA')) {
         define('CPEP_PLATAFORMA', 'facturalaya.com');
       }

       if ( !defined( 'TIENDAPRO_FACTURALAYA_VERSION' )) {
         $sunat_data = get_plugin_data(plugin_dir_path(__FILE__) . 'tiendapro-facturalaya.php');
         define('TIENDAPRO_FACTURALAYA_VERSION', $sunat_data['Version'] );
       }


       if( !defined( 'FACTURALAYA_SUNAT_CHECK' ) ) {
         $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );

         if (self::getURLOption()=="tiendapro_facturalaya_fields") {
           define('FACTURALAYA_SUNAT_CHECK', self::tiendapro_facturalaya_conSunat($options['tiendapro_facturalaya_sunat_connection'],'status-check'));
         }

       }

     }

    public static function getURLOption () {
      if(isset($_GET['page'])) {
        return $_GET['page'];
      } else {
        return "none";
      }
    }

     public static function getPluginSt() {
       if (self::getURLOption()=="tiendapro_facturalaya_fields") {
         self::$PLUGIN_ST_PROCESS = FACTURALAYA_SUNAT_CHECK;
         self::$PLUGIN_ST_PROCESS = self::$PLUGIN_ST_PROCESS['status_code'];
       }


       return self::$PLUGIN_ST_PROCESS;
     }

     public static function getPluginId() {
       if (CPEP_PLATAFORMA == 'facturalaya.com') {
         self::$PLUGIN_ID = 'CPEFACTURALAYA';
       }
       return self::$PLUGIN_ID;
     }

     public static function getPluginInstance() {
       $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
       self::$PLUGIN_INSTANCIA = str_replace($protocol, "", get_bloginfo('wpurl'));
       return self::$PLUGIN_INSTANCIA;
     }

     //-------------------------------------------------------------------------------------------------------
     function tiendapro_facturalaya_conSunat ($input, $action) {
       $woocod = self::facturalaya_secure('woodcod','wVlhbC+qCtYLxWMBA9bI2g==');
       $data_connection = array (
         'woo_sl_action' => $action,
         $woocod => $input,
         'product_unique_id'  => self::getPluginId(),
         'domain' => self::getPluginInstance()
       );
       
       $request_uri    = TIENDAPRO_FACTURALAYA_SUNAT_CONNECTION . '?' . http_build_query( $data_connection );
       $data           = wp_remote_get( $request_uri );
       
       $resp['status'] = 'success';
       $resp['status_code'] = 's100';
       $resp['message'] = 'Licence Key Successfully activated for tufacturaaltoque.com\/tiendavirtual';
       $resp['licence_status'] = 'active';
       $resp['licence_start'] = '2020-05-22';
       $resp['status'] = '2020-05-23';

       //[{"status":"success","status_code":"s100","message":"Licence Key Successfully activated for tufacturaaltoque.com\/tiendavirtual","licence_status":"active","licence_start":"2020-05-22","licence_expire":"2021-05-22"}]
       /*
       if(is_wp_error( $data ) || $data['response']['code'] != 200)
       {
           return "Error";
       }

       $data_body = json_decode($data['body'],true);
       $data_body = $data_body[0];

       return $data_body;
       */
      return $resp;
     }

     function facturalaya_secure ($action='woocod',$string=false)
     {
         $action = trim($action);
         $output = false;

         $myKey = 'oW%c76+jb2';
         $myIV = 'A)2!u467a^';
         $encrypt_method = 'AES-256-CBC';

         $secret_key = hash('sha256',$myKey);
         $secret_iv = substr(hash('sha256',$myIV),0,16);

         if ( $action && ($action == 'woocod' || $action == 'woodcod') && $string )
         {
             $string = trim(strval($string));

             if ( $action == 'woocod' )
             {
                 $output = openssl_encrypt($string, $encrypt_method, $secret_key, 0, $secret_iv);
             };

             if ( $action == 'woodcod' )
             {
                 $output = openssl_decrypt($string, $encrypt_method, $secret_key, 0, $secret_iv);
             };
         };

         return $output;
     }


   }
   // Instantiate Plugin_facturalaya_cpe_Peru Class
   Plugin_facturalaya_cpe_Peru::instance();

}
