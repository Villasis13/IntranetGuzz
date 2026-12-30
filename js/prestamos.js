function cambiar_proximo_cobro(tipo){
    var fecha_prestamo = $('#fecha_prestamo2').val();
    var domingo = $('#select_domingos').val();
    var fecha_nueva = '';
    var num_cuotas = 0;

    if(tipo != 'diario'){
        $('#div_diario_domingos').hide(200);
        var fecha = new Date(fecha_prestamo);

        if(tipo == 'semanal'){
            fecha.setDate(fecha.getDate() + 7);
            num_cuotas = 7;
        } else {
            var mesActual = fecha.getMonth();
            var anioActual = fecha.getFullYear();

            // Obtener días del mes siguiente (30 o 31)
            var diasMesSiguiente = new Date(anioActual, mesActual + 1, 0).getDate();
            num_cuotas = diasMesSiguiente;

            fecha.setMonth(mesActual + 1);
            if (fecha.getDate() !== new Date(fecha.getFullYear(), mesActual + 1, 0).getDate()) {
                fecha.setDate(Math.min(fecha.getDate(), new Date(fecha.getFullYear(), fecha.getMonth() + 1, 0).getDate()));
            }
        }

        if(domingo == 'no' && fecha.getDay() == 0){
            fecha.setDate(fecha.getDate() + 1);
        }

        fecha_nueva = fecha.toISOString().split('T')[0];

    } else {
        $('#div_diario_domingos').hide(200);
        var fecha = new Date(fecha_prestamo);
        fecha.setDate(fecha.getDate() + 1);

        if(domingo == 'no' && fecha.getDay() == 0){
            fecha.setDate(fecha.getDate() + 1);
        }

        fecha_nueva = fecha.toISOString().split('T')[0];
        num_cuotas = 1;
    }

    $('#fecha_prox_cobro2').val(fecha_nueva);
    $('#prestamo_num_cuotas').val(num_cuotas);
}

function calcular_nuevo_credito() {
    var tipo      = $('#tipo_ajuste').val();
    var monto     = parseFloat($('#incremento').val()) || 0;
    var actual    = parseFloat($('#credito_actual_hidden').val()) || 0;
    var labels    = {
        incremento: 'Monto de Incremento (S/.)',
        disminucion: 'Monto de Disminución (S/.)',
        correccion: 'Monto de Corrección / Nuevo Crédito (S/.)'
    };

    $('#label_monto_ajuste').text(labels[tipo] || labels['incremento']);

    if (monto <= 0) {
        $('#nuevo_credito').val('').removeClass('text-success text-danger');
        return;
    }

    var nuevo;
    if (tipo === 'incremento') {
        nuevo = actual + monto;
    } else if (tipo === 'disminucion') {
        nuevo = actual - monto;
    } else {
        nuevo = monto;
    }

    $('#nuevo_credito').val(nuevo.toFixed(2));
    $('#nuevo_credito').removeClass('text-success text-danger')
                       .addClass(nuevo < 0 ? 'text-danger' : 'text-success');
}

function ajustar_linea_credito() {
    var tipo             = $('#tipo_ajuste').val();
    var monto            = parseFloat($('#incremento').val()) || 0;
    var actual           = parseFloat($('#credito_actual_hidden').val()) || 0;
    var clave_validacion = $('#clave_validacion').val();
    var motivo_aumento   = $('#motivo_aumento').val();

    if (!$('#incremento').val() || monto <= 0) {
        respuesta('Ingrese un monto válido mayor a cero', 'error');
        return;
    }
    if (!clave_validacion) {
        respuesta('Ingrese la clave de validación', 'error');
        return;
    }
    if (!motivo_aumento) {
        respuesta('Ingrese el motivo del ajuste', 'error');
        return;
    }

    var nuevo;
    if (tipo === 'incremento') {
        nuevo = actual + monto;
    } else if (tipo === 'disminucion') {
        nuevo = actual - monto;
        if (nuevo < 0) {
            respuesta('El monto de disminución supera el crédito actual (S/. ' + actual.toFixed(2) + ')', 'error');
            return;
        }
    } else {
        nuevo = monto;
    }

    var tipoTexto = { incremento: 'Incremento', disminucion: 'Disminución', correccion: 'Corrección' };
    var colorNuevo = nuevo >= actual ? '#28a745' : '#dc3545';

    Swal.fire({
        title: 'Confirmar ajuste de crédito',
        html: '<table class="table table-sm text-start mt-2">' +
              '<tr><td><b>Tipo:</b></td><td>' + tipoTexto[tipo] + '</td></tr>' +
              '<tr><td><b>Crédito anterior:</b></td><td>S/. ' + actual.toFixed(2) + '</td></tr>' +
              '<tr><td><b>Nuevo crédito:</b></td>' +
              '<td style="color:' + colorNuevo + ';font-weight:bold;">S/. ' + nuevo.toFixed(2) + '</td></tr>' +
              '</table>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, guardar',
        cancelButtonText: 'Cancelar'
    }).then(function(result) {
        if (result.isConfirmed) {
            guardar_nuevo_linea_credito();
        }
    });
}

function guardar_nuevo_linea_credito(){
    var boton            = "btn_alc";
    var id_cliente       = $('#id_cliente').val();
    var incremento       = $('#incremento').val();
    var tipo_ajuste      = $('#tipo_ajuste').val();
    var clave_validacion = $('#clave_validacion').val();
    var motivo_aumento   = $('#motivo_aumento').val();

    $.ajax({
        type: "POST",
        url: urlweb + "api/prestamos/guardar_nueva_linea_credito",
        data: {
            id_cliente:       id_cliente,
            incremento:       incremento,
            tipo_ajuste:      tipo_ajuste,
            clave_validacion: clave_validacion,
            motivo_aumento:   motivo_aumento
        },
        dataType: 'json',
        beforeSend: function () {
            cambiar_estado_boton(boton, 'Guardando...', true);
        },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-save\"></i> Guardar", false);
            switch (r.result.code) {
                case 1:
                    respuesta('¡Línea de crédito actualizada!', 'success');
                    setTimeout(function () {
                        window.location.href = urlweb + 'Prestamos/inicio';
                    }, 1000);
                    break;
                case 2:
                    respuesta('Error al guardar', 'error');
                    break;
                case 3:
                    respuesta('Contraseña Incorrecta', 'error');
                    break;
                case 4:
                    respuesta('El monto debe ser mayor que cero', 'error');
                    break;
                case 5:
                    respuesta('El monto de disminución supera el crédito actual', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                    break;
            }
        }
    });
}

function validar_monto_linea(){
    var monto_prestamo = parseFloat($('#monto_prestamo').val()) || 0;
    var linea_actual = parseFloat($('#linea_actual').val()) || 0;

    if(monto_prestamo > linea_actual){
        respuesta('EL monto del préstamo no puede ser mayor a la línea de crédito actual', 'error');
        $('#monto_prestamo').val(0);
    }
}

// Muestra los campos propios de vehículo solo cuando el tipo de garantía es "Vehículo"
// Check "Registrar garantía / garante": apagado por defecto.
// Al apagarlo se limpian los campos para que no se envíe nada por error.
function toggle_garantia_garante() {
    if ($('#check_garantia').is(':checked')) {
        $('#div_garantia_garante').slideDown(200);
    } else {
        $('#div_garantia_garante').slideUp(200);
        $('#div_garantia_garante').find('input[type="text"], input[type="file"], textarea, select').val('').css('border', '');
        $('#prestamo_garante').val('').trigger('change');
        $('#forzar_garante').val('0');
        ajustar_campos_garantia();
    }
}

