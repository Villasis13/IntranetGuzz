// Préstamos en recuperación (Prestamos/recuperacion/<id>): acuerdos y abonos parciales

function formato_soles(v) {
    return 'S/ ' + (parseFloat(v) || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

// Muestra si el monto acordado es un descuento o un recargo frente a la deuda actual
function diferencia_acuerdo() {
    var saldo = parseFloat($('#saldo_actual').val()) || 0;
    var monto = parseFloat($('#acuerdo_monto').val());
    var $txt = $('#acuerdo_diferencia').removeClass('text-success text-danger text-muted');
    if (isNaN(monto)) { $txt.text(''); return; }
    var dif = Math.round((monto - saldo) * 100) / 100;
    if (dif < 0) $txt.addClass('text-success').text('Descuento de ' + formato_soles(-dif) + ' sobre la deuda');
    else if (dif > 0) $txt.addClass('text-danger').text('Recargo de ' + formato_soles(dif) + ' sobre la deuda');
    else $txt.addClass('text-muted').text('Igual a la deuda pendiente');
}

// Con frecuencia "Libre" la próxima fecha es opcional
function frecuencia_acuerdo() {
    $('#req_proxima').toggle($('#acuerdo_frecuencia').val() !== 'Libre');
}

function metodo_abono() {
    var efectivo = $('#abono_metodo option:selected').data('efectivo') == 1;
    $('.abono-digital').toggle(!efectivo);
}

function guardar_acuerdo() {
    var valor = true;
    var boton = 'btn-guardar-acuerdo';
    var monto = $('#acuerdo_monto').val();
    var abono = $('#acuerdo_abono_sugerido').val();
    var frecuencia = $('#acuerdo_frecuencia').val();
    var fecha = $('#acuerdo_proxima_fecha').val();

    valor = validar_campo_vacio('acuerdo_monto', monto, valor);
    if (frecuencia !== 'Libre') valor = validar_campo_vacio('acuerdo_proxima_fecha', fecha, valor);
    if (valor && !(parseFloat(monto) > 0)) {
        respuesta('El monto acordado debe ser mayor a cero', 'error');
        valor = false;
    }
    if (valor && abono !== '' && parseFloat(abono) > parseFloat(monto)) {
        respuesta('El abono sugerido no puede ser mayor al monto acordado', 'error');
        $('#acuerdo_abono_sugerido').css('border', 'solid #ff4d4d');
        valor = false;
    }
    if (!valor) return;

    $.ajax({
        type: "POST",
        url: urlweb + "api/Prestamos/guardar_acuerdo_recuperacion",
        data: {
            id_prestamo: $('#id_prestamo').val(),
            acuerdo_monto: monto,
            acuerdo_abono_sugerido: abono,
            acuerdo_frecuencia: frecuencia,
            acuerdo_proxima_fecha: fecha,
            acuerdo_observacion: $.trim($('#acuerdo_observacion').val())
        },
        dataType: 'json',
        beforeSend: function () { cambiar_estado_boton(boton, 'Guardando...', true); },
        success: function (r) {
            cambiar_estado_boton(boton, '<i class="fa fa-save me-2"></i>Guardar acuerdo', false);
            switch (r.result.code) {
                case 1:
                    respuesta('¡Acuerdo registrado!', 'success');
                    setTimeout(function () { location.reload(); }, 1000);
                    break;
                case 4:
                    respuesta('El préstamo ya no está en recuperación', 'error');
                    break;
                case 6:
                    respuesta('Revise los datos del acuerdo', 'error');
                    break;
                default:
                    respuesta('Error al registrar el acuerdo', 'error');
                    break;
            }
        },
        error: function () {
            cambiar_estado_boton(boton, '<i class="fa fa-save me-2"></i>Guardar acuerdo', false);
            respuesta('Error de conexión', 'error');
        }
    });
}

function guardar_abono() {
    var valor = true;
    var boton = 'btn-guardar-abono';
    var monto = $('#abono_monto').val();
    var saldo = parseFloat($('#saldo_actual').val()) || 0;

    valor = validar_campo_vacio('abono_monto', monto, valor);
    if (valor && !(parseFloat(monto) > 0)) {
        respuesta('El abono debe ser mayor a cero', 'error');
        valor = false;
    }
    if (valor && parseFloat(monto) > saldo) {
        respuesta('El abono no puede ser mayor a lo que falta pagar (' + formato_soles(saldo) + ')', 'error');
        $('#abono_monto').css('border', 'solid #ff4d4d');
        valor = false;
    }
    if (!valor) return;

    var efectivo = $('#abono_metodo option:selected').data('efectivo') == 1;
    $.ajax({
        type: "POST",
        url: urlweb + "api/Prestamos/guardar_abono_recuperacion",
        data: {
            id_prestamo: $('#id_prestamo').val(),
            abono_monto: monto,
            abono_metodo: $('#abono_metodo').val(),
            abono_operacion: efectivo ? '' : $.trim($('#abono_operacion').val()),
            abono_banco: efectivo ? '' : $('#abono_banco').val(),
            abono_cuenta_receptora: efectivo ? '' : $.trim($('#abono_cuenta_receptora').val()),
            abono_observacion: $.trim($('#abono_observacion').val())
        },
        dataType: 'json',
        beforeSend: function () { cambiar_estado_boton(boton, 'Guardando...', true); },
        success: function (r) {
            cambiar_estado_boton(boton, '<i class="fa fa-save me-2"></i>Registrar abono', false);
            switch (r.result.code) {
                case 1:
                    respuesta('¡Abono registrado!', 'success');
                    if (r.result.id_pago) {
                        window.open(urlweb + 'Cobros/generar_documento/' + r.result.id_pago, '_blank');
                    }
                    setTimeout(function () { location.reload(); }, 1000);
                    break;
                case 3:
                    respuesta('La caja está cerrada: ábrala para registrar abonos', 'error');
                    break;
                case 4:
                    respuesta('El préstamo ya no está en recuperación', 'error');
                    break;
                case 5:
                    respuesta('El abono supera lo que falta pagar. Actualice la pantalla.', 'error');
                    break;
                case 6:
                    respuesta('Revise el monto y el método de pago', 'error');
                    break;
                default:
                    respuesta('Error al registrar el abono', 'error');
                    break;
            }
        },
        error: function () {
            cambiar_estado_boton(boton, '<i class="fa fa-save me-2"></i>Registrar abono', false);
            respuesta('Error de conexión', 'error');
        }
    });
}
