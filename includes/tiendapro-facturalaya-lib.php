<?php
add_action('wp_ajax_nopriv_cpe_peru_getCliente', 'tiendapro_facturalaya_getCliente');
add_action('wp_ajax_cpe_peru_getCliente', 'tiendapro_facturalaya_getCliente');

function tiendapro_facturalaya_getCliente () {
	$id_tipo_doc =  intval($_POST['tipo_doc_cliente']);
	$nro_doc_cliente =  $_POST['nro_doc_cliente'];
	$options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );

	$TOKEN = $options['tiendapro_facturalaya_tokem'];
	$URL = $options['tiendapro_facturalaya_url'];

	$tipo_doc = 'dni';
	if ($id_tipo_doc == 6) {
		$tipo_doc = 'ruc';
	} else if ($id_tipo_doc == 1) {
		$tipo_doc = 'dni';
	}
	
	//$data = array('tipo' => $id_tipo_doc, 'nro' => $nroregistro);
	$data['tipo_doc'] = $tipo_doc;
  $data['num_doc'] = $nro_doc_cliente;
  $data['contribuyente']['token_contribuyente'] = $TOKEN;


	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, 'https://tufacturaaltoque.com/facturacion/api/buscar_data_cliente');
	curl_setopt(
		$ch, CURLOPT_HTTPHEADER, array(
			"Authorization: Bearer ".$TOKEN,
			"Content-Type: application/json",
			"cache-control: no-cache"
		)
	);
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	$response  = curl_exec($ch);
	$err = curl_error($ch);
	curl_close($ch);

	if($err) {
		echo "cURL Error #:" . $err;
	} else {
		$data_cliente = json_decode($response, true);
		wp_send_json($data_cliente) ;
	}
	
	die();
}