function ajustar_campos_garantia() {
    if ($('#garantia_tipo').val() === 'Vehículo') {
        $('#div_garantia_vehiculo').show();
    } else {
        $('#div_garantia_vehiculo').hide();
        $('#garantia_placa, #garantia_chasis, #garantia_anho, #garantia_color').val('').css('border', '');
    }
}

// Autorización para prestar a un cliente moroso (se pide una vez y se reenvía en cada intento)
var autorizacion_moroso = null;

function pedir_autorizacion_moroso() {
    Swal.fire({
        title: 'Cliente MOROSO',
        html: '<p class="mb-2">Para otorgar este préstamo se requiere la autorización de administración o gerencia.</p>' +
              '<input id="sw_auth_usuario" class="swal2-input" placeholder="Usuario del administrador" autocomplete="off">' +
              '<input id="sw_auth_clave" type="password" class="swal2-input" placeholder="Contraseña" autocomplete="new-password">' +
              '<textarea id="sw_auth_motivo" class="swal2-textarea" placeholder="Motivo de la autorización"></textarea>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Autorizar y registrar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#b91c1c',
        focusConfirm: false,
        preConfirm: function () {
            var u = $.trim($('#sw_auth_usuario').val());
            var c = $('#sw_auth_clave').val();
            var m = $.trim($('#sw_auth_motivo').val());
            if (!u || !c || !m) {
                Swal.showValidationMessage('Complete usuario, contraseña y motivo');
                return false;
            }
            return { usuario: u, clave: c, motivo: m };
        }
    }).then(function (r) {
        if (r.isConfirmed) {
            autorizacion_moroso = r.value;
            guardar_prestamo();
        }
    });
}

function guardar_prestamo() {
    if ($('#cliente_moroso').val() === '1' && !autorizacion_moroso) {
        pedir_autorizacion_moroso();
        return;
    }
    var valor = true;
    var id_cliente = $('#id_cliente').val();
    var prestamo_monto = $('#monto_prestamo').val();
    var prestamo_interes = $('#interes').val();
    var prestamo_tipo_pago = $('input[name="tipo_pago2"]:checked').val();

    // Semanal lleva cuotas fijas: se normaliza antes de enviar
    var cuotas_fijas = cuotas_fijas_de(prestamo_tipo_pago);
    if (cuotas_fijas !== null) {
        $('#prestamo_num_cuotas').val(cuotas_fijas);
    }
    // Mensual: el campo trae los días del plazo y el préstamo es de una sola cuota
    var es_mensual = String(prestamo_tipo_pago).toLowerCase() === 'mensual';
    var prestamo_plazo_dias = es_mensual ? $('#prestamo_num_cuotas').val() : '';
    var prestamo_num_cuotas = es_mensual ? 1 : $('#prestamo_num_cuotas').val();
    var prestamo_fecha = $('#fecha_prestamo2').val();
    var prestamo_prox_cobro = $('#fecha_prox_cobro2').val();
    var prestamo_fecha_inicio = $('#prestamo_fecha_inicio').val();
    // Garantía y garante solo se envían si el check está activo
    var con_garantia = $('#check_garantia').is(':checked');
    var garantia_tipo = con_garantia ? $('#garantia_tipo').val() : '';
    var garantia_nombre = con_garantia ? $.trim($('#garantia_nombre').val()) : '';
    var garantia_descripcion = con_garantia ? $.trim($('#garantia_descripcion').val()) : '';
    var garantia_estado = con_garantia ? $('#garantia_estado').val() : '';
    var garantia_valor_real = con_garantia ? $('#garantia_valor_real').val() : '';
    var garantia_valor_asignado = con_garantia ? $('#garantia_valor_asignado').val() : '';
    var es_vehiculo = garantia_tipo === 'Vehículo';
    var garantia_placa = es_vehiculo ? $.trim($('#garantia_placa').val()).toUpperCase() : '';
    var garantia_chasis = es_vehiculo ? $.trim($('#garantia_chasis').val()).toUpperCase() : '';
    var garantia_anho = es_vehiculo ? $('#garantia_anho').val() : '';
    var garantia_color = es_vehiculo ? $.trim($('#garantia_color').val()) : '';
    var prestamo_garante = con_garantia ? $('#prestamo_garante').val() : '';
    var prestamo_motivo = $('#prestamo_motivo').val();
    var prestamo_comentario = $('#prestamo_comentario').val();
    var select_domingos = $('#select_domingos').val();
    var forzar = $('#forzar_garante').val();

    // Validaciones
    valor = validar_campo_vacio('id_cliente', id_cliente, valor);
    valor = validar_campo_vacio('monto_prestamo', prestamo_monto, valor);
    valor = validar_campo_vacio('interes', prestamo_interes, valor);
    valor = validar_campo_vacio('prestamo_num_cuotas', $('#prestamo_num_cuotas').val(), valor);
    if (valor && es_mensual && !(parseInt(prestamo_plazo_dias) > 0)) {
        respuesta('Ingrese la cantidad de días del plazo mensual', 'error');
        $('#prestamo_num_cuotas').css('border', 'solid #ff4d4d');
        valor = false;
    }
    valor = validar_campo_vacio('fecha_prestamo2', prestamo_fecha, valor);
    valor = validar_campo_vacio('fecha_prox_cobro2', prestamo_prox_cobro, valor);
    // Los campos de la garantía son opcionales: solo se validan si se llenaron
    valor = validar_campo_vacio('prestamo_motivo', prestamo_motivo, valor);
    valor = validar_campo_vacio('prestamo_comentario', prestamo_comentario, valor);
    valor = validar_campo_vacio('prestamo_fecha_inicio', prestamo_fecha_inicio, valor);

    if (valor && garantia_valor_real !== '' && garantia_valor_asignado !== ''
        && parseFloat(garantia_valor_asignado) > parseFloat(garantia_valor_real)) {
        respuesta('El valor asignado como garantía no puede ser mayor al valor real del bien', 'error');
        $('#garantia_valor_asignado').css('border', 'solid #ff4d4d');
        valor = false;
    }
    var anho_actual = new Date().getFullYear() + 1;
    if (valor && es_vehiculo && garantia_anho !== '' && (garantia_anho.length !== 4 || garantia_anho < 1950 || garantia_anho > anho_actual)) {
        respuesta('Ingrese un año de vehículo válido (1950 - ' + anho_actual + ')', 'error');
        $('#garantia_anho').css('border', 'solid #ff4d4d');
        valor = false;
    }

    var origen = valor ? datos_origen_dinero() : null;
    if(valor && origen){
        $.ajax({
            type: "POST",
            url: urlweb + "api/prestamos/guardar_prestamo",
            data: crear_form_data({
                origen_metodo: origen.origen_metodo,
                origen_cuenta: origen.origen_cuenta,
                origen_operacion: origen.origen_operacion,
                origen_comision: origen.origen_comision,
                id_cliente: id_cliente,
                prestamo_monto: prestamo_monto,
                prestamo_interes: prestamo_interes,
                prestamo_tipo_pago: prestamo_tipo_pago,
                prestamo_num_cuotas: prestamo_num_cuotas,
                prestamo_plazo_dias: prestamo_plazo_dias,
                prestamo_fecha: prestamo_fecha,
                prestamo_prox_cobro: prestamo_prox_cobro,
                prestamo_fecha_inicio: prestamo_fecha_inicio,
                garantia_tipo: garantia_tipo,
                garantia_nombre: garantia_nombre,
                garantia_descripcion: garantia_descripcion,
                garantia_estado: garantia_estado,
                garantia_valor_real: garantia_valor_real,
                garantia_valor_asignado: garantia_valor_asignado,
                garantia_placa: garantia_placa,
                garantia_chasis: garantia_chasis,
                garantia_anho: garantia_anho,
                garantia_color: garantia_color,
                prestamo_garante: prestamo_garante,
                prestamo_motivo: prestamo_motivo,
                prestamo_comentario: prestamo_comentario,
                select_domingos: select_domingos,
                con_garantia: con_garantia ? 1 : 0,
                forzar_garante: forzar,
                auth_usuario: autorizacion_moroso ? autorizacion_moroso.usuario : '',
                auth_clave: autorizacion_moroso ? autorizacion_moroso.clave : '',
                auth_motivo: autorizacion_moroso ? autorizacion_moroso.motivo : ''
            }, { 'garantia_fotos[]': con_garantia ? '#garantia_fotos' : null }),
            processData: false,
            contentType: false,
            dataType: 'json',
            success:function (r) {
                switch (r.result.code) {
                    case 1:
                        respuesta('¡Préstamo Guardado!', 'success');
                        setTimeout(function () {
                            window.open(urlweb + 'Prestamos/generar_documento/' + r.result.id_p, '_blank');
                            window.location.href = urlweb + 'Clientes/inicio';
                        }, 1000);
                        break;
                    case 2:
                        respuesta('Error al guardar', 'error');
                        break;
                    case 3:
                        respuesta('Monto insuficiente en caja', 'error');
                        break;
                    case 4:
                        Swal.fire({
                            title: 'Garante ya asociado',
                            text: 'Esta persona ya es garante de otro préstamo vigente. Si continúa, este será su segundo y último préstamo como garante: después ya no podrá ser garante de nadie más. ¿Desea continuar?',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#28a745',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Sí, continuar',
                            cancelButtonText: 'Cancelar'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $('#forzar_garante').val('1');
                                guardar_prestamo();
                            }
                        });
                        break;
                    case 8:
                        respuesta('Esta persona ya es garante de 2 préstamos vigentes (límite). No puede ser garante de otro.', 'error');
                        break;
                    case 5:
                        respuesta('El garante no puede ser el mismo titular del préstamo.', 'error');
                        break;
                    case 6:
                        respuesta('Revise los datos de la garantía: hay valores no válidos.', 'error');
                        break;
                    case 9:
                        autorizacion_moroso = null;
                        pedir_autorizacion_moroso();
                        break;
                    case 10:
                        autorizacion_moroso = null;
                        respuesta('Autorización no válida: usuario o contraseña incorrectos, o el usuario no es administrador.', 'error');
                        break;
                    case 11:
                        respuesta('Indique de dónde sale el dinero del préstamo y la cuenta.', 'error');
                        break;
                    case 12:
                        respuesta('La comisión no es válida: debe ser 0 o más, y menor al monto del préstamo.', 'error');
                        break;
                    default:
                        respuesta('¡Algo catastrofico ha ocurrido!', 'error');
                        break;
                }
            }
        });
    }
}

