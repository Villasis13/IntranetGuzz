// Campos de app/view/caja/campos_origen_dinero.php (préstamos y ventas)

function origen_tipo() {
    return String($('#origen_metodo option:selected').data('tipo') || '');
}

function actualizar_origen_dinero() {
    var tipo = origen_tipo();
    $('.origen-digital').toggle(tipo !== '' && tipo !== 'efectivo');

    // Comisión Yape / Plin al entregar un préstamo. El servidor la vuelve a calcular (OrigenDinero::comision)
    var $b = $('#bloque_origen');
    if (String($b.data('desembolso')) !== '1') return;
    var monto = parseFloat($('#monto_prestamo').val()) || 0;
    var aplica = (tipo === 'yape' || tipo === 'plin') && monto > 0;
    var comision = aplica ? parseFloat(monto > parseFloat($b.data('tope')) ? $b.data('sobre') : $b.data('hasta')) : 0;
    $('#origen_comision_monto').text(comision.toFixed(2));
    $('#origen_entrega_monto').text((monto - comision).toFixed(2));
    $('#origen_comision').toggle(aplica);
}

// Devuelve los datos para el envío, o null si falta algo (y avisa)
function datos_origen_dinero() {
    var tipo = origen_tipo();
    var cuenta = $.trim($('#origen_cuenta').val());
    var es_desembolso = String($('#bloque_origen').data('desembolso')) === '1';
    $('#origen_metodo, #origen_cuenta').css('border', '');
    if (tipo === '') {
        $('#origen_metodo').css('border', 'solid #ff4d4d');
        respuesta(es_desembolso ? 'Indique de dónde sale el dinero del préstamo' : 'Indique cómo pagó el cliente', 'error');
        return null;
    }
    if (es_desembolso && tipo !== 'efectivo' && cuenta === '') {
        $('#origen_cuenta').css('border', 'solid #ff4d4d');
        respuesta('Indique la cuenta de donde sale el dinero', 'error');
        return null;
    }
    return {
        origen_metodo: $('#origen_metodo').val(),
        origen_cuenta: tipo === 'efectivo' ? '' : cuenta,
        origen_operacion: tipo === 'efectivo' ? '' : $.trim($('#origen_operacion').val())
    };
}

$(document).on('input keyup', '#monto_prestamo', actualizar_origen_dinero);
