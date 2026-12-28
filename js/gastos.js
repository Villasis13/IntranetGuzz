// Gastos de Empresa (Gastos/inicio)

function limpiar_gasto() {
    $('#id_gasto_empresa_categoria').val('');
    $('#gasto_empresa_descripcion').val('');
    $('#gasto_empresa_monto').val('');
    $('#gasto_empresa_comprobante').val('');
    $('#gasto_empresa_origen').val('');
    $('#gasto_empresa_fecha').val(new Date().toLocaleDateString('en-CA'));
    $('#modalGasto .form-control').css('border', '');
    aviso_origen_gasto();
}

function aviso_origen_gasto() {
    var origen = $('#gasto_empresa_origen').val();
    $('#aviso_origen_caja').toggle(origen === 'Caja');
    $('#aviso_origen_otro').toggle(origen !== '' && origen !== 'Caja');
}

function guardar_gasto() {
    var valor = true;
    var boton = 'btn-guardar-gasto';
    var id_categoria = $('#id_gasto_empresa_categoria').val();
    var descripcion = $.trim($('#gasto_empresa_descripcion').val());
    var monto = $('#gasto_empresa_monto').val();
    var fecha = $('#gasto_empresa_fecha').val();
    var origen = $('#gasto_empresa_origen').val();
    var comprobante = $.trim($('#gasto_empresa_comprobante').val());

    valor = validar_campo_vacio('id_gasto_empresa_categoria', id_categoria, valor);
    valor = validar_campo_vacio('gasto_empresa_fecha', fecha, valor);
    valor = validar_campo_vacio('gasto_empresa_descripcion', descripcion, valor);
    valor = validar_campo_vacio('gasto_empresa_monto', monto, valor);
    valor = validar_campo_vacio('gasto_empresa_origen', origen, valor);

    if (valor && !(parseFloat(monto) > 0)) {
        respuesta('El monto debe ser mayor a cero', 'error');
        $('#gasto_empresa_monto').css('border', 'solid #ff4d4d');
        valor = false;
    }

    if (valor) {
        $.ajax({
            type: "POST",
            url: urlweb + "api/Gastos/guardar_gasto",
            data: {
                id_gasto_empresa_categoria: id_categoria,
                gasto_empresa_descripcion: descripcion,
                gasto_empresa_monto: monto,
                gasto_empresa_fecha: fecha,
                gasto_empresa_origen: origen,
                gasto_empresa_comprobante: comprobante
            },
            dataType: 'json',
            beforeSend: function () {
                cambiar_estado_boton(boton, 'Guardando...', true);
            },
            success: function (r) {
                cambiar_estado_boton(boton, '<i class="fa fa-save me-2"></i>Guardar', false);
                switch (r.result.code) {
                    case 1:
                        respuesta('¡Gasto registrado!', 'success');
                        setTimeout(function () { location.reload(); }, 1000);
                        break;
                    case 3:
                        respuesta('Saldo insuficiente en caja para este gasto', 'error');
                        $('#gasto_empresa_monto').css('border', 'solid #ff4d4d');
                        break;
                    case 4:
                        respuesta('La caja está cerrada: elija otro origen o abra la caja', 'error');
                        $('#gasto_empresa_origen').css('border', 'solid #ff4d4d');
                        break;
                    case 6:
                        respuesta('Revise los datos: la fecha no puede ser futura y todos los campos obligatorios deben estar completos', 'error');
                        break;
                    default:
                        respuesta('Error al registrar el gasto', 'error');
                        break;
                }
            },
            error: function () {
                cambiar_estado_boton(boton, '<i class="fa fa-save me-2"></i>Guardar', false);
                respuesta('Error de conexión al registrar el gasto', 'error');
            }
        });
    }
}

function preguntar_anular_gasto(id_gasto, desde_caja) {
    Swal.fire({
        title: '¿Anular este gasto?',
        html: desde_caja
            ? 'El monto se <b>devolverá a la caja</b>. Solo es posible mientras esa caja siga abierta.'
            : 'El gasto quedará registrado como anulado.',
        icon: 'warning',
        input: 'text',
        inputPlaceholder: 'Motivo de la anulación',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Sí, anular',
        cancelButtonText: 'Cancelar',
        inputValidator: function (v) {
            if (!v || !v.trim()) return 'Indique el motivo';
        }
    }).then(function (result) {
        if (result.isConfirmed) {
            anular_gasto(id_gasto, result.value.trim());
        }
    });
}

function anular_gasto(id_gasto, motivo) {
    $.ajax({
        type: "POST",
        url: urlweb + "api/Gastos/anular_gasto",
        data: { id_gasto_empresa: id_gasto, motivo: motivo },
        dataType: 'json',
        success: function (r) {
            switch (r.result.code) {
                case 1:
                    respuesta('Gasto anulado', 'success');
                    setTimeout(function () { location.reload(); }, 1000);
                    break;
                case 3:
                    respuesta('No se puede anular: la caja de la que salió el dinero ya fue cerrada', 'error');
                    break;
                case 4:
                    respuesta('El gasto ya estaba anulado', 'error');
                    break;
                default:
                    respuesta('Error al anular el gasto', 'error');
                    break;
            }
        }
    });
}