function transferir_prestamo(id_prestamos){
    $.ajax({
        type: "POST",
        url: urlweb + "api/prestamos/transferir_prestamo",
        data: {
            id_prestamos : id_prestamos
        },
        dataType: 'json',
        success:function (r) {
            switch (r.result.code) {
                case 1:
                    respuesta('¡Préstamo pasado a Recuperación!', 'success');
                    setTimeout(function () {
                        location.reload();
                    }, 1000);
                    break;
                case 2:
                    respuesta('Error al transferir préstamo', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrofico ha ocurrido!', 'error');
                    break;
            }
        }
    });
}

function guardar_pago_prestamo(){
    var valor = true;
    var boton = "btn-guardar-pago";

    var id_prestamo = $('#id_prestamo').val();
    var id_pago = $('#id_pago').val();
    var prestamo_prox_cobro = $('#prestamo_prox_cobro').val();
    var pago_metodo = $('#pago_metodo').val();

    // CUOTAS SELECCIONADAS (una o varias en la misma operación)
    var id_pagos = cuotas_seleccionadas().map(function (c) { return c.id; });
    if (id_pagos.length === 0) {
        respuesta('Debe seleccionar al menos una cuota para registrar el pago.', 'error');
        return false;
    }

    // NUEVOS CAMPOS DINÁMICOS
    var monto_pagar = $('#monto_pagar').val();
    var monto_recibido = $('#monto_recibido').val();
    var monto_vuelto = $('#monto_vuelto_db').val();
    var num_operacion = $('#num_operacion').val();
    var nombre_titular = $('#nombre_titular').val();
    var banco_entidad = $('#banco_entidad').val();
    var fecha_transferencia = $('#fecha_transferencia').val();
    var pago_observacion = $('#pago_observacion').val();
    // Cuenta receptora: dato interno de conciliación, no sale en el voucher
    var cuenta_receptora = $('#cuenta_receptora').val();

    // CAPTURAMOS EL DESCUENTO DINÁMICAMENTE
    var descuento = $('#descontar_cantidad').val();
    var tope_cuota = $('#total_cuotas_sel').val() || $('#monto_cuota_actual').val();

    if(descuento === "" || isNaN(descuento)) {
        descuento = 0;
    }

    if(parseFloat(descuento) > parseFloat(tope_cuota)) {
        respuesta('Error: El descuento supera el total de las cuotas seleccionadas.', 'error');
        return false;
    }

    // Validaciones obligatorias
    valor = validar_campo_vacio('id_prestamo', id_prestamo, valor);
    valor = validar_campo_vacio('pago_metodo', pago_metodo, valor);
    valor = validar_campo_vacio('monto_pagar', monto_pagar, valor);

    if(valor){
        $.ajax({
            type: "POST",
            url: urlweb + "api/cobros/guardar_pago",
            data: crear_form_data({
                id_prestamo : id_prestamo,
                id_pago: id_pago,
                id_pagos: id_pagos,
                prestamo_prox_cobro: prestamo_prox_cobro,
                pago_metodo: pago_metodo,
                monto_pagar: monto_pagar,
                monto_recibido: monto_recibido,
                monto_vuelto: monto_vuelto,
                num_operacion: num_operacion,
                nombre_titular: nombre_titular,
                banco_entidad: banco_entidad,
                fecha_transferencia: fecha_transferencia,
                pago_observacion: pago_observacion,
                cuenta_receptora: cuenta_receptora,
                descuento: descuento
            }, { 'comprobante_pago[]': '#comprobante_pago' }),
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function () {
                cambiar_estado_boton(boton, 'Guardando...', true);
            },
            success:function (r) {
                switch (r.result.code) {
                    case 1:
                        respuesta('¡Pago Guardado!', 'success');
                        setTimeout(function () {
                            window.open(urlweb + 'Cobros/generar_documento/' + r.result.id_pago, '_blank');
                            window.location.href = urlweb + 'Clientes/inicio';
                        }, 1000);
                        break;
                    case 2:
                        respuesta('Error al guardar', 'error');
                        cambiar_estado_boton(boton, 'Confirmar Pago', false);
                        break;
                    case 3:
                        respuesta('El monto supera a lo que falta pagar', 'error');
                        cambiar_estado_boton(boton, 'Confirmar Pago', false);
                        break;
                    case 6:
                    case 7:
                    case 8:
                        respuesta(r.result.message, 'error');
                        cambiar_estado_boton(boton, 'Confirmar Pago', false);
                        break;
                    default:
                        respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                        cambiar_estado_boton(boton, 'Confirmar Pago', false);
                        break;
                }
            }
        });
    }
}

function pasar_a_recuperacion(id_prestamo){
    $.ajax({
        type: "POST",
        url: urlweb + "api/Prestamos/pasar_a_recuperacion",
        data: { id_prestamo: id_prestamo },
        dataType: 'json',
        success: function (r) {
            switch (r.result.code) {
                case 1:
                    respuesta('Préstamo pasado a recuperación', 'success');
                    setTimeout(function () {
                        window.location.href = urlweb + 'Prestamos/recuperacion/' + id_prestamo;
                    }, 1000);
                    break;
                case 4:
                    respuesta('Solo se pueden pasar préstamos activos con saldo pendiente', 'error');
                    break;
                default:
                    respuesta('Error al pasar el préstamo a recuperación', 'error');
                    break;
            }
        }
    });
}

function cambiar_prestamo_a_antiguo(id_prestamo){
    var valor = true;
    if(valor){
        $.ajax({
            type: "POST",
            url: urlweb + "api/admin/cambiar_estado",
            data: {
                id_prestamo : id_prestamo,
            },
            dataType: 'json',
            success:function (r) {
                switch (r.result.code) {
                    case 1:
                        respuesta('¡Prestamo actualizado!', 'success');
                        setTimeout(function () {
                            window.location.href = (urlweb + 'Admin/inicio/');
                        }, 1000);
                        break;
                    case 2:
                        respuesta('Error al guardar', 'error');
                        break;
                    default:
                        respuesta('¡Algo catastrofico ha ocurrido!', 'error');
                        break;
                }
            }
        });
    }
}

function guardar_aplicar_descuento(id_prestamo){
    var valor = true;
    var input_resta_por_pagar = $('#input_resta_por_pagar').val();
    var descontar_cantidad = $('#descontar_cantidad').val();

    valor = validar_campo_vacio('input_resta_por_pagar', input_resta_por_pagar, valor);
    valor = validar_campo_vacio('descontar_cantidad', descontar_cantidad, valor);

    if(parseFloat(input_resta_por_pagar) < parseFloat(descontar_cantidad)){
        respuesta('La cantidad a descontar no puede ser mayor al monto restante por pagar', 'error');
        valor = false;
    }

    if(valor){
        $.ajax({
            type: "POST",
            url: urlweb + "api/cobros/aplicar_descuento",
            data: {
                id_prestamo : id_prestamo,
                input_resta_por_pagar: input_resta_por_pagar,
                descontar_cantidad: descontar_cantidad
            },
            dataType: 'json',
            success:function (r) {
                switch (r.result.code) {
                    case 1:
                        respuesta('¡Descuento Aplicado!', 'success');
                        setTimeout(function () {
                            location.reload();
                        }, 1000);
                        break;
                    case 2:
                        respuesta('Error al guardar', 'error');
                        break;
                    default:
                        respuesta('¡Algo catastrofico ha ocurrido!', 'error');
                        break;
                }
            }
        });
    }
}

function obtenerDiasDelMes() {
    let fechaSeleccionada = $('#fecha_prestamo2').val();
    let fecha = fechaSeleccionada ? new Date(fechaSeleccionada + 'T00:00:00') : new Date();
    return new Date(fecha.getFullYear(), fecha.getMonth() + 1, 0).getDate();
}

// ==========================================
// CUOTAS BLOQUEADAS SEGÚN MODALIDAD
// Semanal tiene un número de cuotas fijo; Diario sigue siendo flexible.
// Mensual es una sola cuota, pero el usuario digita los días del plazo.
// Debe coincidir con PrestamosController::cuotas_segun_modalidad().
// ==========================================
const CUOTAS_POR_MODALIDAD = { semanal: 4 };

/** Cuotas que corresponden a la modalidad, o null si es libre (diario). */
function cuotas_fijas_de(tipoPago) {
    let fijas = CUOTAS_POR_MODALIDAD[String(tipoPago).toLowerCase()];
    return (typeof fijas === 'undefined') ? null : fijas;
}

function ajustar_interfaz_tipo_pago(conservar_cuotas = false) {
    let tipoPago = $('input[name="tipo_pago2"]:checked').val()?.toLowerCase();
    if(!tipoPago) return;

    $('#div_cuota_diaria').show();
    $('#div_diario_domingos').hide();

    let cuotasFijas = cuotas_fijas_de(tipoPago);
    let $campo      = $('#prestamo_num_cuotas');

    if (tipoPago === 'mensual') {
        // MENSUAL: una sola cuota; el usuario digita los días del plazo
        $('#label_cuotas_dias').html('Días del Plazo <span class="text-danger">*</span>');
        $campo.prop('readonly', false).attr('max', 365).removeClass('bg-light cuotas-bloqueadas');
        $('#texto_cuotas_fijas').text('1 cuota al final del plazo');
        $('#aviso_cuotas_fijas').show();

        if (!conservar_cuotas || !(parseInt($campo.val()) > 0)) {
            $campo.val(obtenerDiasDelMes());
        }
    } else if (cuotasFijas === null) {
        // DIARIO: el usuario define los días a pagar
        $('#label_cuotas_dias').html('Días a Pagar <span class="text-danger">*</span>');
        $campo.prop('readonly', false).attr('max', 31).removeClass('bg-light cuotas-bloqueadas');
        $('#aviso_cuotas_fijas').hide();

        if (!conservar_cuotas) {
            let incluirDom = $('#select_domingos').val();
            $campo.val((incluirDom === 'si') ? obtenerDiasDelMes() : 26);
        }
    } else {
        // SEMANAL: número de cuotas fijo, no editable.
        // Se fuerza siempre (incluso con conservar_cuotas) porque lo define la modalidad.
        $('#label_cuotas_dias').html('Número de Cuotas <span class="text-danger">*</span>');
        $campo.val(cuotasFijas).prop('readonly', true).addClass('bg-light cuotas-bloqueadas');
        $('#texto_cuotas_fijas').text(
            cuotasFijas + (cuotasFijas === 1 ? ' cuota' : ' cuotas')
        );
        $('#aviso_cuotas_fijas').show();
    }

    cambiar_proximo_cobro(tipoPago);
    calcular_cuota();
}

function calcular_cuota() {
    let montoStr = $('#monto_prestamo').val();
    let interesStr = $('#interes').val();
    let cuotasStr = $('#prestamo_num_cuotas').val();

    let monto = parseFloat(montoStr) || 0;
    let porcentajeInteres = parseFloat(interesStr) || 0;
    let cuotas = parseInt(cuotasStr) || 1;
    // Mensual: el campo son los días del plazo, la deuda se paga en una sola cuota
    if ($('input[name="tipo_pago2"]:checked').val()?.toLowerCase() === 'mensual') {
        cuotas = 1;
    }

    let cuota_redondeada = 0;
    let cuota_real_sin_redondear = 0;
    let total_prestamo = 0;

    if (monto > 0) {
        let monto_interes = monto * (porcentajeInteres / 100);
        total_prestamo = monto + monto_interes;
    }

    if (monto > 0 && cuotas > 0) {
        cuota_real_sin_redondear = total_prestamo / cuotas;
        cuota_redondeada = Math.ceil(cuota_real_sin_redondear * 10) / 10;
    }

    $('#total_pagar_visual').val(total_prestamo.toFixed(2));
    $('#cuota_diaria_visual').val(cuota_redondeada.toFixed(2));
    $('#cuota_calculada_hidden').val(cuota_redondeada.toFixed(2));
}

function cambiar_proximo_cobro() {
    let fechaBaseStr = $('#fecha_prestamo2').val();
    if (!fechaBaseStr) return;

    let fecha = new Date(fechaBaseStr + 'T00:00:00');
    let tipoPago = $('input[name="tipo_pago2"]:checked').val()?.toLowerCase();
    let incluirDomingos = $('#select_domingos').val();

    if (tipoPago === 'mensual') {
        // Mensual: la única cuota vence a los días digitados (domingo pasa a lunes)
        fecha.setDate(fecha.getDate() + (parseInt($('#prestamo_num_cuotas').val()) || 0));
        if (fecha.getDay() === 0) fecha.setDate(fecha.getDate() + 1);
        let fm = fecha.getFullYear() + '-' + String(fecha.getMonth() + 1).padStart(2, '0') + '-' + String(fecha.getDate()).padStart(2, '0');
        $('#fecha_prox_cobro2').val(fm);
        return;
    }

    fecha.setDate(fecha.getDate() + 1);

    // Todos los tipos: primer pago = fecha de inicio = emisión + 1 día (sin espera adicional)
    // La frecuencia (diario/semanal/mensual) aplica a los pagos siguientes, no al primero

    if (incluirDomingos === 'no' && fecha.getDay() === 0) {
        fecha.setDate(fecha.getDate() + 1);
    }

    let anio = fecha.getFullYear();
    let mes = String(fecha.getMonth() + 1).padStart(2, '0');
    let dia = String(fecha.getDate()).padStart(2, '0');
    let fechaFinal = `${anio}-${mes}-${dia}`;

    $('#fecha_prox_cobro2').val(fechaFinal);
}

function preguntar_anular_prestamo(id_prestamo) {
    Swal.fire({
        title: '¿Anular este Préstamo?',
        html: 'Esta acción es irreversible.<br><br>' +
            '<ul style="text-align: left; font-size: 0.9em;">' +
            '<li>El <b>dinero del capital</b> regresará a la caja actual.</li>' +
            '<li>La <b>línea de crédito</b> será restaurada al cliente.</li>' +
            '</ul>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, anular préstamo',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                type: "POST",
                url: urlweb + "api/cobros/anular",
                data: { id_prestamo: id_prestamo },
                dataType: 'json',
                success: function (res) {
                    if (res.codigo === 1) {
                        respuesta('Crédito anulado y dinero devuelto a caja', 'success');
                        setTimeout(function () {
                            location.href = urlweb + 'Prestamos/inicio';
                        }, 1500);
                    } else {
                        respuesta(res.mensaje, 'error');
                    }
                },
                error: function () {
                    respuesta('Error de comunicación con el servidor', 'error');
                }
            });
        }
    });
}

