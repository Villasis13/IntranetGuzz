<?php $h = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }; ?>
<!-- Modal: Registrar gasto -->
<div class="modal fade" id="modalGasto" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa fa-calculator me-2"></i>REGISTRAR GASTO DE EMPRESA</h5>
                <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Categoría <span class="text-danger">*</span></label>
                        <select class="form-control" id="id_gasto_empresa_categoria">
                            <option value="">Seleccionar</option>
                            <?php foreach ($categorias as $c) { ?>
                                <option value="<?= $c->id_gasto_empresa_categoria ?>"><?= $h($c->gasto_empresa_categoria_nombre) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Fecha del Gasto <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="gasto_empresa_fecha" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold">Descripción <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="gasto_empresa_descripcion" maxlength="255"
                               placeholder="Ej.: Recibo de luz de setiembre, compra de papel bond...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Monto <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="text" class="form-control" id="gasto_empresa_monto" onkeyup="validar_numeros_decimales_dos(this.id)">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">N° Comprobante</label>
                        <input type="text" class="form-control" id="gasto_empresa_comprobante" maxlength="60" placeholder="Boleta, factura, recibo...">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold">¿De dónde salió el dinero? <span class="text-danger">*</span></label>
                        <select class="form-control" id="gasto_empresa_origen" onchange="aviso_origen_gasto()">
                            <option value="">Seleccionar</option>
                            <?php foreach ($origenes as $o) { ?>
                                <option value="<?= $h($o) ?>" <?= ($o === 'Caja' && !$caja_abierta) ? 'disabled' : '' ?>>
                                    <?= $h($o) ?><?= ($o === 'Caja' && !$caja_abierta) ? ' (caja cerrada)' : '' ?>
                                </option>
                            <?php } ?>
                        </select>
                        <div id="aviso_origen_caja" class="alert alert-warning py-2 px-3 mt-2 mb-0 small" style="display:none;">
                            <i class="fa fa-exclamation-triangle me-1"></i>
                            Se descontará de la caja abierta (saldo actual: <b>S/ <?= number_format($saldo_caja, 2) ?></b>)
                            y aparecerá como egreso en el arqueo.
                        </div>
                        <div id="aviso_origen_otro" class="text-muted small mt-1" style="display:none;">
                            Solo queda registrado; no afecta el saldo de la caja.
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fa fa-times me-2"></i>Cerrar</button>
                <button type="button" class="btn btn-success" id="btn-guardar-gasto" onclick="guardar_gasto()">
                    <i class="fa fa-save me-2"></i>Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Gastos de Empresa</h1>
        <button type="button" class="btn btn-success shadow-sm" data-toggle="modal" data-target="#modalGasto" onclick="limpiar_gasto()">
            <i class="fa fa-plus-circle me-2"></i>Registrar Gasto
        </button>
    </div>
    <p class="text-muted" style="margin-top:-12px;">
        Gastos generales del negocio (luz, agua, internet, compras menores, etc.). Se registran aparte de los préstamos.
    </p>

    <!-- Filtros -->
    <div class="card shadow mb-4">
        <div class="card-body py-3">
            <form method="post" action="<?= _SERVER_ ?>Gastos/inicio" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Desde</label>
                    <input type="date" class="form-control" name="desde" value="<?= $h($desde) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Hasta</label>
                    <input type="date" class="form-control" name="hasta" value="<?= $h($hasta) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Categoría</label>
                    <select class="form-control" name="categoria">
                        <option value="0">Todas</option>
                        <?php foreach ($categorias as $c) { ?>
                            <option value="<?= $c->id_gasto_empresa_categoria ?>" <?= $id_categoria_filtro == $c->id_gasto_empresa_categoria ? 'selected' : '' ?>>
                                <?= $h($c->gasto_empresa_categoria_nombre) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100"><i class="fa fa-filter me-1"></i> Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Resumen del periodo -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card shadow h-100 border-left-danger">
                <div class="card-body">
                    <div class="text-xs fw-bold text-danger text-uppercase mb-1">Total del periodo</div>
                    <div class="h4 mb-0 fw-bold">S/ <?= number_format($total_periodo, 2) ?></div>
                    <small class="text-muted"><?= $cantidad_gastos ?> gasto<?= $cantidad_gastos == 1 ? '' : 's' ?> · <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card shadow h-100">
                <div class="card-body">
                    <div class="text-xs fw-bold text-warning text-uppercase mb-1">Pagado con dinero de Caja</div>
                    <div class="h4 mb-0 fw-bold">S/ <?= number_format($total_caja, 2) ?></div>
                    <small class="text-muted">Otros orígenes: S/ <?= number_format($total_periodo - $total_caja, 2) ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card shadow h-100">
                <div class="card-body">
                    <div class="text-xs fw-bold text-primary text-uppercase mb-2">Por categoría</div>
                    <?php if (empty($totales_categoria)) { ?>
                        <small class="text-muted">Sin gastos en el periodo.</small>
                    <?php } else {
                        foreach ($totales_categoria as $nombre => $monto) { ?>
                            <div class="d-flex justify-content-between small">
                                <span><?= $h($nombre) ?></span>
                                <span class="fw-bold">S/ <?= number_format($monto, 2) ?></span>
                            </div>
                        <?php }
                    } ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Listado -->
    <div class="card shadow mb-4">
        <div class="card-header bg-gradient-primary py-3">
            <h5 class="m-0 font-weight-bold text-black">GASTOS REGISTRADOS</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered" id="dataTable">
                    <thead>
                    <tr class="text-center">
                        <th>#</th>
                        <th>Fecha</th>
                        <th>Categoría</th>
                        <th>Descripción</th>
                        <th>Origen</th>
                        <th>Monto</th>
                        <th>Registrado por</th>
                        <th>Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $n = 1;
                    foreach ($gastos as $g) {
                        $anulado = intval($g->gasto_empresa_estado) !== 1;
                        ?>
                        <tr class="text-center<?= $anulado ? ' gasto-anulado' : '' ?>">
                            <td class="align-middle"><?= $n++ ?></td>
                            <td class="align-middle text-nowrap"><?= date('d/m/Y', strtotime($g->gasto_empresa_fecha)) ?></td>
                            <td class="align-middle"><?= $h($g->gasto_empresa_categoria_nombre) ?></td>
                            <td class="align-middle text-left">
                                <?= $h($g->gasto_empresa_descripcion) ?>
                                <?php if ($g->gasto_empresa_comprobante) { ?>
                                    <div><small class="text-muted">Comprobante: <?= $h($g->gasto_empresa_comprobante) ?></small></div>
                                <?php } ?>
                                <?php if ($anulado) { ?>
                                    <div><span class="badge bg-secondary">ANULADO</span>
                                        <small class="text-muted"><?= $h($g->gasto_empresa_anulacion_motivo) ?></small></div>
                                <?php } ?>
                            </td>
                            <td class="align-middle">
                                <span class="badge <?= $g->gasto_empresa_origen === 'Caja' ? 'bg-warning text-dark' : 'bg-info text-white' ?>">
                                    <?= $h($g->gasto_empresa_origen) ?>
                                </span>
                            </td>
                            <td class="align-middle text-right fw-bold text-nowrap">
                                <?= $anulado ? '<del>' : '' ?>S/ <?= number_format($g->gasto_empresa_monto, 2) ?><?= $anulado ? '</del>' : '' ?>
                            </td>
                            <td class="align-middle">
                                <?= $h($g->usuario_registro ?: '-') ?>
                                <div><small class="text-muted"><?= date('d/m/Y H:i', strtotime($g->gasto_empresa_fecha_registro)) ?></small></div>
                            </td>
                            <td class="align-middle">
                                <?php if (!$anulado) { ?>
                                    <button type="button" class="btn btn-outline-danger btn-sm" title="Anular gasto"
                                            onclick="preguntar_anular_gasto(<?= $g->id_gasto_empresa ?>, <?= $g->gasto_empresa_origen === 'Caja' ? 'true' : 'false' ?>)">
                                        <i class="fa fa-ban"></i>
                                    </button>
                                <?php } else { echo '-'; } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    .table thead th {
        background-color: #3487C9;
        color: white !important;
        font-weight: 500;
    }
    .table tbody tr.gasto-anulado td {
        color: #94a3b8;
        background-color: #f8fafc;
    }
</style>
<script src="<?php echo _SERVER_ . _JS_;?>domain.js"></script>
<script src="<?php echo _SERVER_ . _JS_;?>gastos.js"></script>
