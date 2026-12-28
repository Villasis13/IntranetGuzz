<?php
// Historial auditable de movimientos del préstamo (prestamos_movimientos).
// Espera $movimientos_prestamo (Cobros::listar_movimientos_x_prestamo).
$movimientos_prestamo = isset($movimientos_prestamo) && is_array($movimientos_prestamo) ? $movimientos_prestamo : [];
$mv_h = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
$mv_monto = function ($v) {
    $v = round((float)$v, 2);
    if ($v == 0) return '<span class="text-muted">—</span>';
    return '<span class="' . ($v < 0 ? 'text-success' : 'text-danger') . '">' . ($v < 0 ? '- ' : '+ ') . 'S/ ' . number_format(abs($v), 2) . '</span>';
};
$mv_tipos = Cobros::TIPOS_MOVIMIENTO;
?>
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fa fa-list-alt me-1"></i> Movimientos del préstamo (capital e interés)</h6>
        <small class="text-muted">Registro de solo lectura: cada cambio de la deuda queda aquí</small>
    </div>
    <div class="card-body">
        <?php if (empty($movimientos_prestamo)) { ?>
            <div class="text-muted small">Este préstamo no tiene movimientos registrados.</div>
        <?php } else { ?>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover mb-0 small">
                    <thead>
                    <tr class="text-center">
                        <th>Fecha</th>
                        <th>Movimiento</th>
                        <th>Capital</th>
                        <th>Interés</th>
                        <th>Capital pendiente</th>
                        <th>Interés pendiente</th>
                        <th>Saldo total</th>
                        <th>Usuario</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($movimientos_prestamo as $mv) { ?>
                        <tr class="text-center">
                            <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($mv->prestamo_movimiento_fecha)) ?></td>
                            <td class="text-left">
                                <b><?= $mv_h($mv_tipos[$mv->prestamo_movimiento_tipo] ?? $mv->prestamo_movimiento_tipo) ?></b>
                                <?php if ($mv->prestamo_movimiento_descripcion) { ?>
                                    <div class="text-muted"><?= $mv_h($mv->prestamo_movimiento_descripcion) ?></div>
                                <?php } ?>
                                <?php if ($mv->id_pago) { ?><div class="text-muted">Recibo N° <?= str_pad($mv->id_pago, 6, '0', STR_PAD_LEFT) ?></div><?php } ?>
                            </td>
                            <td class="text-right text-nowrap"><?= $mv_monto($mv->prestamo_movimiento_capital) ?></td>
                            <td class="text-right text-nowrap"><?= $mv_monto($mv->prestamo_movimiento_interes) ?></td>
                            <td class="text-right text-nowrap">S/ <?= number_format($mv->prestamo_movimiento_capital_despues, 2) ?></td>
                            <td class="text-right text-nowrap">S/ <?= number_format($mv->prestamo_movimiento_interes_despues, 2) ?></td>
                            <td class="text-right text-nowrap fw-bold">S/ <?= number_format($mv->prestamo_movimiento_capital_despues + $mv->prestamo_movimiento_interes_despues, 2) ?></td>
                            <td><?= $mv_h($mv->usuario_nickname ?: '-') ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <small class="text-muted d-block mt-2">
                Los pagos se reparten entre capital e interés en proporción a lo pendiente de cada uno.
                En rojo lo que aumenta la deuda; en verde lo que la reduce.
            </small>
        <?php } ?>
    </div>
</div>