function actualizar_mensaje_inicio() {
    const fechaEmision = $('#fecha_prestamo2').val();
    if (!fechaEmision) return;

    const partes = fechaEmision.split('-');
    const anio = parseInt(partes[0], 10);
    const mes  = parseInt(partes[1], 10) - 1;
    const dia  = parseInt(partes[2], 10);

    const fecha = new Date(anio, mes, dia);
    fecha.setDate(fecha.getDate() + 1);

    const d = String(fecha.getDate()).padStart(2, '0');
    const m = String(fecha.getMonth() + 1).padStart(2, '0');
    const y = fecha.getFullYear();

    $('#texto_fecha_inicio').text(`${d}-${m}-${y}`);
    $('#prestamo_fecha_inicio').val(`${y}-${m}-${d}`);
}

function cambiar_metodo_pago() {
    let metodo = $('#pago_metodo').find(':selected').data('tipo');

    // Ocultamos secciones dinámicas
    $('#grupo_transferencia').hide();
    $('#grupo_operacion_titular').hide();

    // Limpiamos campos auxiliares
    $('#num_operacion').val('');
    $('#nombre_titular').val('');
    $('#banco_entidad').val('');
    $('#comprobante_pago').val('');
    $('#monto_vuelto').val('0.00');
    $('#dar_vuelto').prop('checked', false);
    $('#grupo_dar_vuelto').hide();

    // Pre-llenamos monto_recibido SOLO si aún no tiene un valor ingresado por el usuario
    var montoRecibidoActual = parseFloat($('#monto_recibido').val()) || 0;
    if (montoRecibidoActual === 0) {
        $('#monto_recibido').val(parseFloat($('#monto_pagar').val() || 0).toFixed(2));
    }

    // Mostramos campos específicos según método
    if (metodo === 'transferencia') {
        $('#grupo_transferencia').show(200);
        $('#grupo_operacion_titular').show(200);
    } else if (metodo === 'yape' || metodo === 'plin') {
        $('#grupo_operacion_titular').show(200);
    }

    calcular_vuelto();
}

