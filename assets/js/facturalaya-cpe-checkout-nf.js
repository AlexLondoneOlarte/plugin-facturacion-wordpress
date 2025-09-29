//facturalaya_cpe_tipo_documento

jQuery(document).ready(function($) {

  $(".ubigeo").css("display", "none");

        $('form.checkout').on('change', 'select#facturalaya_cpe_tipo_documento', function(e){
            //e.preventDefault();
            //var a = $(this).val();

            $('#facturalaya_cpe_registro').val('');
            $('#facturalaya_cpe_razonsocial').val('');
            $('#facturalaya_cpe_domiciliofiscal').val('');
            $('#facturalaya_cpe_ubigeo').val('');

            if ($("select#facturalaya_cpe_tipo_documento option[value='6']").attr('selected')) {
              $(".facturalaya-company").css("display", "block");
            } else {
              $(".facturalaya-company").css("display", "none");
            }

            //nonce = jQuery(this).attr("data-nonce");
            tipo_doc_cliente = $( "select#facturalaya_cpe_tipo_documento option:selected" ).val();
            nro_doc_cliente = $('#facturalaya_cpe_registro').val();
            //tipo_doc_cliente = '6';
            //nro_doc_cliente = '20600980794';

            //alert(tipo_doc_cliente);
            // Update checkout event
            //$('body').trigger('update_checkout');
        });

        $( "#facturalaya_cpe_registro" ).on("input", function(){
          tipo_doc_cliente = $( "select#facturalaya_cpe_tipo_documento option:selected" ).val();
          nro_doc_cliente = $('#facturalaya_cpe_registro').val();

          nombreDocumento = '';
          if (tipo_doc_cliente == 1) {
            nombreDocumento = 'DNI';
          } else if (tipo_doc_cliente == 6) {
            nombreDocumento = 'RUC';
          }
          //

          if ((tipo_doc_cliente==1 && nro_doc_cliente.length == 8) || (tipo_doc_cliente==6 && nro_doc_cliente.length == 11)) {
               //e.preventDefault();
               jQuery.ajax({
                  type : "post",
                  url : ajax_cpe_peru.ajax_url,
                  beforeSend: function (qXHR, settings) {
                     $('#facturalaya_cpe_razonsocial').val('Obteniendo datos...');
                     $('#facturalaya_cpe_domiciliofiscal').val('Obteniendo datos...');
                  },
                  data : {action: "cpe_peru_getCliente", tipo_doc_cliente : tipo_doc_cliente, nro_doc_cliente: nro_doc_cliente},
                  success: function(response ) {
                     // console.log(response);
                    if(response.respuesta == 'ok') {
                      if (tipo_doc_cliente == '6') {
                        $('#facturalaya_cpe_razonsocial').val(response.data.razon_social);
                        $('#facturalaya_cpe_domiciliofiscal').val(response.data.direccion);
                        $('#facturalaya_cpe_ubigeo').val(response.data.codigo_ubigeo);
                      } else if (tipo_doc_cliente == '1') {
                        $('#facturalaya_cpe_razonsocial').val(response.data.nombre);
                        $('#facturalaya_cpe_domiciliofiscal').val('');
                        $('#facturalaya_cpe_ubigeo').val('');
                      }
                    } else {
                      $('#facturalaya_cpe_razonsocial').val('No se encontró el '.nombreDocumento);
                      $('#facturalaya_cpe_domiciliofiscal').val('No se encontró el '.nombreDocumento);
                    }
                  }
               });

          }

        });
});
