<?php
//-------------------------------------------------------------------------------------------------------
/**ADD FRONTEND SCRIPT AND CSS **/
add_action( 'wp_enqueue_scripts', 'tiendapro_facturalaya_styles' );
function tiendapro_facturalaya_styles() {
  if (is_checkout()) {

    wp_enqueue_style(
      'tiendapro-facturalaya',
      TIENDAPRO_FACTURALAYA_PLUGIN_URL . '/assets/css/tiendapro-facturalaya.css',
      array(),
      '1.1'
    );

    if (CPEP_PLATAFORMA == 'facturalaya.com') {
      wp_register_script('tiendapro-facturalaya-js', TIENDAPRO_FACTURALAYA_PLUGIN_URL.'/assets/js/facturalaya-cpe-checkout-nf.js', array( 'jquery'), '1.0', true );
    }

    wp_enqueue_script( 'tiendapro-facturalaya-js' );

    wp_localize_script( 'tiendapro-facturalaya-js', 'ajax_cpe_peru', array(
    'ajax_url' => admin_url( 'admin-ajax.php' )
    ));

  }
}
//--- START IF
$options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
if (checkOptionArrayClean($options,'tiendapro_facturalaya_enabled_checkout')==1) {
//-------------------------------------------------------------------------------------------------------
add_action('woocommerce_checkout_process', 'my_custom_checkout_field_process');
function my_custom_checkout_field_process() {
    // Check if set, if its not set add an error.

    if ( ! $_POST['facturalaya_cpe_tipo_documento'] || $_POST['facturalaya_cpe_tipo_documento'] == 'blank' ) {
      wc_add_notice( __( 'Selecciona el <b>tipo de documento</b>', CPEP_TEXTDOMAIN ), 'error' );
    }

    // ✅ VALIDACIÓN NUEVA - TIPO DE COMPROBANTE
    if ( ! $_POST['facturalaya_cpe_tipo_comprobante'] || $_POST['facturalaya_cpe_tipo_comprobante'] == 'blank' ) {
      wc_add_notice( __( 'Selecciona el <b>tipo de comprobante</b>', CPEP_TEXTDOMAIN ), 'error' );
    }

    $tipo_doc_cliente = $_POST['facturalaya_cpe_tipo_documento'];

    if ( ! $_POST['facturalaya_cpe_registro'] ) {
      wc_add_notice( __( 'Ingrese en <b>nro</b> de registro', CPEP_TEXTDOMAIN ), 'error' );
    }

    if ($tipo_doc_cliente == 6)  {
      if ( ! $_POST['facturalaya_cpe_razonsocial'] ) {
        wc_add_notice( __( 'Ingrese la <b>razón social</b>', CPEP_TEXTDOMAIN ), 'error' );
      }

      if ( ! $_POST['facturalaya_cpe_domiciliofiscal'] ) {
        wc_add_notice( __( 'Ingrese el <b>domicilio fiscal</b> de la empresa', CPEP_TEXTDOMAIN ), 'error' );
      }
    } else if ($tipo_doc_cliente != 6) {
      if ( ! $_POST['facturalaya_cpe_razonsocial'] ) {
        wc_add_notice( __( 'Ingrese la <b>el Nombre</b>', CPEP_TEXTDOMAIN ), 'error' );
      }
    }

}
//-------------------------------------------------------------------------------------------------------
//Agregar campos personalizados en el checkout de WooCommerce
add_action('woocommerce_before_order_notes', 'wps_add_select_checkout_field');
function wps_add_select_checkout_field( $checkout ) {
	echo '<h3>'.__('Comprobante Electrónico', CPEP_TEXTDOMAIN).'</h3>';
	  woocommerce_form_field('facturalaya_cpe_tipo_comprobante', array(
    'type' => 'select',
    'class' => array('form-row form-row-wide'),
    'label' => __('Tipo de Comprobante', CPEP_TEXTDOMAIN),
    'required' => true,
    'options' => array(
        'auto' => __('Seleccione tipo de comprobante', CPEP_TEXTDOMAIN),
        'factura' => __('Factura', CPEP_TEXTDOMAIN),
        'boleta' => __('Boleta', CPEP_TEXTDOMAIN),
    
    ),
    'default' => 'auto'
  ), $checkout->get_value('facturalaya_cpe_tipo_comprobante'));
	woocommerce_form_field( 'facturalaya_cpe_tipo_documento', array(
	    'type'          => 'select',
	    'class'         => array( 'wps-drop form-row form-row-first' ),
	    'label'         => __( 'Documento' ),
	    'required' => true,
	    'options'       => array(
	    	'blank'		=> __( 'Seleccione su documento', CPEP_TEXTDOMAIN ),
	        '1'	=> __( 'DNI', CPEP_TEXTDOMAIN ),
	        '6'	=> __( 'RUC', CPEP_TEXTDOMAIN ),
          '4' 	=> __( 'Carnet de Extranjería', CPEP_TEXTDOMAIN ),
          '7' 	=> __( 'Pasaporte', CPEP_TEXTDOMAIN )
	    )
  ), $checkout->get_value( 'facturalaya_cpe_tipo_documento' ));

  woocommerce_form_field('facturalaya_cpe_registro', array(
    'type' => 'text',
    'class' => array(
      'form-row form-row-last'
    ) ,
    'label' => __('N°') ,
    'placeholder' => __('Ingrese el N°', CPEP_TEXTDOMAIN ) ,
    'required' => true,
  ) , $checkout->get_value('facturalaya_cpe_registro'));

  // ✅ CAMPO NUEVO - TIPO DE COMPROBANTE


  woocommerce_form_field('facturalaya_cpe_razonsocial', array(
    'type' => 'text',
    'class' => array(
      'form-row form-row-wide'
    ) ,
    'label' => __('Nombre', CPEP_TEXTDOMAIN ) ,
    'placeholder' => __('Nombre o Razon social', CPEP_TEXTDOMAIN ) ,
    'required' => true,
  ) , $checkout->get_value('facturalaya_cpe_razonsocial'));

  woocommerce_form_field('facturalaya_cpe_domiciliofiscal', array(
    'type' => 'text',
    'class' => array(
      'form-row form-row-wide facturalaya-company'
    ) ,
    'label' => __('Domicilio fiscal', CPEP_TEXTDOMAIN ) ,
    'placeholder' => __('Domicilio fiscal de la empresa', CPEP_TEXTDOMAIN ) ,
    'required' => true,
  ) , $checkout->get_value('facturalaya_cpe_domiciliofiscal'));

  woocommerce_form_field('facturalaya_cpe_ubigeo', array(
    'type' => 'text',
    'class' => array(
      'form-row form-row ubigeo'
    ) ,
    'label' => __('Ubigeo', CPEP_TEXTDOMAIN ) ,
    'placeholder' => __('Ingrese el ubigeo', CPEP_TEXTDOMAIN ) ,
    'required' => true,
  ) , $checkout->get_value('facturalaya_cpe_ubigeo'));

}
//-------------------------------------------------------------------------------------------------------
//agregar campos a pedido
add_action( 'woocommerce_checkout_update_order_meta', 'my_custom_checkout_field_update_order_meta' );
function my_custom_checkout_field_update_order_meta( $order_id ) {

  $tipo_doc_cliente = $_POST['facturalaya_cpe_tipo_documento'];

    if ( ! empty( $_POST['facturalaya_cpe_tipo_documento'] ) ) {
        update_post_meta( $order_id, 'tiendapro_facturalaya_tipo_documento', sanitize_text_field( $_POST['facturalaya_cpe_tipo_documento'] ) );
    }

    // ✅ GUARDAR NUEVO CAMPO - TIPO DE COMPROBANTE
    if ( ! empty( $_POST['facturalaya_cpe_tipo_comprobante'] ) ) {
        update_post_meta( $order_id, 'tiendapro_facturalaya_tipo_comprobante', sanitize_text_field( $_POST['facturalaya_cpe_tipo_comprobante'] ) );
    }

    if ( ! empty( $_POST['facturalaya_cpe_registro'] ) ) {
        update_post_meta( $order_id, 'tiendapro_facturalaya_registro', sanitize_text_field( $_POST['facturalaya_cpe_registro'] ) );
    }

    if ( ! empty( $_POST['facturalaya_cpe_razonsocial'] ) ) {
        update_post_meta( $order_id, 'tiendapro_facturalaya_razonsocial', sanitize_text_field( $_POST['facturalaya_cpe_razonsocial'] ) );
    }

    if ($tipo_doc_cliente == 6)  {
      if ( ! empty( $_POST['facturalaya_cpe_domiciliofiscal'] ) ) {
          update_post_meta( $order_id, 'tiendapro_facturalaya_domiciliofiscal', sanitize_text_field( $_POST['facturalaya_cpe_domiciliofiscal'] ) );
      }

      if ( ! empty( $_POST['facturalaya_cpe_ubigeo'] ) ) {
          update_post_meta( $order_id, 'tiendapro_facturalaya_ubigeo', sanitize_text_field( $_POST['facturalaya_cpe_ubigeo'] ) );
      }
    }
}
//-------------------------------------------------------------------------------------------------------
} //--- END IF