function calcular_vuelto() {
    let monto_pagar    = parseFloat($('#monto_pagar').val()) || 0;
    let monto_recibido = parseFloat($('#monto_recibido').val()) || 0;

    let diferencia = monto_pagar > 0 ? monto_recibido - monto_pagar : 0;

    // "Dar vuelto" se muestra para CUALQUIER método cuando hay excedente
    if (diferencia > 0) {
        $('#grupo_dar_vuelto').show(150);
    } else {
        $('#grupo_dar_vuelto').hide(100);
        $('#dar_vuelto').prop('checked', false);
    }

    let dar_vuelto = $('#dar_vuelto').is(':checked');

    // Guardar en DB: solo cuando el usuario elige dar vuelto
    let vuelto_db = (diferencia > 0 && dar_vuelto) ? diferencia : 0;
    $('#monto_vuelto_db').val(vuelto_db.toFixed(2));

    // Campo visual: siempre muestra la diferencia real
    $('#monto_vuelto').val(diferencia.toFixed(2));

    let $campo = $('#monto_vuelto');
    let $label = $('#label_vuelto');
    $campo.removeClass('text-success text-danger text-muted text-primary');

    if (diferencia === 0) {
        $campo.addClass('text-muted');
        $label.text('Diferencia / Vuelto (S/)');
    } else if (diferencia < 0) {
        $campo.addClass('text-danger');
        $label.text('Diferencia pendiente (S/)');
    } else {
        if (dar_vuelto) {
            $campo.addClass('text-success');
            $label.text('Vuelto a entregar (S/)');
        } else {
            $campo.addClass('text-primary');
            $label.text('Diferencia (S/)');
        }
    }

    mostrar_aviso_pago_parcial(monto_recibido, monto_pagar);
    actualizar_resumen();
}

