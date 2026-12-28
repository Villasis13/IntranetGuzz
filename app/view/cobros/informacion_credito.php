<?php
/**
 * Sección compartida "Información del crédito".
 *
 * La incluyen cobros/pagar.php y cobros/pagos.php. Espera la variable $info_credito,
 * construida con Cobros::resumen_credito($id_prestamo), de modo que ambas pantallas
 * y el voucher PDF muestren exactamente los mismos números.
 */
if (empty($info_credito)) return;

$ic = $info_credito;

$ic_fecha = function ($valor, $con_hora = false) {
    if (empty($valor)) return null;
    $t = strtotime($valor);
    if (!$t) return null;
    return date($con_hora ? 'd/m/Y H:i' : 'd/m/Y', $t);
};

if ($ic->esta_anulado)        { $ic_clase = 'ic-anulado';   $ic_icono = 'fa-ban'; }
elseif ($ic->esta_cancelado)  { $ic_clase = 'ic-cancelado'; $ic_icono = 'fa-check-square'; }
elseif ($ic->esta_vencido)    { $ic_clase = 'ic-vencido';   $ic_icono = 'fa-exclamation-triangle'; }
else                          { $ic_clase = 'ic-activo';    $ic_icono = 'fa-check-circle'; }
?>

<section class="ic-card <?= $ic_clase ?>">
    <div class="ic-head">
        <h2><i class="fa fa-file-invoice-dollar me-2"></i>Información del crédito</h2>
        <span class="ic-badge">
            <i class="fa <?= $ic_icono ?> me-1"></i><?= $ic->estado_etiqueta ?>
        </span>
    </div>

    <?php if ($ic->esta_anulado): ?>
        <p class="ic-aviso">
            <i class="fa fa-ban me-1"></i>
            Este crédito fue <strong>anulado</strong>. Los importes se conservan solo como historial.
        </p>
    <?php elseif ($ic->esta_cancelado): ?>
        <p class="ic-aviso">
            <i class="fa fa-check-square me-1"></i>
            Crédito <strong>cancelado</strong>: no quedan cuotas por cobrar.
            <?php if ($ic_fecha($ic->ultimo_pago)): ?>
                Último pago el <strong><?= $ic_fecha($ic->ultimo_pago) ?></strong>.
            <?php endif; ?>
        </p>
    <?php elseif ($ic->esta_vencido): ?>
        <p class="ic-aviso">
            <i class="fa fa-exclamation-triangle me-1"></i>
            Crédito <strong>vencido</strong> desde el <strong><?= $ic_fecha($ic->fecha_vencimiento) ?></strong>
            con un saldo pendiente de <strong>S/ <?= number_format($ic->saldo_pendiente, 2) ?></strong>.
        </p>
    <?php endif; ?>

    <div class="ic-grid">
        <div class="ic-item">
            <span class="ic-label">Capital prestado</span>
            <span class="ic-value">S/ <?= number_format($ic->capital, 2) ?></span>
        </div>
        <div class="ic-item">
            <span class="ic-label">Interés (<?= rtrim(rtrim(number_format($ic->interes_pct, 2, '.', ''), '0'), '.') ?>%)</span>
            <span class="ic-value">S/ <?= number_format($ic->interes_monto, 2) ?></span>
        </div>
        <div class="ic-item ic-item-strong">
            <span class="ic-label">Total del crédito</span>
            <span class="ic-value">S/ <?= number_format($ic->total_credito, 2) ?></span>
        </div>
        <?php if (!empty($ic->renovaciones)): ?>
            <div class="ic-item">
                <span class="ic-label">Interés por plazo vencido (<?= (int)$ic->renovaciones ?> periodo<?= $ic->renovaciones == 1 ? '' : 's' ?>)</span>
                <span class="ic-value" style="color:#b91c1c;">+ S/ <?= number_format($ic->interes_atraso, 2) ?></span>
            </div>
        <?php endif; ?>

        <div class="ic-item">
            <span class="ic-label">Fecha de emisión</span>
            <span class="ic-value"><?= $ic_fecha($ic->fecha_emision) ?: '—' ?></span>
        </div>
        <div class="ic-item">
            <span class="ic-label">Fecha de inicio</span>
            <span class="ic-value"><?= $ic_fecha($ic->fecha_inicio) ?: '—' ?></span>
        </div>
        <div class="ic-item">
            <span class="ic-label">Vencimiento</span>
            <span class="ic-value<?= $ic->esta_vencido ? ' ic-alerta' : '' ?>">
                <?= $ic_fecha($ic->fecha_vencimiento) ?: '—' ?>
            </span>
        </div>

        <div class="ic-item">
            <span class="ic-label">Próximo pago</span>
            <span class="ic-value">
                <?php if ($ic->esta_cancelado || $ic->esta_anulado): ?>
                    <em class="ic-muted">Sin cobros pendientes</em>
                <?php else: ?>
                    <?= $ic_fecha($ic->proximo_pago) ?: '<em class="ic-muted">No programado</em>' ?>
                <?php endif; ?>
            </span>
        </div>
        <div class="ic-item">
            <span class="ic-label">Pagos realizados</span>
            <span class="ic-value">
                <?= $ic->pagos_realizados ?>
                <small class="ic-muted">
                    (<?= $ic->cuotas_pagadas ?> de <?= $ic->cuotas_total ?> cuotas)
                </small>
            </span>
        </div>
        <div class="ic-item">
            <span class="ic-label">Total pagado</span>
            <span class="ic-value ic-ok">S/ <?= number_format($ic->total_pagado, 2) ?></span>
        </div>

        <?php if ($ic->total_descuento > 0): ?>
            <div class="ic-item">
                <span class="ic-label">Descuentos aplicados</span>
                <span class="ic-value ic-desc">- S/ <?= number_format($ic->total_descuento, 2) ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($ic->capital_pendiente)): ?>
            <div class="ic-item">
                <span class="ic-label">Capital pendiente</span>
                <span class="ic-value">S/ <?= number_format($ic->capital_pendiente, 2) ?></span>
            </div>
            <div class="ic-item">
                <span class="ic-label">Interés pendiente</span>
                <span class="ic-value">S/ <?= number_format($ic->interes_pendiente, 2) ?></span>
            </div>
        <?php endif; ?>

        <div class="ic-item ic-item-total">
            <span class="ic-label">Saldo pendiente</span>
            <span class="ic-value">S/ <?= number_format($ic->saldo_pendiente, 2) ?></span>
        </div>
    </div>

    <?php if (!empty($ic->periodos)): ?>
        <div class="ic-periodos">
            <h3><i class="fa fa-layer-group me-1"></i> Detalle por periodos</h3>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead>
                    <tr>
                        <th>Periodo</th>
                        <th>Fechas</th>
                        <th>Saldo anterior + interés</th>
                        <th>Total del periodo</th>
                        <th>Cuotas</th>
                        <th>Pagado</th>
                        <th>Saldo</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ic->periodos as $n => $per): ?>
                        <tr class="<?= $per->actual ? 'ic-periodo-actual' : '' ?>">
                            <td>
                                <strong><?= $n + 1 ?></strong>
                                <?php if ($per->actual): ?><br><small>Vigente</small><?php endif; ?>
                            </td>
                            <td><small><?= $ic_fecha($per->desde) ?: '—' ?> al <?= $ic_fecha($per->hasta) ?: '—' ?></small></td>
                            <td>
                                <?php if ($per->interes): ?>
                                    <small>
                                        S/ <?= number_format($per->interes->prestamo_renovacion_saldo_anterior, 2) ?>
                                        + <?= floatval($per->interes->prestamo_renovacion_tasa) ?>%
                                        (S/ <?= number_format($per->interes->prestamo_renovacion_interes, 2) ?>)
                                    </small>
                                <?php else: ?>
                                    <small>Capital S/ <?= number_format($ic->capital, 2) ?> + interés S/ <?= number_format($ic->interes_monto, 2) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold">S/ <?= number_format($per->total, 2) ?></td>
                            <td><small><?= $per->cuotas ? $per->cuotas . ' × S/ ' . number_format($per->cuota, 2) : '—' ?></small></td>
                            <td class="ic-ok">S/ <?= number_format($per->pagado, 2) ?></td>
                            <td class="fw-bold">S/ <?= number_format($per->saldo, 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php if (!defined('_IC_ESTILOS_')): define('_IC_ESTILOS_', 1); ?>
<style>
.ic-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-left: 5px solid #2563eb;
    border-radius: 16px;
    padding: 18px 20px;
    margin-bottom: 20px;
    box-shadow: 0 8px 24px rgba(15,23,42,0.07);
}
.ic-card.ic-vencido   { border-left-color: #dc2626; }
.ic-card.ic-cancelado { border-left-color: #16a34a; }
.ic-card.ic-anulado   { border-left-color: #6b7280; }
.ic-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
}
.ic-head h2 { margin: 0; font-size: 16px; font-weight: 800; color: #111827; }
.ic-badge {
    padding: 5px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    background: #eff6ff;
    color: #1d4ed8;
    white-space: nowrap;
}
.ic-vencido   .ic-badge { background: #fee2e2; color: #b91c1c; }
.ic-cancelado .ic-badge { background: #dcfce7; color: #15803d; }
.ic-anulado   .ic-badge { background: #f3f4f6; color: #4b5563; }
.ic-aviso {
    margin: 0 0 14px;
    padding: 9px 12px;
    border-radius: 10px;
    font-size: 12.5px;
    background: #eff6ff;
    color: #1e3a8a;
}
.ic-vencido   .ic-aviso { background: #fef2f2; color: #991b1b; }
.ic-cancelado .ic-aviso { background: #f0fdf4; color: #166534; }
.ic-anulado   .ic-aviso { background: #f9fafb; color: #374151; }
.ic-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 10px 18px;
}
.ic-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 8px 10px;
    border: 1px solid #f1f5f9;
    border-radius: 10px;
    background: #fbfdff;
}
.ic-periodos { margin-top: 14px; }
.ic-periodos h3 { font-size: 13px; font-weight: 800; color: #111827; margin: 0 0 8px; }
.ic-periodos table { font-size: 12.5px; text-align: center; }
.ic-periodos thead th { background: #f8fafc; font-size: 11px; text-transform: uppercase; color: #6b7280; }
.ic-periodo-actual td { background: #eff6ff; }
.ic-label { font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: .3px; }
.ic-value { font-size: 14px; font-weight: 700; color: #111827; }
.ic-value small { font-weight: 500; }
.ic-item-strong .ic-value { color: #1d4ed8; }
.ic-item-total {
    background: #fff7ed;
    border-color: #fed7aa;
}
.ic-item-total .ic-value { font-size: 18px; font-weight: 800; color: #dc2626; }
.ic-cancelado .ic-item-total { background: #f0fdf4; border-color: #bbf7d0; }
.ic-cancelado .ic-item-total .ic-value { color: #15803d; }
.ic-ok    { color: #16a34a !important; }
.ic-desc  { color: #f59e0b !important; }
.ic-alerta{ color: #dc2626 !important; }
.ic-muted { color: #9ca3af; font-style: normal; font-weight: 500; }
</style>
<?php endif; ?>