//-------------------------------------------------------------------------------------------------------
//Display custom fields about the Sunat invoice in the order thank you page
add_filter( 'woocommerce_order_details_after_customer_details', 'add_delivery_date_to_order_received_page', 10 , 1 );
function add_delivery_date_to_order_received_page ( $order ) {

	if( version_compare( get_option( 'woocommerce_version' ), '3.0.0', ">=" ) ) {
      $order_id = $order->get_id();
      $order_status = $order->get_status();
  } else {
      $order_id = $order->id;
      $order_status = $order->status;
  }

  $cpeTypeId = getCPETypeID($order_id);

  if ($cpeTypeId!='') {

    $cpeName = tipo_doc_cliente($cpeTypeId);
    $nroCPE = getNroCPE($order_id);
    $tipoComprobante = get_post_meta($order_id, 'tiendapro_facturalaya_tipo_comprobante', true);

    echo '<h2 class="woocommerce-column__title">'.__('Comprobante SUNAT',CPEP_TEXTDOMAIN).'</h2>';
      // ✅ MOSTRAR TIPO DE COMPROBANTE (SIEMPRE)
    echo '<strong>'.__('Tipo de Comprobante',CPEP_TEXTDOMAIN).':</strong> ' . 
         ($tipoComprobante ?: 'Automático') . '<br/>';
    echo '<address><strong>'.__('Tipo de Documento',CPEP_TEXTDOMAIN).':</strong> ' . $cpeName . '<br/>';
    echo '<strong>'.__('N. ',CPEP_TEXTDOMAIN).$cpeName.':</strong> ' . get_post_meta( $order_id, 'tiendapro_facturalaya_registro', true ) . '<br/>';
    echo '<strong>'.__('Nombre',CPEP_TEXTDOMAIN).':</strong> ' . get_post_meta( $order_id, 'tiendapro_facturalaya_razonsocial', true ) . '<br/>';
    
  

    if ($cpeTypeId == 6) { //Invoice
      echo '<strong>'.__('Domicilio Fiscal',CPEP_TEXTDOMAIN).':</strong> ' . get_post_meta( $order_id, 'tiendapro_facturalaya_domiciliofiscal', true ) . '<br/>';
      echo '<strong>'.__('UBIGEO',CPEP_TEXTDOMAIN).':</strong> ' . get_post_meta( $order_id, 'tiendapro_facturalaya_ubigeo', true ) . '<br/><br/>';
    }

    // ✅ LÓGICA CORREGIDA (no la original defectuosa)
    if (!$nroCPE || $nroCPE == '') {
        if (!$order->is_paid() && !in_array($order_status, ['completed', 'processing'])) {
          echo __("Su orden aún esta pendiente, se emitirá el comprobante una vez se pague o complete el pedido",CPEP_TEXTDOMAIN);
        }
    } else {
        //imprime los botones para la descarga de comprobantes
        getCPEUrls($order_id, false);
    }

    echo "</address>";

  }

}
//-------------------------------------------------------------------------------------------------------
add_filter('woocommerce_email_after_order_table', 'tiendapro_facturalaya_email_order_custom_fields');
function tiendapro_facturalaya_email_order_custom_fields( $order  ) {

  if( version_compare( get_option( 'woocommerce_version' ), '3.0.0', ">=" ) ) {
      $order_id = $order->get_id();
      $order_status = $order->get_status();
  } else {
      $order_id = $order->id;
      $order_status = $order->status;
  }

  $cpeTypeId = getCPETypeID($order_id);

  if ($cpeTypeId!='') {

    $cpeName = tipo_doc_cliente($cpeTypeId);
    $nroCPE = getNroCPE($order_id);
    $tipoComprobante = get_post_meta($order_id, 'tiendapro_facturalaya_tipo_comprobante', true);

      //echo '<section class="woocommerce-customer-details">';
    echo '<h2 class="woocommerce-column__title">'.__('Comprobante SUNAT',CPEP_TEXTDOMAIN).'</h2>';
    echo '<address style="padding:12px;color:#636363;border:1px solid #e5e5e5"><strong>'.__('Tipo de Documento',CPEP_TEXTDOMAIN).':</strong> ' . $cpeName . '<br/>';
    echo '<strong>'.__('N. ',CPEP_TEXTDOMAIN).$cpeName.':</strong> ' . get_post_meta( $order_id, 'tiendapro_facturalaya_registro', true ) . '<br/>';
    echo '<strong>'.__('Nombre',CPEP_TEXTDOMAIN).':</strong> ' . get_post_meta( $order_id, 'tiendapro_facturalaya_razonsocial', true ) . '<br/>';
    
    // ✅ MOSTRAR TIPO DE COMPROBANTE EN EMAILS TAMBIÉN
    echo '<strong>'.__('Tipo de Comprobante',CPEP_TEXTDOMAIN).':</strong> ' . 
         ($tipoComprobante ?: 'Automático') . '<br/>';

    if ($cpeTypeId == 6) {
      echo '<strong>'.__('Domicilio Fiscal',CPEP_TEXTDOMAIN).':</strong> ' . get_post_meta( $order_id, 'tiendapro_facturalaya_domiciliofiscal', true ) . '<br/>';
      echo '<strong>'.__('UBIGEO',CPEP_TEXTDOMAIN).':</strong> ' . get_post_meta( $order_id, 'tiendapro_facturalaya_ubigeo', true ) . '<br/><br/>';
    }

    // ✅ LÓGICA CORREGIDA TAMBIÉN EN EMAILS
    if (!$nroCPE || $nroCPE == '') {
        if (!$order->is_paid() && !in_array($order_status, ['completed', 'processing'])) {
          echo __("Su orden aún esta pendiente, se emitirá el comprobante una vez se pague o complete el pedido",CPEP_TEXTDOMAIN);
        }
    } else {
        //imprime los botones para la descarga de comprobantes
        getCPEUrls($order_id, false);
    }

    echo "</address><br/>";

  }

}
//-------------------------------------------------------------------------------------------------------

?>