// Si se recibe menos que el total, explica cómo se repartirá el dinero (igual que guardar_pago):
// cuotas completas en orden y un abono a la cuota donde se acaba el dinero.
function mostrar_aviso_pago_parcial(monto_recibido, monto_pagar) {
    let $aviso = $('#aviso_pago_parcial');
    if (!(monto_recibido > 0 && monto_recibido < monto_pagar)) {
        $aviso.hide();
        return;
    }

    let dinero    = Math.round(monto_recibido * 100);
    let descuento = Math.round((parseFloat($('#descontar_cantidad').val()) || 0) * 100);
    let completas = [];
    let abono     = null;

    cuotas_seleccionadas().forEach(function (c) {
        let monto     = Math.round(c.monto * 100);
        let desc_fila = Math.min(descuento, monto);
        descuento    -= desc_fila;
        let neto      = monto - desc_fila;
        if (abono || (dinero <= 0 && desc_fila <= 0)) return;
        let pagado = Math.min(dinero, neto);
        dinero    -= pagado;
        if (pagado >= neto) {
            completas.push(c.numero);
        } else {
            abono = { numero: c.numero, pagado: pagado / 100, falta: (neto - pagado) / 100 };
        }
    });

    let texto = '<i class="fa fa-exclamation-triangle me-1"></i> <strong>Pago parcial:</strong> ';
    if (completas.length > 0) {
        texto += completas.length + (completas.length === 1 ? ' cuota completa' : ' cuotas completas')
              +  ' (' + completas.join(', ') + ')';
    }
    if (abono) {
        texto += (completas.length > 0 ? ' + ' : '') + 'abono de S/ ' + abono.pagado.toFixed(2)
              +  ' a la cuota ' + abono.numero + ', que queda pendiente por S/ ' + abono.falta.toFixed(2);
    }
    texto += '. Las cuotas que no alcance a cubrir seguirán pendientes.';
    $aviso.html(texto).show();
}

function aplicar_descuento() {
    // Mantiene compatibilidad; la lógica principal está en los handlers del switch
    let activoEs = $('#disc_switch_si').hasClass('active');
    if (!activoEs) {
        $('#div_descontar').hide(200);
        $('#descontar_cantidad').val('');
        recalcular_pago(true);
    }
}

// ==========================================
// PAGO DE UNA O VARIAS CUOTAS EN LA MISMA OPERACIÓN
// ==========================================

/** Cuotas marcadas en la lista de cuotas pendientes, en orden cronológico. */
function cuotas_seleccionadas() {
    let seleccion = [];
    $('.cuota-check:checked').each(function () {
        seleccion.push({
            id:     $(this).val(),
            monto:  parseFloat($(this).data('monto')) || 0,
            numero: $(this).data('numero'),
            fecha:  $(this).data('fecha')
        });
    });
    return seleccion;
}

function formatear_fecha_iso(fecha_iso) {
    if (!fecha_iso) return '-';
    let p = String(fecha_iso).split('-');
    return (p.length === 3) ? (p[2] + '/' + p[1] + '/' + p[0]) : fecha_iso;
}

/**
 * Recalcula el total de la operación a partir de las cuotas marcadas y del descuento.
 * sincronizar_recibido = true reescribe "Monto recibido" con el nuevo total.
 */
function recalcular_pago(sincronizar_recibido) {
    let seleccion    = cuotas_seleccionadas();
    let total_cuotas = 0;
    seleccion.forEach(function (c) { total_cuotas += c.monto; });
    total_cuotas = Math.round(total_cuotas * 100) / 100;

    $('#total_cuotas_sel').val(total_cuotas.toFixed(2));

    // Marca visual de las cuotas elegidas
    $('.cuota-check').each(function () {
        $(this).closest('.pagar-quota-chip').toggleClass('is-selected', this.checked);
    });

    // Etiquetas de conteo
    let plural = (seleccion.length === 1) ? ' cuota' : ' cuotas';
    $('#picker_resumen').text(seleccion.length + plural + (seleccion.length === 1 ? ' seleccionada' : ' seleccionadas'));
    $('#label_total_pagar').text('Total a pagar (' + seleccion.length + plural + ')');

    // Próxima cuota = primera pendiente que NO se está cobrando ahora
    let $siguiente = $('.cuota-check').not(':checked').first();
    if ($siguiente.length) {
        $('#next_quota_monto').text('S/ ' + (parseFloat($siguiente.data('monto')) || 0).toFixed(2));
        $('#next_quota_fecha').text(formatear_fecha_iso($siguiente.data('fecha')));
        $('#prestamo_prox_cobro').val($siguiente.data('fecha'));
        $('#next_quota_pending').show();
        $('#next_quota_done').hide();
    } else {
        $('#prestamo_prox_cobro').val('Préstamo Finalizado');
        $('#next_quota_pending').hide();
        $('#next_quota_done').show();
    }

    // Descuento (tope: total de las cuotas seleccionadas)
    let descuento = parseFloat($('#descontar_cantidad').val()) || 0;
    if (!$('#disc_switch_si').hasClass('active')) descuento = 0;
    if (descuento > total_cuotas) {
        descuento = total_cuotas;
        $('#descontar_cantidad').val(descuento.toFixed(2));
    }

    let total_final = Math.max(0, Math.round((total_cuotas - descuento) * 100) / 100);
    $('#monto_pagar').val(total_final.toFixed(2));

    if (sincronizar_recibido !== false) {
        $('#monto_recibido').val(total_final.toFixed(2));
    }

    if (descuento > 0) {
        $('#cuota_monto_display').text('S/ ' + total_final.toFixed(2)).addClass('discounted');
        $('#quota_original_amount').text('S/ ' + total_cuotas.toFixed(2));
        $('#quota_discount_badge').text('- S/ ' + descuento.toFixed(2));
        $('#quota_discount_detail').show();
        $('#etiqueta_descuento').fadeIn(150);
    } else {
        $('#cuota_monto_display').text('S/ ' + total_final.toFixed(2)).removeClass('discounted');
        $('#quota_discount_detail').hide();
        $('#etiqueta_descuento').fadeOut(150);
    }

    calcular_vuelto();
}
// ==========================================
// UN SOLO BLOQUE DE INICIALIZACIÓN
// ==========================================
$(document).ready(function() {
    // Select2
    if ($("#prestamo_garante").length > 0) {
        $("#prestamo_garante").select2({
            width: '100%',
            placeholder: "Seleccionar Garante",
            allowClear: true
        });
    }

    // Buscador
    $('#formBuscar').on('submit', function (e) {
        let dni = $('#dni_post').val()?.trim();
        if (!dni) {
            e.preventDefault();
            respuesta('Ingrese DNI para buscar', 'error');
            return;
        }
        respuesta('Buscando cliente...', 'success');
    });

    // Lógica para la vista de Préstamos
    if ($('#monto_prestamo').length > 0) {
        ajustar_interfaz_tipo_pago();
        calcular_cuota();
    }

    // Lógica para la vista de Cobros (Pago de cuotas)
    if ($('#pago_metodo').length > 0) {
        cambiar_metodo_pago();

        // Selección de cuotas: nunca puede quedar vacía
        $(document).on('change', '.cuota-check', function () {
            if (!this.checked && $('.cuota-check:checked').length === 0) {
                this.checked = true;
                respuesta('Debe mantener al menos una cuota seleccionada.', 'warning');
                return;
            }
            recalcular_pago(true);
        });

        // Toggle switch "Sí"
        $('#disc_switch_si').on('click', function() {
            if ($(this).hasClass('active')) return;
            $(this).addClass('active');
            $('#disc_switch_no').removeClass('active');
            $('#div_descontar').show(200);
        });

        // Toggle switch "No"
        $('#disc_switch_no').on('click', function() {
            if ($(this).hasClass('active')) return;
            $(this).addClass('active');
            $('#disc_switch_si').removeClass('active');
            $('#div_descontar').hide(200);
            $('#descontar_cantidad').val('');
            recalcular_pago(true);
        });

        // Cambio en el campo de descuento
        $('#descontar_cantidad').on('keyup', function() {
            let descuento_ingresado = parseFloat($(this).val()) || 0;
            let total_cuotas        = parseFloat($('#total_cuotas_sel').val()) || 0;

            if (descuento_ingresado > total_cuotas) {
                respuesta('El descuento no puede ser mayor al total seleccionado (S/ ' + total_cuotas.toFixed(2) + ')', 'warning');
                $(this).val(total_cuotas.toFixed(2));
            }

            recalcular_pago(true);
        });

        // Estado inicial de la pantalla según la cuota marcada por defecto
        if ($('.cuota-check').length > 0) {
            recalcular_pago(true);
        }
    }
});

