<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-hand-holding-usd me-2"></i>Amortización de Préstamo
        </h1>
        <a href="<?= _SERVER_ ?>cobros/pagar/<?= $id_prestamo ?>" class="btn btn-secondary">
            <i class="fa fa-arrow-left me-2"></i>Volver al Pago
        </a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">

            <!-- Info del cliente y préstamo -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="info-group mb-2">
                        <label class="fw-bold">Cliente:</label>
                        <?= htmlspecialchars($cliente_data->cliente_nombre . ' ' . $cliente_data->cliente_apellido_paterno . ' ' . $cliente_data->cliente_apellido_materno) ?>
                    </div>
                    <div class="info-group mb-2">
                        <label class="fw-bold">DNI:</label>
                        <?= htmlspecialchars($cliente_data->cliente_dni) ?>
                    </div>
                    <div class="info-group mb-2">
                        <label class="fw-bold">Tipo de Pago:</label>
                        <span class="badge bg-info text-dark"><?= strtoupper($prestamos_data->prestamo_tipo_pago) ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-group mb-2">
                        <label class="fw-bold">Préstamo N°:</label>
                        <?= str_pad($id_prestamo, 6, '0', STR_PAD_LEFT) ?>
                    </div>
                    <div class="info-group mb-2">
                        <label class="fw-bold">Interés:</label>
                        <?= $prestamos_data->prestamo_interes ?> %
                    </div>
                    <div class="info-group mb-2">
                        <label class="fw-bold">Vencimiento próxima cuota:</label>
                        <span class="text-danger fw-bold">
                            <?= date('d/m/Y', strtotime($cuota_a_pagar->pago_diario_fecha)) ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Resumen de deuda / preview dinámico -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="card shadow-sm h-100" style="border-left: 4px solid #4e73df;">
                        <div class="card-body py-3">
                            <div class="text-xs fw-bold text-primary text-uppercase mb-1">Deuda Actual</div>
                            <div class="h5 fw-bold mb-0">S/ <?= number_format($saldo_total_pendiente, 2) ?></div>
                            <div class="text-xs text-muted mt-1">Capital S/ <?= number_format($capital_pendiente, 2) ?> + interés S/ <?= number_format($interes_pendiente, 2) ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card shadow-sm h-100" style="border-left: 4px solid #f6a821;">
                        <div class="card-body py-3">
                            <div class="text-xs fw-bold text-uppercase mb-1" style="color:#f6a821;">Monto a Amortizar</div>
                            <div class="h5 fw-bold mb-0" id="card_monto_amortizar">S/ 0.00</div>
                            <div class="text-xs text-muted mt-1" id="card_reparto_amortizar">Primero cubre el interés, luego el capital</div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card shadow-sm h-100" style="border-left: 4px solid #1cc88a;">
                        <div class="card-body py-3">
                            <div class="text-xs fw-bold text-success text-uppercase mb-1">Capital Pendiente Después</div>
                            <div class="h5 fw-bold mb-0" id="card_capital_despues">S/ <?= number_format($capital_pendiente, 2) ?></div>
                            <div class="text-xs text-muted mt-1">Nuevo capital sobre el que se cobra el interés</div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card shadow-sm h-100" style="border-left: 4px solid #e74a3b;">
                        <div class="card-body py-3">
                            <div class="text-xs fw-bold text-danger text-uppercase mb-1">Saldo Total Después</div>
                            <div class="h5 fw-bold mb-0" id="saldo_resultante_preview">S/ <?= number_format($saldo_total_pendiente, 2) ?></div>
                            <div class="text-xs text-muted mt-1" id="saldo_resultante_nota">Lo que queda por pagar al vencimiento</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulario -->
            <input type="hidden" id="id_prestamo"     name="id_prestamo"     value="<?= $id_prestamo ?>">
            <input type="hidden" id="capital_max"     value="<?= $capital_pendiente ?>">
            <input type="hidden" id="saldo_total_max" value="<?= $saldo_total_pendiente ?>">

            <div class="row g-3 mb-4">

                <!-- Monto a amortizar -->
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="text" inputmode="decimal"
                               id="monto_pagar" name="monto_pagar"
                               class="form-control fw-bold"
                               onkeyup="validar_numeros_decimales_dos(this.id); validar_amortizacion(); calcular_vuelto();"
                               oninput="validar_amortizacion(); calcular_vuelto();"
                               placeholder=" ">
                        <label>Monto a Amortizar (S/) <span class="text-danger">*</span></label>
                    </div>
                    <div id="error_amortizacion" class="text-danger small mt-1" style="display:none;"></div>
                    <div id="ok_amortizacion"    class="text-success small mt-1" style="display:none;">
                        <i class="fa fa-check-circle me-1"></i> Monto válido
                    </div>
                </div>

                <!-- Método de pago -->
                <div class="col-md-6">
                    <div class="form-floating">
                        <select id="pago_metodo" name="pago_metodo" class="form-select"
                                onchange="cambiar_metodo_pago()" required>
                            <option value="">Seleccione</option>
                            <?php foreach ($metodos_pago as $metodo): ?>
                                <option value="<?= $metodo->id_metodo_pago ?>"
                                        data-tipo="<?= strtolower($metodo->metodo_pago_nombre) ?>">
                                    <?= $metodo->metodo_pago_nombre ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label>Método de Pago <span class="text-danger">*</span></label>
                    </div>
                </div>

                <!-- Cuenta receptora: dato INTERNO de conciliación -->
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="text" id="cuenta_receptora" name="cuenta_receptora"
                               class="form-control" placeholder=" " maxlength="120"
                               list="lista_cuentas_receptoras">
                        <label>Cuenta / titular receptor (uso interno)</label>
                        <datalist id="lista_cuentas_receptoras">
                            <?php foreach (($cuentas_receptoras ?? []) as $cuenta_r): ?>
                                <option value="<?= htmlspecialchars($cuenta_r->cuenta) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <small class="text-muted" style="font-size:0.75rem;">
                        Ej. Plin Guzmán, Yape Ana, Transferencia BCP. No se imprime en el voucher del cliente.
                    </small>
                </div>

                <!-- Monto recibido y diferencia -->
                <div class="col-md-12" id="grupo_efectivo">
                    <div class="row g-3 border p-3 rounded bg-light mx-0">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" inputmode="decimal" id="monto_recibido" name="monto_recibido"
                                       class="form-control" onkeyup="validar_numeros_decimales_dos(this.id); calcular_vuelto()" placeholder=" ">
                                <label>Monto Recibido (S/)</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" id="monto_vuelto"
                                       class="form-control font-weight-bold" readonly value="0.00" placeholder=" ">
                                <label id="label_vuelto">Diferencia / Vuelto (S/)</label>
                            </div>
                            <input type="hidden" id="monto_vuelto_db" name="monto_vuelto" value="0">
                        </div>
                        <div class="col-md-12" id="grupo_no_vuelto" style="display:none;">
                            <div class="form-check form-switch pt-1">
                                <input class="form-check-input" type="checkbox" id="no_vuelto"
                                       name="no_vuelto" onchange="calcular_vuelto()">
                                <label class="form-check-label text-warning fw-semibold" for="no_vuelto">
                                    <i class="fa fa-ban me-1"></i> No vuelto
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transferencia -->
                <div class="col-md-12" id="grupo_operacion_titular" style="display:none;">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" id="num_operacion" name="num_operacion"
                                       class="form-control" placeholder=" ">
                                <label>Número de Operación</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" id="nombre_titular" name="nombre_titular"
                                       class="form-control" placeholder=" ">
                                <label>Nombre del Titular</label>
                            </div>
                        </div>
                    <div class="col-12">
                        <label class="pagar-form-label"><i class="fa fa-paperclip me-1"></i> Captura / comprobante del pago</label>
                        <input type="file" id="comprobante_pago" class="form-control" multiple
                               accept="image/jpeg,image/png,image/webp,application/pdf">
                        <small class="text-muted">Adjunte la captura de Yape / Plin o la constancia de la transferencia.</small>
                    </div>
                    </div>
                </div>

                <div class="col-md-12" id="grupo_transferencia" style="display:none;">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-floating">
                                <select id="banco_entidad" name="banco_entidad" class="form-select">
                                    <option value="">Seleccione Banco...</option>
                                    <?php foreach ($bancos as $banco): ?>
                                        <option value="<?= $banco->id_banco ?>">
                                            <?= htmlspecialchars($banco->banco_nombre) ?> (<?= htmlspecialchars($banco->banco_abreviado) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <label>Banco o Entidad</label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-floating">
                                <input type="date" id="fecha_transferencia" name="fecha_transferencia"
                                       class="form-control" value="<?= date('Y-m-d') ?>">
                                <label>Fecha de Transferencia</label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Observación -->
                <div class="col-md-12">
                    <div class="form-floating">
                        <textarea id="pago_observacion" name="pago_observacion"
                                  class="form-control" placeholder=" " style="height:80px;"></textarea>
                        <label>Observación (opcional)</label>
                    </div>
                </div>

            </div>

            <!-- Resumen -->
            <div class="row mb-4">
                <div class="col-md-8 offset-md-2">
                    <div class="card shadow-sm border-bottom-success">
                        <div class="card-header bg-white py-3">
                            <h6 class="m-0 font-weight-bold text-success">
                                <i class="fa fa-receipt me-2"></i>Resumen de la Operación
                            </h6>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Deuda actual (capital + interés)</span>
                                    <span class="fw-bold text-dark">S/ <?= number_format($saldo_total_pendiente, 2) ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center bg-light">
                                    <strong class="text-dark">Monto a Amortizar</strong>
                                    <strong class="text-primary h5 mb-0" id="resumen_total">S/ 0.00</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-muted" id="label_monto_recibido">Monto Recibido</span>
                                    <span class="fw-bold text-success" id="resumen_recibido">S/ 0.00</span>
                                </li>
                                <li class="list-group-item justify-content-between align-items-center"
                                    id="li_resumen_vuelto" style="display:none;">
                                    <span id="label_resumen_diferencia" class="text-muted">
                                        <i class="fa fa-reply me-1"></i> Vuelto a Entregar
                                    </span>
                                    <span class="fw-bold h6 mb-0" id="resumen_vuelto">S/ 0.00</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Botones -->
            <div class="text-center mt-4 d-flex justify-content-center gap-3 flex-wrap">
                <button id="btn-guardar-amortizacion"
                        onclick="confirmar_amortizacion()"
                        type="button"
                        class="btn btn-lg btn-success px-5"
                        disabled>
                    <i class="fa fa-check-circle me-2"></i>Confirmar Amortización
                </button>
                <a href="<?= _SERVER_ ?>cobros/pagar/<?= $id_prestamo ?>"
                   class="btn btn-lg btn-outline-secondary px-5">
                    <i class="fa fa-times me-2"></i>Cancelar
                </a>
            </div>

        </div>
    </div>
</div>

<script src="<?= _SERVER_ . _JS_ ?>domain.js?v=<?= filemtime(_JS_ . 'domain.js') ?>"></script>
<script src="<?= _SERVER_ . _JS_ ?>prestamos.js?v=<?= filemtime(_JS_ . 'prestamos.js') ?>"></script>
<script>
const CAPITAL_MAX = <?= $capital_pendiente ?>;
const INTERES_PEND = <?= $interes_pendiente ?>;
const SALDO_MAX   = <?= $saldo_total_pendiente ?>;
const TASA        = <?= $tasa ?>;

function validar_amortizacion() {
    const monto = parseFloat($('#monto_pagar').val()) || 0;
    const $err  = $('#error_amortizacion');
    const $ok   = $('#ok_amortizacion');
    const $btn  = $('#btn-guardar-amortizacion');

    let error = '';

    if (monto <= 0) {
        error = 'El monto debe ser mayor a S/ 0.00.';
    } else if (monto > SALDO_MAX) {
        error = 'Excede el saldo total pendiente (máx. S/ ' + SALDO_MAX.toFixed(2) + ').';
    }

    if (error) {
        $err.text(error).show();
        $ok.hide();
        $btn.prop('disabled', true);
    } else {
        $err.hide();
        $ok.show();
        $btn.prop('disabled', false);
    }

    // Actualizar cards dinámicos: el monto cubre primero el interés pendiente y luego el capital
    // (ej. debe 116 = 100 + 16 y amortiza 50 → nuevo capital 66, sin interés pendiente)
    const monto_ok      = Math.max(0, Math.min(monto, SALDO_MAX));
    const a_interes     = Math.min(monto_ok, INTERES_PEND);
    const a_capital     = Math.max(0, monto_ok - a_interes);
    const nuevo_capital = Math.max(0, CAPITAL_MAX - a_capital);
    const nuevo_interes = Math.max(0, INTERES_PEND - a_interes);
    const nuevo_saldo   = nuevo_capital + nuevo_interes;
    const interes_sig   = nuevo_capital * TASA / 100;
    $('#card_monto_amortizar').text('S/ ' + (monto > 0 ? monto.toFixed(2) : '0.00'));
    $('#card_reparto_amortizar').text(monto_ok > 0
        ? 'S/ ' + a_interes.toFixed(2) + ' a interés y S/ ' + a_capital.toFixed(2) + ' a capital'
        : 'Primero cubre el interés, luego el capital');
    $('#card_capital_despues').text('S/ ' + nuevo_capital.toFixed(2));
    $('#saldo_resultante_preview').text('S/ ' + nuevo_saldo.toFixed(2));
    $('#saldo_resultante_nota').text(nuevo_capital > 0 && TASA > 0
        ? 'Si no paga al vencimiento: +' + TASA + '% sobre S/ ' + nuevo_capital.toFixed(2) + ' = S/ ' + (nuevo_saldo + interes_sig).toFixed(2)
        : 'Lo que queda por pagar al vencimiento');
}

function confirmar_amortizacion() {
    const monto = parseFloat($('#monto_pagar').val()) || 0;

    // Re-validar antes de enviar
    if (monto <= 0 || monto > SALDO_MAX) {
        validar_amortizacion();
        return;
    }

    const metodo = $('#pago_metodo').val();
    if (!metodo) {
        respuesta('Debe seleccionar un método de pago.', 'warning');
        return;
    }

    const boton = 'btn-guardar-amortizacion';
    cambiar_estado_boton(boton, 'Guardando...', true);

    $.ajax({
        type: 'POST',
        url: urlweb + 'api/cobros/guardar_amortizacion',
        data: crear_form_data({
            id_prestamo:        $('#id_prestamo').val(),
            monto_amortizar:    monto,
            pago_metodo:        metodo,
            monto_recibido:     $('#monto_recibido').val(),
            monto_vuelto:       $('#monto_vuelto_db').val(),
            num_operacion:      $('#num_operacion').val(),
            nombre_titular:     $('#nombre_titular').val(),
            cuenta_receptora:   $('#cuenta_receptora').val(),
            banco_entidad:      $('#banco_entidad').val(),
            fecha_transferencia:$('#fecha_transferencia').val(),
            pago_observacion:   $('#pago_observacion').val(),
        }, { 'comprobante_pago[]': '#comprobante_pago' }),
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(r) {
            switch (r.result.code) {
                case 1:
                    respuesta('¡Amortización registrada!', 'success');
                    setTimeout(() => {
                        if (r.result.id_pago) {
                            window.open(urlweb + 'Cobros/generar_documento/' + r.result.id_pago, '_blank');
                        }
                        window.location.href = urlweb + 'cobros/pagar/' + $('#id_prestamo').val();
                    }, 1000);
                    break;
                case 3:
                case 4:
                case 5:
                case 8:
                    respuesta(r.result.message, 'error');
                    cambiar_estado_boton(boton, 'Confirmar Amortización', false);
                    break;
                default:
                    respuesta('Error al registrar la amortización.', 'error');
                    cambiar_estado_boton(boton, 'Confirmar Amortización', false);
            }
        },
        error: function() {
            respuesta('Error de conexión.', 'error');
            cambiar_estado_boton(boton, 'Confirmar Amortización', false);
        }
    });
}

// Inicializar el resumen al cargar la página
$(document).ready(function() {
    actualizar_resumen();
});
</script>