//-------------------------------------------------------------------------------------------------------
if (CPEP_PLATAFORMA == 'facturalaya.com') {

    function tiendapro_facturalaya_generar_comprobante ($order_id) {
        global $woocommerce;
        $order = wc_get_order( $order_id );
        //$order = wc_get_order( $porder->get_id());

        $responsetmp = array('success' => 'false' , 'message' => 'La factura tiene un monto cero');
        if ($order->get_total()<=0) {
            return $responsetmp;
        }

        //opciones de conexión APIREST
        $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
        $conf_enable_shipping = $options['tiendapro_facturalaya_enabled_shipping'];
        $URL = $options['tiendapro_facturalaya_url'];
        $TOKEN = $options['tiendapro_facturalaya_tokem'];
        $CURRENCY = $options['tiendapro_facturalaya_currency'];
        $CAMBIO = round($options['tiendapro_facturalaya_tipo_cambio'],2);
        if ($CAMBIO == 0) {$CAMBIO = 3.35;}
        $UND = isset($options['tiendapro_facturalaya_und'])?($options['tiendapro_facturalaya_und']=='NIU'?'NIU':'ZZ'):'NIU';
        $IGV = 18;
        $enviarCliente = false;
        $tipo_envio = 'produccion';
        if (checkOptionArrayClean($options,'tiendapro_facturalaya_nf_clientedirecto') == 1) $enviarCliente = true;
        if (checkOptionArrayClean($options,'tiendapro_facturalaya_ambiente_pruebas') == 1) $tipo_envio = 'prueba';
        //***************************** */

        $data["contribuyente"] = array(
            "token_contribuyente" 	=> $options['tiendapro_facturalaya_tokem'], //Token del contribuyente
            //"id_contribuyente" => 1, //tu ID
            "id_usuario_vendedor" 	=> $options['tiendapro_facturalaya_vendedor'], //Debes ingresar el ID de uno de tus vendedores
            "tipo_proceso" 			=> $tipo_envio, //El ambiente al que se enviará, puede ser: {prueba, produccion}
            "tipo_envio" 			=> "inmediato" //aquí puedes definir si se enviará de inmediato a sunat
        );

        //datos del cliente
        $tipo_doc_cliente = get_post_meta( $order->get_id(), 'tiendapro_facturalaya_tipo_documento', true );
        $data["cliente"] = array(
            "tipo_docidentidad" 	=> $tipo_doc_cliente, //{0: SINDOC, 1: DNI, 6: RUC}
            "numerodocumento"		=> get_post_meta( $order->get_id(), 'tiendapro_facturalaya_registro', true ), //Es opcional solo cuando tipo_docidentidad es 0, caso contrario se debe ingresar el número de ruc
            "nombre" 				=> get_post_meta( $order->get_id(), 'tiendapro_facturalaya_razonsocial', true ), //Es opcional solo cuando tipo_docidentidad es 1, caso contrario es obligatorio ingresar aquí la razón social
            "email" 				=> $order->get_billing_email(), //opcional: (si tiene correo se enviará automáticamente el email)
            "direccion" 			=> get_post_meta( $order->get_id(), 'tiendapro_facturalaya_domiciliofiscal', true ), //opcional: 
            "ubigeo" 				=> get_post_meta( $order->get_id(), 'tiendapro_facturalaya_ubigeo', true ),
            "sexo" 					=> "", //opcional: masculino
            "fecha_nac" 			=> "", //opcional: 
            "celular" 				=> "" //opcional
        );

        $tipo_cpe = '03';
        if ($tipo_doc_cliente == '6') {
            $tipo_cpe = '01';
        }

        //Cabecera del Comprobante
        $data["cabecera_comprobante"] = array(
            "tipo_documento" 		=> $tipo_cpe,  //{"01": FACTURA, "03": BOLETA}
            "moneda" 				=> $options['tiendapro_facturalaya_currency'],  //{"USD", "PEN"}
            "idsucursal" 			=> $options['tiendapro_facturalaya_sucursal'],  //{ID DE SUCURSAL}
            "id_condicionpago" 		=> "",  //condicionpago_comprobante
            "fecha_comprobante" 	=> date( 'd/m/Y', current_time( 'timestamp', 0 ) ) ,  //fecha_comprobante
            "nro_placa" 			=> "",  //nro_placa_vehiculo
            "nro_orden" 			=> "TV_".$order_id,  //nro_orden
            "guia_remision" 		=> "",  //guia_remision_manual
            "descuento_porcentaje" 	=> 0,  //10 = 10%, 45 = 45% (máximo 2 decimales)
            "descuento_monto" 		=> $order->get_total_discount(), //Woocomerce solo guarda el monto, no el porcentaje.
            "observacion" 			=> "",  //observacion_documento
        );
        
        $detalle = array();
        foreach( $order->get_items() as $product_key => $item ) {
            $product = $item->get_product();
            $product_unit_price = round(($item->get_total()+$item->get_total_tax())/$item->get_quantity(),2); //valor sin descuento

            $detalle[] = array(
                "idproducto" 			=> 0,  //"idarticulo":"11604",
                "codigo"				=> $item->get_id(),
                "afecto_icbper" 		=> "no",  //"afecto_icbper":"no",
                "id_tipoafectacionigv" 	=> 10,  //"id_tipoafectacionigv":"10",
                "descripcion" 			=> $item->get_name(),  //"descripcion":"Zapatos",
                "idunidadmedida" 		=> $UND,  //"idunidadmedida":"2", //NIU - ZZ
                "precio_venta" 			=> $product_unit_price,  //"precio":"1703.5",
                "cantidad" 				=> $item->get_quantity(),  //"cantidad":"1"
            );
        }

        //datos del envío si esta activado ---------------------------------------------------------
        $order_shipping_total = round(($order->get_shipping_total()+$order->get_shipping_tax()),2);
        if (!($order_shipping_total > 0)) {
            $conf_enable_shipping = 0; //desactivar la linea de pedido en la factura si este es cero
        }

        //Agregar el envío a los items en caso este incluido como una linea de producto
        if ($conf_enable_shipping == 1) {
            $detalle[] = array(
                "idproducto" 			=> 0,  //"idarticulo":"11604",
                "codigo"				=> 'ENVIO',
                "afecto_icbper" 		=> "no",  //"afecto_icbper":"no",
                "id_tipoafectacionigv" 	=> 10,  //"id_tipoafectacionigv":"10",
                "descripcion" 			=> 'ENVIO - '.$order->get_shipping_method(),  //"descripcion":"Zapatos",
                "idunidadmedida" 		=> 'ZZ',  //"idunidadmedida":"2", //NIU - ZZ
                "precio_venta" 			=> $order_shipping_total,  //"precio":"1703.5",
                "cantidad" 				=> 1,  //"cantidad":"1"
            );
        }

        $data["detalle"] = $detalle;

        $numero_doc = get_post_meta( $order->get_id(), 'tiendapro_facturalaya_numero_doc', true );
        if (!$numero_doc) {
            $resp_api_ws = tiendapro_facturalaya_sendSunatNF($data);
            $resp_api = json_decode($resp_api_ws, true);
            if(empty($resp_api)) {
                $resp['success'] = false;
                $resp['message'] = $resp_api['mensaje'];
                return $resp;
            }
            
            if($resp_api['respuesta'] == 'error') {
                $resp['success'] = false;
                $resp['message'] = $resp_api['mensaje'];
                return $resp;
            }
            //$resp_api['documento'] = {"respuesta":"ok","id_contribuyente":"1","id_tipodoc_electronico":"03","serie_comprobante":"B001","numero_comprobante":405,"tipo_envio_sunat":"prueba"}
            
            if(!isset($resp_api['documento']) || empty($resp_api['documento'])) {
                $resp['success'] = false;
                $resp['message'] = 'No se encuentran los datos del comprobante';
                return $resp;
            }

            $documento = $resp_api['documento'];
            $id_contribuyente = $documento['id_contribuyente'];
            $tipo_cpe = $documento['id_tipodoc_electronico'];
            $serie = $documento['serie_comprobante'];
            $numero = $documento['numero_comprobante'];
            $ambiente_sistema = $documento['tipo_envio_sunat']; //prueba, produccion

            update_post_meta( $order->get_id(), 'tiendapro_facturalaya_id_contribuyente', sanitize_text_field($id_contribuyente) );
            update_post_meta( $order->get_id(), 'tiendapro_facturalaya_tipo_cpe', sanitize_text_field($tipo_cpe));
            update_post_meta( $order->get_id(), 'tiendapro_facturalaya_serie_doc', sanitize_text_field($serie));
            update_post_meta( $order->get_id(), 'tiendapro_facturalaya_numero_doc', sanitize_text_field($numero));
            update_post_meta( $order->get_id(), 'tiendapro_facturalaya_ambiente_sistema', sanitize_text_field($ambiente_sistema) );
            
        }

        $resp['success'] = true;
        return $resp;
    }
}
//-------------------------------------------------------------------------------------------------------
function tiendapro_facturalaya_sendSunat ($data, $rutaApi) {

  $curl = curl_init();

  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  $URL = $options['tiendapro_facturalaya_url'];
  $TOKEN = $options['tiendapro_facturalaya_tokem'];

  //echo $URL.'/'.$rutaApi;

  curl_setopt_array($curl, array(
    CURLOPT_URL => $URL.'/'.$rutaApi,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => "",
    CURLOPT_CONNECTTIMEOUT => 120,
    CURLOPT_TIMEOUT => 120,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => "POST",
    CURLOPT_POSTFIELDS => $data, //$data
    CURLOPT_HTTPHEADER => array(
        "Authorization: Bearer ".$TOKEN,
        "Content-Type: application/json",
        "cache-control: no-cache"
    ),
  ));

  $response = curl_exec($curl);
  $err = curl_error($curl);

  curl_close($curl);


  if ($err) {
      echo "cURL Error #:" . $err;
  } else {
    $SUNAT_respuesta = json_decode($response,true);
    return $SUNAT_respuesta;
  }

}
//-------------------------------------------------------------------------------------------------------
function tiendapro_facturalaya_sendSunatNF ($data) {
	$options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
	$URL = $options['tiendapro_facturalaya_url'];
	$TOKEN = $options['tiendapro_facturalaya_tokem'];

	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $URL);
	curl_setopt(
		$ch, CURLOPT_HTTPHEADER, array(
			"Authorization: Bearer ".$TOKEN,
			"Content-Type: application/json",
			"cache-control: no-cache"
		)
	);
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 120);
	curl_setopt($ch, CURLOPT_TIMEOUT, 120);
	$response  = curl_exec($ch);
	$err = curl_error($ch);
	curl_close($ch);

	if($err) {
		echo "cURL Error #:" . $err;
	} else {
		return $response;
	}
}