function actualizar_resumen() {
    let seleccion      = cuotas_seleccionadas();
    let cuota_original = parseFloat($('#total_cuotas_sel').val());
    if (isNaN(cuota_original)) cuota_original = parseFloat($('#monto_cuota_actual').val()) || 0;
    let descuento      = parseFloat($('#descontar_cantidad').val()) || 0;
    let total_pagar    = parseFloat($('#monto_pagar').val()) || 0;
    let monto_recibido = parseFloat($('#monto_recibido').val()) || 0;
    let diferencia     = parseFloat($('#monto_vuelto').val()) || 0;
    let metodo         = $('#pago_metodo').find(':selected').data('tipo');
    let dar_vuelto     = $('#dar_vuelto').is(':checked');

    if (metodo) {
        let nombre = metodo.charAt(0).toUpperCase() + metodo.slice(1);
        $('#label_monto_recibido').text('Monto Recibido (' + nombre + ')');
    } else {
        $('#label_monto_recibido').text('Monto Recibido');
    }

    // Detalle de las cuotas incluidas en la operación
    if (seleccion.length > 0) {
        $('#label_resumen_cuotas').text('Cuotas seleccionadas (' + seleccion.length + ')');
        let detalle = '';
        seleccion.forEach(function (c) {
            detalle += '<span><em>Cuota ' + c.numero + ' &middot; ' + formatear_fecha_iso(c.fecha) + '</em>'
                    +  '<em>S/ ' + c.monto.toFixed(2) + '</em></span>';
        });
        $('#resumen_cuotas_detalle').html(seleccion.length > 1 ? detalle : '');
    }

    $('#resumen_cuota').text('S/ ' + cuota_original.toFixed(2));

    if (descuento > 0) {
        $('#li_resumen_descuento').attr('style', 'display: flex;');
        $('#resumen_descuento').text('- S/ ' + descuento.toFixed(2));
    } else {
        $('#li_resumen_descuento').attr('style', 'display: none;');
    }

    $('#resumen_total').text('S/ ' + total_pagar.toFixed(2));
    $('#resumen_recibido').text('S/ ' + monto_recibido.toFixed(2));

    let $li    = $('#li_resumen_vuelto');
    let $label = $('#label_resumen_diferencia');
    let $valor = $('#resumen_vuelto');
    $valor.removeClass('text-success text-danger text-warning text-primary text-muted');

    if (diferencia > 0 && dar_vuelto) {
        $li.attr('style', 'display: flex; background-color: #fff3cd;');
        $label.html('<i class="fa fa-reply me-1"></i> Vuelto a Entregar');
        $valor.addClass('text-success').text('S/ ' + diferencia.toFixed(2));
    } else {
        $li.attr('style', 'display: none;');
    }
}

// ==========================================
// EDITAR GARANTÍA / GARANTE (Prestamos/prestamos)
// Solo se editan la garantía y el garante de un préstamo ya registrado.
// ==========================================
function ajustar_campos_garantia_editar() {
    if ($('#eg_garantia_tipo').val() === 'Vehículo') {
        $('#eg_div_vehiculo').show();
    } else {
        $('#eg_div_vehiculo').hide();
    }
}

function abrir_editar_garantia(boton) {
    var d = JSON.parse(boton.getAttribute('data-prestamo') || '{}');
    $('#eg_id_prestamos').val(d.id);
    $('#eg_forzar_garante').val('0');
    $('#eg_cliente').text(d.cliente || '');
    $('#eg_garantia_tipo').val(d.tipo || '');
    $('#eg_garantia_nombre').val(d.nombre || '');
    $('#eg_garantia_estado').val(d.estado || '');
    $('#eg_garantia_descripcion').val(d.descripcion || '');
    $('#eg_garantia_valor_real').val(d.valor_real || '');
    $('#eg_garantia_valor_asignado').val(d.valor_asig || '');
    $('#eg_garantia_placa').val(d.placa || '');
    $('#eg_garantia_chasis').val(d.chasis || '');
    $('#eg_garantia_anho').val(d.anho || '');
    $('#eg_garantia_color').val(d.color || '');
    $('#eg_prestamo_garante').val(d.garante ? String(d.garante) : '').trigger('change');
    $('#editarGarantia input, #editarGarantia select, #editarGarantia textarea').css('border', '');

    // Préstamos antiguos: solo tienen la garantía como texto libre; se muestra como referencia
    if (!d.tipo && !d.nombre && d.texto) {
        $('#eg_texto_anterior').html('<b>Garantía registrada anteriormente:</b> ').append(document.createTextNode(d.texto)).show();
    } else {
        $('#eg_texto_anterior').hide();
    }
    ajustar_campos_garantia_editar();
    $('#eg_garantia_fotos').val('');
    cargar_fotos_garantia(d.id);
}

// Galería de fotos de la garantía dentro del modal
function cargar_fotos_garantia(id_prestamos) {
    var $cont = $('#eg_fotos').html('<small class="text-muted">Cargando fotos...</small>');
    $.ajax({
        type: 'POST',
        url: urlweb + 'api/prestamos/fotos_garantia',
        data: { id_prestamos: id_prestamos },
        dataType: 'json',
        success: function (r) {
            var fotos = (r.result && r.result.fotos) || [];
            $cont.empty();
            if (!fotos.length) {
                $cont.html('<small class="text-muted">Aún no hay fotos registradas.</small>');
                return;
            }
            fotos.forEach(function (f) {
                var $item = $('<div class="border rounded p-1 text-center" style="width:110px;"></div>');
                var $link = $('<a target="_blank"></a>').attr('href', f.url);
                if (f.imagen) {
                    $link.append($('<img style="width:100px;height:75px;object-fit:cover;">').attr('src', f.url).attr('alt', f.nombre));
                } else {
                    $link.append('<i class="fa fa-file-pdf-o fa-3x text-danger"></i>');
                }
                var $borrar = $('<button type="button" class="btn btn-sm btn-link text-danger p-0 d-block mx-auto">Quitar</button>')
                    .on('click', function () { eliminar_foto_garantia(f.id, id_prestamos); });
                $item.append($link).append($borrar);
                $cont.append($item);
            });
        },
        error: function () {
            $cont.html('<small class="text-danger">No se pudieron cargar las fotos.</small>');
        }
    });
}

