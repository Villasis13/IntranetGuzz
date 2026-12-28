<?php
$h = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
$S = function ($v) { return 'S/ ' . number_format((float)$v, 2); };
$en_recuperacion = intval($prestamo->prestamo_estado) === 3;
$nombre_cliente = $cliente->cliente_nombre . ' ' . $cliente->cliente_apellido_paterno . ' ' . $cliente->cliente_apellido_materno;
$etiquetas_evento = array(
    'acuerdo'      => array('Nuevo acuerdo', 'bg-primary'),
    'abono'        => array('Abono', 'bg-success'),
    'cuota'        => array('Cuota del cronograma', 'bg-secondary'),
    'amortizacion' => array('Amortización', 'bg-secondary'),
);
?>
<?php if ($en_recuperacion) { ?>
<!-- Modal: Nuevo acuerdo -->
<div class="modal fade" id="modalAcuerdo" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa fa-handshake-o me-2"></i>NUEVO ACUERDO DE PAGO</h5>
                <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small">
                    Deuda pendiente actual: <b><?= $S($saldo_actual) ?></b>.
                    <?php if ($acuerdo_vigente) { ?>El acuerdo vigente quedará en el historial y será reemplazado por este.<?php } ?>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Monto acordado <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="text" class="form-control" id="acuerdo_monto" value="<?= number_format($saldo_actual, 2, '.', '') ?>"
                                   onkeyup="validar_numeros_decimales_dos(this.id)" oninput="diferencia_acuerdo()">
                        </div>
                        <small id="acuerdo_diferencia" class="d-block mt-1"></small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Abono sugerido</label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="text" class="form-control" id="acuerdo_abono_sugerido" onkeyup="validar_numeros_decimales_dos(this.id)">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Frecuencia <span class="text-danger">*</span></label>
                        <select class="form-control" id="acuerdo_frecuencia" onchange="frecuencia_acuerdo()">
                            <?php foreach ($frecuencias as $f) { ?>
                                <option value="<?= $h($f) ?>" <?= $f === 'Semanal' ? 'selected' : '' ?>><?= $h($f) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Próximo abono <span class="text-danger" id="req_proxima">*</span></label>
                        <input type="date" class="form-control" id="acuerdo_proxima_fecha" min="<?= date('Y-m-d') ?>"
                               value="<?= date('Y-m-d', strtotime('+7 day')) ?>">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Observación del acuerdo</label>
                        <textarea class="form-control" id="acuerdo_observacion" rows="2" maxlength="500"
                                  placeholder="Ej.: Se condona la mora; paga S/ 50 cada sábado..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fa fa-times me-2"></i>Cerrar</button>
                <button type="button" class="btn btn-primary" id="btn-guardar-acuerdo" onclick="guardar_acuerdo()">
                    <i class="fa fa-save me-2"></i>Guardar acuerdo
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Registrar abono -->
<div class="modal fade" id="modalAbono" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa fa-money me-2"></i>REGISTRAR ABONO</h5>
                <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border py-2 small mb-3">
                    Falta pagar: <b class="text-danger"><?= $S($saldo_actual) ?></b>
                    <?php if ($acuerdo_vigente && $acuerdo_vigente->prestamo_acuerdo_abono_sugerido) { ?>
                        · Abono sugerido: <b><?= $S($acuerdo_vigente->prestamo_acuerdo_abono_sugerido) ?></b>
                    <?php } ?>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Monto del abono <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="text" class="form-control" id="abono_monto" onkeyup="validar_numeros_decimales_dos(this.id)"
                                   value="<?= $acuerdo_vigente && $acuerdo_vigente->prestamo_acuerdo_abono_sugerido
                                       ? number_format(min($acuerdo_vigente->prestamo_acuerdo_abono_sugerido, $saldo_actual), 2, '.', '') : '' ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Método de pago <span class="text-danger">*</span></label>
                        <select class="form-control" id="abono_metodo" onchange="metodo_abono()">
                            <?php foreach ($metodos_pago as $m) { ?>
                                <option value="<?= $m->id_metodo_pago ?>" data-efectivo="<?= stripos($m->metodo_pago_nombre, 'efectivo') !== false ? 1 : 0 ?>"
                                    <?= stripos($m->metodo_pago_nombre, 'efectivo') !== false ? 'selected' : '' ?>><?= $h($m->metodo_pago_nombre) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-6 abono-digital" style="display:none;">
                        <label class="form-label">N° de operación</label>
                        <input type="text" class="form-control" id="abono_operacion" maxlength="100">
                    </div>
                    <div class="col-md-6 abono-digital" style="display:none;">
                        <label class="form-label">Banco</label>
                        <select class="form-control" id="abono_banco">
                            <option value="">-</option>
                            <?php foreach ((array)$bancos as $b) { ?>
                                <option value="<?= $b->id_banco ?>"><?= $h($b->banco_abreviado ?: $b->banco_nombre) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-12 abono-digital" style="display:none;">
                        <label class="form-label">Cuenta que recibió el pago <small class="text-muted">(uso interno)</small></label>
                        <input type="text" class="form-control" id="abono_cuenta_receptora" maxlength="120" list="lista_cuentas_receptoras">
                        <datalist id="lista_cuentas_receptoras">
                            <?php foreach ((array)$cuentas_receptoras as $cr) { ?><option value="<?= $h($cr->cuenta) ?>"><?php } ?>
                        </datalist>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Observación</label>
                        <input type="text" class="form-control" id="abono_observacion" maxlength="500">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fa fa-times me-2"></i>Cerrar</button>
                <button type="button" class="btn btn-success" id="btn-guardar-abono" onclick="guardar_abono()">
                    <i class="fa fa-save me-2"></i>Registrar abono
                </button>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<div class="container-fluid">
    <input type="hidden" id="id_prestamo" value="<?= $prestamo->id_prestamos ?>">
    <input type="hidden" id="saldo_actual" value="<?= number_format($saldo_actual, 2, '.', '') ?>">

    <div class="d-sm-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h3 mb-0 text-gray-800">Recuperación · Préstamo #<?= $prestamo->id_prestamos ?></h1>
            <div class="text-muted">
                <?= $h($nombre_cliente) ?> · DNI <?= $h($cliente->cliente_dni) ?>
                <?php
                $celulares_cliente = array_filter([$cliente->cliente_celular ?? '', $cliente->cliente_celular2 ?? '', $cliente->cliente_celular3 ?? '']);
                if (!empty($celulares_cliente)) { ?> · Cel. <?= $h(implode(' / ', $celulares_cliente)) ?><?php } ?>
            </div>
        </div>
        <div class="mt-2 mt-sm-0">
            <a href="<?= _SERVER_ ?>Prestamos/prestamos_antiguos" class="btn btn-light border"><i class="fa fa-arrow-left me-1"></i> Volver</a>
            <?php if ($en_recuperacion) { ?>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalAcuerdo" onclick="diferencia_acuerdo(); frecuencia_acuerdo();">
                    <i class="fa fa-handshake-o me-1"></i> <?= $acuerdo_vigente ? 'Nuevo acuerdo' : 'Registrar acuerdo' ?>
                </button>
                <?php if ($caja_abierta) { ?>
                    <button type="button" class="btn btn-success" data-toggle="modal" data-target="#modalAbono" onclick="metodo_abono()">
                        <i class="fa fa-money me-1"></i> Registrar abono
                    </button>
                <?php } else { ?>
                    <button type="button" class="btn btn-success" disabled title="Abra la caja para registrar abonos">
                        <i class="fa fa-lock me-1"></i> Caja cerrada
                    </button>
                <?php } ?>
            <?php } ?>
        </div>
    </div>

    <?php if (!$en_recuperacion) { ?>
        <div class="alert alert-success"><i class="fa fa-check-circle me-1"></i> Deuda saldada: este préstamo en recuperación ya fue cancelado por completo.</div>
    <?php } elseif (!$acuerdo_vigente) { ?>
        <div class="alert alert-warning">
            <i class="fa fa-exclamation-triangle me-1"></i>
            Aún no hay un acuerdo con el cliente. Registre uno para definir el monto a pagar y cada cuánto abonará
            (también puede registrar abonos sin acuerdo).
        </div>
    <?php } ?>

    <!-- Resumen de la deuda -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card shadow h-100"><div class="card-body">
                <div class="text-xs fw-bold text-secondary text-uppercase mb-1">Deuda original</div>
                <div class="h5 mb-0 fw-bold"><?= $S($deuda_original) ?></div>
                <small class="text-muted">Capital <?= $S($prestamo->prestamo_monto) ?> + interés <?= $S($prestamo->prestamo_monto_interes) ?></small>
            </div></div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow h-100"><div class="card-body">
                <div class="text-xs fw-bold text-primary text-uppercase mb-1">Ajuste por acuerdos</div>
                <div class="h5 mb-0 fw-bold <?= $ajuste_acuerdos < 0 ? 'text-success' : ($ajuste_acuerdos > 0 ? 'text-danger' : '') ?>">
                    <?= $ajuste_acuerdos > 0 ? '+ ' : ($ajuste_acuerdos < 0 ? '- ' : '') ?><?= $S(abs($ajuste_acuerdos)) ?>
                </div>
                <small class="text-muted"><?= $ajuste_acuerdos < 0 ? 'Descuento otorgado' : ($ajuste_acuerdos > 0 ? 'Recargo acordado' : 'Sin cambios al monto') ?></small>
            </div></div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow h-100"><div class="card-body">
                <div class="text-xs fw-bold text-success text-uppercase mb-1">Total pagado</div>
                <div class="h5 mb-0 fw-bold"><?= $S($total_pagado) ?></div>
                <small class="text-muted">De eso, en abonos de recuperación: <?= $S($total_abonos) ?></small>
            </div></div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow h-100 border-left-danger"><div class="card-body">
                <div class="text-xs fw-bold text-danger text-uppercase mb-1">Falta pagar</div>
                <div class="h4 mb-0 fw-bold text-danger"><?= $S($saldo_actual) ?></div>
                <?php if ($inicio_recuperacion) { ?>
                    <small class="text-muted">En recuperación desde <?= date('d/m/Y', strtotime($inicio_recuperacion)) ?></small>
                <?php } ?>
            </div></div>
        </div>
    </div>

    <?php if ($acuerdo_vigente) { ?>
        <div class="card shadow mb-4 border-left-primary">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-md-3"><small class="text-muted d-block">Acuerdo vigente desde</small>
                        <b><?= date('d/m/Y', strtotime($acuerdo_vigente->prestamo_acuerdo_fecha)) ?></b></div>
                    <div class="col-md-3"><small class="text-muted d-block">Monto acordado</small>
                        <b><?= $S($acuerdo_vigente->prestamo_acuerdo_monto) ?></b></div>
                    <div class="col-md-3"><small class="text-muted d-block">Abono / frecuencia</small>
                        <b><?= $acuerdo_vigente->prestamo_acuerdo_abono_sugerido ? $S($acuerdo_vigente->prestamo_acuerdo_abono_sugerido) : 'Libre' ?></b>
                        · <?= $h($acuerdo_vigente->prestamo_acuerdo_frecuencia) ?></div>
                    <div class="col-md-3"><small class="text-muted d-block">Próximo abono</small>
                        <?php
                        $prox = $acuerdo_vigente->prestamo_acuerdo_proxima_fecha;
                        $atrasado = $prox && $en_recuperacion && $prox < date('Y-m-d');
                        ?>
                        <b class="<?= $atrasado ? 'text-danger' : '' ?>"><?= $prox ? date('d/m/Y', strtotime($prox)) : '—' ?></b>
                        <?php if ($atrasado) { ?><span class="badge bg-danger text-white ms-1">Atrasado</span><?php } ?>
                    </div>
                    <?php if ($acuerdo_vigente->prestamo_acuerdo_observacion) { ?>
                        <div class="col-md-12 mt-2 small text-muted"><i class="fa fa-comment-o me-1"></i><?= $h($acuerdo_vigente->prestamo_acuerdo_observacion) ?></div>
                    <?php } ?>
                </div>
            </div>
        </div>
    <?php } ?>

    <!-- Historial -->
    <div class="card shadow mb-4">
        <div class="card-header bg-gradient-primary py-3">
            <h5 class="m-0 font-weight-bold text-black">HISTORIAL DE LA DEUDA</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                    <tr class="text-center">
                        <th>Fecha</th>
                        <th>Movimiento</th>
                        <th>Detalle</th>
                        <th>Monto</th>
                        <th>Saldo después</th>
                        <th>Usuario</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr class="text-center table-light">
                        <td class="text-nowrap"><?= date('d/m/Y', strtotime($prestamo->prestamo_fecha_emision)) ?></td>
                        <td><span class="badge bg-dark text-white">Préstamo otorgado</span></td>
                        <td class="text-left small"><?= $h($prestamo->prestamo_tipo_pago) ?>, <?= (int)$prestamo->prestamo_num_cuotas ?> cuota(s), interés <?= $h($prestamo->prestamo_interes) ?>%</td>
                        <td class="text-right text-nowrap"><?= $S($deuda_original) ?></td>
                        <td class="text-right text-nowrap"><?= $S($deuda_original) ?></td>
                        <td></td><td></td>
                    </tr>
                    <?php foreach ($eventos as $ev) {
                        $d = $ev['dato'];
                        list($etiqueta, $clase) = $etiquetas_evento[$ev['tipo']];
                        ?>
                        <tr class="text-center">
                            <td class="text-nowrap">
                                <?= date('d/m/Y', strtotime($ev['fecha'])) ?>
                                <div><small class="text-muted"><?= date('H:i', strtotime($ev['fecha'])) ?></small></div>
                            </td>
                            <td><span class="badge <?= $clase ?> text-white"><?= $etiqueta ?></span></td>
                            <?php if ($ev['tipo'] === 'acuerdo') {
                                $dif = floatval($d->prestamo_acuerdo_monto) - floatval($d->prestamo_acuerdo_deuda_anterior); ?>
                                <td class="text-left small">
                                    Debía <?= $S($d->prestamo_acuerdo_deuda_anterior) ?> → acordado <b><?= $S($d->prestamo_acuerdo_monto) ?></b>
                                    <?php if (abs($dif) >= 0.01) { ?>
                                        <span class="<?= $dif < 0 ? 'text-success' : 'text-danger' ?>">(<?= $dif < 0 ? 'descuento' : 'recargo' ?> <?= $S(abs($dif)) ?>)</span>
                                    <?php } ?>
                                    <div class="text-muted">
                                        <?= $d->prestamo_acuerdo_abono_sugerido ? 'Abonos de ' . $S($d->prestamo_acuerdo_abono_sugerido) . ' · ' : '' ?><?= $h($d->prestamo_acuerdo_frecuencia) ?>
                                        <?= intval($d->prestamo_acuerdo_estado) === 1 ? '<span class="badge bg-primary text-white">Vigente</span>' : '<span class="badge bg-light text-dark border">Reemplazado</span>' ?>
                                    </div>
                                    <?php if ($d->prestamo_acuerdo_observacion) { ?><div class="text-muted"><?= $h($d->prestamo_acuerdo_observacion) ?></div><?php } ?>
                                </td>
                                <td class="text-right text-nowrap">—</td>
                            <?php } else { ?>
                                <td class="text-left small">
                                    <?= $h($d->metodo_pago_nombre ?: '-') ?>
                                    <?php if ($d->pago_operacion) { ?> · Op. <?= $h($d->pago_operacion) ?><?php } ?>
                                    <?php if ($d->pago_observacion) { ?><div class="text-muted"><?= $h($d->pago_observacion) ?></div><?php } ?>
                                </td>
                                <td class="text-right text-nowrap text-success fw-bold">- <?= $S($d->pago_monto) ?></td>
                            <?php } ?>
                            <td class="text-right text-nowrap fw-bold"><?= $S($ev['saldo']) ?></td>
                            <td><?= $h($d->usuario_nickname) ?></td>
                            <td>
                                <?php if ($ev['tipo'] !== 'acuerdo') { ?>
                                    <a target="_blank" href="<?= _SERVER_ ?>Cobros/generar_documento/<?= $d->id_pago ?>" class="btn btn-outline-danger btn-sm" title="Comprobante">
                                        <i class="fa fa-file-pdf-o"></i>
                                    </a>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <?php require _VIEW_PATH_ . 'cobros/movimientos_prestamo.php'; ?>
</div>

<style>
    .table thead th { background-color: #3487C9; color: white !important; font-weight: 500; }
</style>
<script src="<?php echo _SERVER_ . _JS_;?>domain.js"></script>
<script src="<?php echo _SERVER_ . _JS_;?>recuperacion.js"></script>