//-------------------------------------------------------------------------------------------------------
function tipo_doc_cliente ($idDoc) {
  $documento = "";
  switch ($idDoc) {
    case '1':
      $documento = 'DNI';
      break;

    case 'A':
      $documento = 'Doc.trib.no.dom.sin.ruc';
      break;
    case '0':
      $documento = 'CE';
      break;
    case '6'://antes 4
      $documento = 'RUC';
      break;
    case '7':
      $documento = 'DNI';
      break;

    default:
      $documento = 'RUC';
      break;
  }
  return $documento;
}
//-------------------------------------------------------------------------------------------------------
function calcularNeto ($mtotal, $igv) {
  $total_neto = round($mtotal,2) / (1+round('0.'.$igv,2));
  return $total_neto;
}
//-------------------------------------------------------------------------------------------------------
function getCPETypeID ($orderId) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  $var = get_post_meta( $orderId, 'tiendapro_facturalaya_tipo_documento', true );
  return $var;
}
//-------------------------------------------------------------------------------------------------------
function getNroCPE ($orderId) {
    $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
    $num_doc = intval(get_post_meta( $orderId, 'tiendapro_facturalaya_numero_doc', true ));
    if (CPEP_PLATAFORMA == 'facturalaya.com') {
        $serie_doc = get_post_meta( $orderId, 'tiendapro_facturalaya_serie_doc', true );
        if ($num_doc > 0) {
            $documento = $serie_doc.'-'.$num_doc;
        }
    }
    return $documento;
}
//-------------------------------------------------------------------------------------------------------
function getCPExternalId ($orderId) {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  $var = get_post_meta( $orderId, 'tiendapro_facturalaya_doc_externalid', true );
  return $var;
}
//-------------------------------------------------------------------------------------------------------
function getCPEUrls ($orderId, $nocdr) {

  if (CPEP_PLATAFORMA == 'facturalaya.com')  {
    $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
    $URL = $options['tiendapro_facturalaya_url'];
    $parse = parse_url($URL);
    $dominio = $parse['host'];

    $id_contribuyente = get_post_meta( $orderId, 'tiendapro_facturalaya_id_contribuyente', true );
    $tipo_cpe = get_post_meta( $orderId, 'tiendapro_facturalaya_tipo_cpe', true );
    $serie = get_post_meta( $orderId, 'tiendapro_facturalaya_serie_doc', true );
    $numero = get_post_meta( $orderId, 'tiendapro_facturalaya_numero_doc', true );
    $ambiente_sistema = get_post_meta( $orderId, 'tiendapro_facturalaya_ambiente_sistema', true );

    $url_pdf_a4 = "https://$dominio/facturacion/download/downloadpdf/$id_contribuyente/$tipo_cpe/$serie/$numero/pdf/a4";
    $url_pdf_ticket = "https://$dominio/facturacion/download/downloadpdf/$id_contribuyente/$tipo_cpe/$serie/$numero/pdf/ticket";
    $url_xml = "https://$dominio/facturacion/download/downloadcpe/$id_contribuyente/$tipo_cpe/$serie/$numero/xml_cpe_zip";
    $url_cdr = "https://$dominio/facturacion/download/downloadcpe/$id_contribuyente/$tipo_cpe/$serie/$numero/xml_cdr_zip";
    
    if ($numero != '') {
        echo '<a href="'.$url_pdf_a4.'" target="_blank" id="descargarPDF" data-orderid="'.$orderId.'" >
            <img style="max-width: 30px; cursor: pointer;" src="https://facturalaya.com/sys/img/svg/pdf_cpe.svg" /> </a> ';
        echo '<a href="'.$url_pdf_ticket.'" target="_blank" id="descargarPDF" data-orderid="'.$orderId.'" >
            <img style="max-width: 30px; cursor: pointer;" src="https://facturalaya.com/sys/img/svg/ticket_cpe.svg" /> </a> ';
        echo '<a href="'.$url_xml.'" target="_blank" id="descargarXML" data-orderid="'.$orderId.'"> <img style="max-width: 30px; cursor: pointer;" src="https://facturalaya.com/sys/img/svg/xml_cpe.svg" /> </a> ';

      if ($nocdr) {
        echo '<a href="'.$url_cdr.'" target="_blank" id="descargarCDR" data-orderid="'.$orderId.'"> <img style="max-width: 30px; cursor: pointer;" src="https://facturalaya.com/sys/img/svg/xml_cdr.svg" /> </a>';
      }
    } else {
      echo "<b>Sin CPE</b>";
    }

  }

}
//-------------------------------------------------------------------------------------------------------
function getApiUrl() {
  $options = get_option( TIENDAPRO_FACTURALAYA_SETTINGS );
  $URL = $options['tiendapro_facturalaya_url'];
  return $URL;
}

function checkOptionArrayClean ($array, $key) {
  if (is_array($array)) {
    $return = (array_key_exists($key, $array)) ? $array[$key] : '';
  } else {
    $return = '';
  }

  return $return;
}
//-------------------------------------------------------------------------------------------------------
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
?>