function eliminar_foto_garantia(id_adjunto, id_prestamos) {
    if (!confirm('¿Quitar esta foto de la garantía?')) return;
    $.ajax({
        type: 'POST',
        url: urlweb + 'api/prestamos/eliminar_foto_garantia',
        data: { id_adjunto: id_adjunto },
        dataType: 'json',
        success: function (r) {
            if (r.result.code === 1) {
                cargar_fotos_garantia(id_prestamos);
            } else {
                respuesta('No se pudo quitar la foto', 'error');
            }
        }
    });
}

/**
 * Arma un FormData con los datos y los archivos de los inputs indicados,
 * para enviar archivos por AJAX (se usa con processData: false y contentType: false).
 * datos: {campo: valor | [valores]}; archivos: {'campo[]': '#selector_input' | null}
 */
function crear_form_data(datos, archivos) {
    var fd = new FormData();
    $.each(datos, function (k, v) {
        if ($.isArray(v)) {
            v.forEach(function (x) { fd.append(k + '[]', x); });
        } else if (v !== undefined && v !== null) {
            fd.append(k, v);
        }
    });
    $.each(archivos || {}, function (campo, selector) {
        var input = selector ? $(selector)[0] : null;
        if (input && input.files) {
            for (var i = 0; i < input.files.length; i++) fd.append(campo, input.files[i]);
        }
    });
    return fd;
}

function guardar_editar_garantia() {
    var valor = true;
    var es_vehiculo = $('#eg_garantia_tipo').val() === 'Vehículo';
    var real = $('#eg_garantia_valor_real').val();
    var asignado = $('#eg_garantia_valor_asignado').val();
    var anho = es_vehiculo ? $('#eg_garantia_anho').val() : '';

    if (real !== '' && asignado !== '' && parseFloat(asignado) > parseFloat(real)) {
        respuesta('El valor asignado como garantía no puede ser mayor al valor real del bien', 'error');
        $('#eg_garantia_valor_asignado').css('border', 'solid #ff4d4d');
        valor = false;
    }
    var anho_max = new Date().getFullYear() + 1;
    if (valor && anho !== '' && (anho.length !== 4 || anho < 1950 || anho > anho_max)) {
        respuesta('Ingrese un año de vehículo válido (1950 - ' + anho_max + ')', 'error');
        $('#eg_garantia_anho').css('border', 'solid #ff4d4d');
        valor = false;
    }
    if (!valor) return;

    $.ajax({
        type: 'POST',
        url: urlweb + 'api/prestamos/editar_garantia_garante',
        data: crear_form_data({
            id_prestamos: $('#eg_id_prestamos').val(),
            garantia_tipo: $('#eg_garantia_tipo').val(),
            garantia_nombre: $.trim($('#eg_garantia_nombre').val()),
            garantia_estado: $('#eg_garantia_estado').val(),
            garantia_descripcion: $.trim($('#eg_garantia_descripcion').val()),
            garantia_valor_real: real,
            garantia_valor_asignado: asignado,
            garantia_placa: es_vehiculo ? $.trim($('#eg_garantia_placa').val()).toUpperCase() : '',
            garantia_chasis: es_vehiculo ? $.trim($('#eg_garantia_chasis').val()).toUpperCase() : '',
            garantia_anho: anho,
            garantia_color: es_vehiculo ? $.trim($('#eg_garantia_color').val()) : '',
            prestamo_garante: $('#eg_prestamo_garante').val(),
            forzar_garante: $('#eg_forzar_garante').val()
        }, { 'garantia_fotos[]': '#eg_garantia_fotos' }),
        processData: false,
        contentType: false,
        dataType: 'json',
        beforeSend: function () {
            $('#eg_btn_guardar').prop('disabled', true);
        },
        complete: function () {
            $('#eg_btn_guardar').prop('disabled', false);
        },
        success: function (r) {
            switch (r.result.code) {
                case 1:
                    if (r.result.message && r.result.message !== 'OK') {
                        respuesta('Datos guardados. ' + r.result.message, 'warning');
                        setTimeout(function () { location.reload(); }, 3000);
                    } else {
                        respuesta('¡Garantía y garante actualizados!', 'success');
                        setTimeout(function () { location.reload(); }, 1000);
                    }
                    break;
                case 4:
                    Swal.fire({
                        title: 'Garante ya asociado',
                        text: 'Esta persona ya es garante de otro préstamo vigente. Si continúa, este será su segundo y último préstamo como garante: después ya no podrá ser garante de nadie más. ¿Desea continuar?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Sí, continuar',
                        cancelButtonText: 'Cancelar'
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            $('#eg_forzar_garante').val('1');
                            guardar_editar_garantia();
                        }
                    });
                    break;
                case 8:
                    respuesta('Esta persona ya es garante de 2 préstamos vigentes (límite). No puede ser garante de otro.', 'error');
                    break;
                case 5:
                    respuesta('El garante no puede ser el mismo titular del préstamo.', 'error');
                    break;
                case 6:
                    respuesta('Revise los datos de la garantía: hay valores no válidos.', 'error');
                    break;
                case 7:
                    respuesta('Este préstamo no se puede editar (anulado o inexistente).', 'error');
                    break;
                default:
                    respuesta('Error al guardar los cambios', 'error');
            }
        },
        error: function () {
            respuesta('Error de comunicación con el servidor', 'error');
        }
    });
}

$(document).ready(function () {
    // Select2 del garante dentro del modal de edición
    if ($('#eg_prestamo_garante').length > 0 && $.fn.select2) {
        $('#eg_prestamo_garante').select2({
            width: '100%',
            placeholder: 'Sin garante',
            allowClear: true,
            dropdownParent: $('#editarGarantia')
        });
    }
});

// ==========================================
// HABILITAR VENTA DE GARANTÍA (Prestamos/prestamos)
// ==========================================
function habilitar_venta_garantia(id_prestamos, check) {
    var habilitar = check.checked ? 1 : 0;
    $.ajax({
        type: 'POST',
        url: urlweb + 'api/prestamos/habilitar_venta_garantia',
        data: { id_prestamos: id_prestamos, habilitar: habilitar },
        dataType: 'json',
        success: function (r) {
            var mensajes = {
                3: 'Este préstamo no tiene garantía registrada.',
                4: 'El préstamo está cancelado o anulado: su garantía no se puede vender.',
                5: 'La garantía ya fue vendida.'
            };
            if (r.result.code === 1) {
                respuesta(habilitar ? 'Venta de garantía habilitada' : 'Venta de garantía deshabilitada', 'success');
                setTimeout(function () { location.reload(); }, 800);
            } else {
                check.checked = !check.checked;
                respuesta(mensajes[r.result.code] || 'Error al guardar', 'error');
            }
        },
        error: function () {
            check.checked = !check.checked;
            respuesta('Error de comunicación con el servidor', 'error');
        }
    });
}
