function guardar_venta(){
    var valor = true;
    var id_cliente = $('#id_cliente').val();
    var venta_producto = $('#venta_producto').val();
    var venta_precio = $('#venta_precio').val();
    var venta_pago = $('#venta_pago').val();
    var id_prestamos = $('#id_prestamos_garantia').val() || '';
    
    valor = validar_campo_vacio('id_cliente', id_cliente, valor);
    valor = validar_campo_vacio('venta_producto', venta_producto, valor);
    valor = validar_campo_vacio('venta_precio', venta_precio, valor);
    valor = validar_campo_vacio('venta_pago', venta_pago, valor);
    
    var origen = valor ? datos_origen_dinero() : null;
    if(valor && origen){
        $.ajax({
            type: "POST",
            url: urlweb + "api/ventas/guardar_realizar_venta",
            data: {
                origen_metodo: origen.origen_metodo,
                origen_cuenta: origen.origen_cuenta,
                origen_operacion: origen.origen_operacion,
                id_cliente: id_cliente,
                venta_producto: venta_producto,
                venta_precio: venta_precio,
                venta_pago: venta_pago,
                id_prestamos: id_prestamos
            },
            dataType: 'json',
            success:function (r) {
                switch (r.result.code) {
                    case 1:
                        respuesta('¡Venta Realizada!', 'success');
                        $('#dni_post').val('');
                        setTimeout(function () {
                            // window.open(urlweb + 'Prestamos/generar_documento/' + r.result.id_p, '_blank');
                            location.reload();
                        }, 1000);
                        break;
                    case 2:
                        respuesta('Error al guardar', 'error');
                        break;
                    case 3:
                        respuesta('Monto incorrecto', 'error');
                        break;
                    case 4:
                        respuesta('Esta garantía no está habilitada para la venta.', 'error');
                        break;
                    case 5:
                        respuesta('El cliente está al día con sus pagos: su garantía no se puede vender.', 'error');
                        break;
                    case 6:
                        respuesta('Esta garantía ya fue vendida.', 'error');
                        break;
                    case 7:
                        respuesta('Indique cómo pagó el cliente.', 'error');
                        break;
                    default:
                        respuesta('¡Algo catastrofico ha ocurrido!', 'error');
                        break;
                }
            }
        });
    }
}

// Al elegir una garantía de préstamo se llena el producto (no editable) y se sugiere su valor asignado
function seleccionar_garantia_venta() {
    var $op = $('#id_prestamos_garantia option:selected');
    if ($('#id_prestamos_garantia').val()) {
        $('#venta_producto').val($op.data('garantia')).prop('readonly', true).addClass('bg-light');
        if ($op.data('valor') && !$('#venta_precio').val()) {
            $('#venta_precio').val($op.data('valor'));
        }
    } else {
        $('#venta_producto').val('').prop('readonly', false).removeClass('bg-light');
    }
}
function guardar_pago_venta(){
    var valor = true;
    var id_venta = $('#id_venta').val();
    var venta_pago_monto = $('#venta_pago_monto').val();
    
    valor = validar_campo_vacio('id_venta', id_venta, valor);
    valor = validar_campo_vacio('venta_pago_monto', venta_pago_monto, valor);
    
    var origen = valor ? datos_origen_dinero() : null;
    if(valor && origen){
        $.ajax({
            type: "POST",
            url: urlweb + "api/ventas/guardar_pago_venta",
            data: {
                origen_metodo: origen.origen_metodo,
                origen_cuenta: origen.origen_cuenta,
                origen_operacion: origen.origen_operacion,
                id_venta: id_venta,
                venta_pago_monto: venta_pago_monto,
            },
            dataType: 'json',
            success:function (r) {
                switch (r.result.code) {
                    case 1:
                        respuesta('¡Pago Realizado!', 'success');
                        setTimeout(function () {
                            window.location.href = urlweb + 'Ventas/inicio/';
                            // window.open(urlweb + 'Prestamos/generar_documento/' + r.result.id_p, '_blank');
                            location.reload();
                        }, 1000);
                        break;
                    case 2:
                        respuesta('Error al guardar', 'error');
                        break;
                    case 3:
                        respuesta('Monto incorrecto', 'error');
                        break;
                    case 7:
                        respuesta('Indique cómo pagó el cliente.', 'error');
                        break;
                    default:
                        respuesta('¡Algo catastrofico ha ocurrido!', 'error');
                        break;
                }
            }
        });
    }
}