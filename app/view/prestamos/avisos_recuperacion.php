<?php
/**
 * Aviso de recuperación automática por falta de pago.
 * Requiere $avisos_recuperacion = Cobros::avisos_recuperacion()
 *   - enviados : préstamos que el sistema pasó solo a recuperación en los últimos días
 *   - por_pasar: préstamos activos sin pagos que pasarán a recuperación en menos de un mes
 */
if (!empty($avisos_recuperacion) && (!empty($avisos_recuperacion['enviados']) || !empty($avisos_recuperacion['por_pasar']))):
    $meses_rec = (int)$avisos_recuperacion['meses'];
?>
<div class="px-3">
    <?php if (!empty($avisos_recuperacion['enviados'])): ?>
        <div class="alert alert-danger shadow-sm mb-3" role="alert">
            <h6 class="fw-bold mb-2">
                <i class="fa fa-exclamation-triangle me-1"></i>
                <?= count($avisos_recuperacion['enviados']) ?> préstamo(s) enviados automáticamente a recuperación
                (<?= $meses_rec ?> meses sin pagar)
            </h6>
            <ul class="mb-0 small">
                <?php foreach ($avisos_recuperacion['enviados'] as $av): ?>
                    <li>
                        <a class="alert-link" href="<?= _SERVER_ ?>Prestamos/recuperacion/<?= (int)$av->id_prestamos ?>">
                            Préstamo #<?= str_pad($av->id_prestamos, 6, '0', STR_PAD_LEFT) ?>
                        </a>
                        — <?= htmlspecialchars($av->cliente_nombre . ' ' . $av->cliente_apellido_paterno) ?>
                        (DNI <?= htmlspecialchars($av->cliente_dni) ?>, cel. <?= htmlspecialchars($av->cliente_celular) ?>)
                        · debe S/ <?= number_format($av->prestamo_saldo_pagar, 2) ?>
                        · el <?= date('d/m/Y', strtotime($av->prestamo_movimiento_fecha)) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($avisos_recuperacion['por_pasar'])): ?>
        <div class="alert alert-warning shadow-sm mb-3" role="alert">
            <h6 class="fw-bold mb-2">
                <i class="fa fa-clock-o me-1"></i>
                <?= count($avisos_recuperacion['por_pasar']) ?> préstamo(s) sin pagos pasarán a recuperación
                al cumplir <?= $meses_rec ?> meses
            </h6>
            <ul class="mb-0 small">
                <?php foreach ($avisos_recuperacion['por_pasar'] as $av): ?>
                    <li>
                        <a class="alert-link" href="<?= _SERVER_ ?>Cobros/pagar/<?= (int)$av->id_prestamos ?>">
                            Préstamo #<?= str_pad($av->id_prestamos, 6, '0', STR_PAD_LEFT) ?>
                        </a>
                        — <?= htmlspecialchars($av->cliente_nombre . ' ' . $av->cliente_apellido_paterno) ?>
                        (cel. <?= htmlspecialchars($av->cliente_celular) ?>)
                        · <?= (int)$av->dias_sin_pagar ?> días sin pagar
                        · debe S/ <?= number_format($av->prestamo_saldo_pagar, 2) ?>
                        · <strong>pasa a recuperación el <?= date('d/m/Y', strtotime($av->fecha_recuperacion)) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>
