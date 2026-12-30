// Campos de app/view/caja/campos_origen_dinero.php (préstamos y ventas)

function origen_tipo() {
    return String($('#origen_metodo option:selected').data('tipo') || '');
}

// true cuando el usuario digitó la comisión: ya no se reemplaza por la tarifa al cambiar el monto
var comision_manual = false;

function origen_con_comision() {
    return String($('#bloque_origen').data('desembolso')) === '1' && ['yape', 'plin'].indexOf(origen_tipo()) !== -1;
}

function actualizar_origen_dinero() {
    var tipo = origen_tipo();
    $('.origen-digital').toggle(tipo !== '' && tipo !== 'efectivo');

    // Comisión Yape / Plin al entregar un préstamo: se sugiere la tarifa y se puede cambiar a mano.
    // El servidor la valida (OrigenDinero::comision)
    var $b = $('#bloque_origen');
    if (String($b.data('desembolso')) !== '1') return;
    var monto = parseFloat($('#monto_prestamo').val()) || 0;
    var aplica = origen_con_comision() && monto > 0;
    if (aplica && !comision_manual) {
        var tarifa = parseFloat(monto > parseFloat($b.data('tope')) ? $b.data('sobre') : $b.data('hasta'));
        $('#origen_comision_monto').val(tarifa.toFixed(2));
    }
    var comision = aplica ? (parseFloat($('#origen_comision_monto').val()) || 0) : 0;
    $('#origen_entrega_monto').text((monto - comision).toFixed(2));
    $('#origen_comision').toggle(aplica);
}

// Devuelve los datos para el envío, o null si falta algo (y avisa)
function datos_origen_dinero() {
    var tipo = origen_tipo();
    var cuenta = $.trim($('#origen_cuenta').val());
    var es_desembolso = String($('#bloque_origen').data('desembolso')) === '1';
    $('#origen_metodo, #origen_cuenta, #origen_comision_monto').css('border', '');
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
    var comision = '';
    if (origen_con_comision()) {
        comision = $.trim($('#origen_comision_monto').val());
        var c = parseFloat(comision);
        if (isNaN(c) || c < 0 || c >= (parseFloat($('#monto_prestamo').val()) || 0)) {
            $('#origen_comision_monto').css('border', 'solid #ff4d4d');
            respuesta('Ingrese una comisión válida: 0 o más, y menor al monto del préstamo', 'error');
            return null;
        }
    }
    return {
        origen_comision: comision,
        origen_metodo: $('#origen_metodo').val(),
        origen_cuenta: tipo === 'efectivo' ? '' : cuenta,
        origen_operacion: tipo === 'efectivo' ? '' : $.trim($('#origen_operacion').val())
    };
}

$(document).on('input keyup', '#monto_prestamo', actualizar_origen_dinero);
$(document).on('input', '#origen_comision_monto', function () {
    comision_manual = true;
    actualizar_origen_dinero();
});
// Otra forma de entrega: se vuelve a sugerir la tarifa
$(document).on('change', '#origen_metodo', function () {
    comision_manual = false;
    actualizar_origen_dinero();
});
