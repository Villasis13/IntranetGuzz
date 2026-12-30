<?php
/**
 * Campos "origen del dinero" (préstamos y ventas). Se usa junto con js/origen_dinero.js.
 * @var array  $metodos_origen    OrigenDinero::metodos()
 * @var array  $cuentas_origen    OrigenDinero::cuentas()
 * @var bool   $es_desembolso     true = sale dinero al cliente (préstamo); false = entra (venta)
 * @var array  $tarifas_comision  OrigenDinero::tarifas(), solo en desembolsos
 */
?>
<div class="border rounded p-3 mb-4 bg-light" id="bloque_origen"
     data-desembolso="<?= $es_desembolso ? 1 : 0 ?>"
    <?php if ($es_desembolso): ?>
     data-tope="<?= $tarifas_comision['tope'] ?>" data-hasta="<?= $tarifas_comision['hasta_tope'] ?>" data-sobre="<?= $tarifas_comision['sobre_tope'] ?>"
    <?php endif; ?>>
    <h6 class="fw-bold text-primary mb-3">
        <i class="fa fa-money me-1"></i> <?= $es_desembolso ? '¿De dónde sale el dinero del préstamo?' : '¿Cómo pagó el cliente?' ?>
    </h6>
    <div class="row g-3">
        <div class="col-md-4">
            <label for="origen_metodo" class="form-label"><?= $es_desembolso ? 'Forma de entrega' : 'Método de pago' ?> <span class="text-danger">*</span></label>
            <select class="form-control" id="origen_metodo" onchange="actualizar_origen_dinero()">
                <option value="">Seleccionar</option>
                <?php foreach ($metodos_origen as $m): ?>
                    <option value="<?= $m->id_metodo_pago ?>" data-tipo="<?= htmlspecialchars(mb_strtolower(trim($m->metodo_pago_nombre), 'UTF-8')) ?>"><?= htmlspecialchars($m->metodo_pago_nombre) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 origen-digital" style="display:none;">
            <label for="origen_cuenta" class="form-label">
                <?= $es_desembolso ? 'Cuenta de donde sale <span class="text-danger">*</span>' : 'Cuenta que recibió el pago' ?>
            </label>
            <input type="text" class="form-control" id="origen_cuenta" maxlength="120" list="lista_cuentas_origen"
                   placeholder="Ej. Plin Guzmán, Yape Ana, Transferencia BCP">
            <datalist id="lista_cuentas_origen">
                <?php foreach ($cuentas_origen as $cuenta): ?><option value="<?= htmlspecialchars($cuenta) ?>"></option><?php endforeach; ?>
            </datalist>
        </div>
        <div class="col-md-4 origen-digital" style="display:none;">
            <label for="origen_operacion" class="form-label">N° de operación</label>
            <input type="text" class="form-control" id="origen_operacion" maxlength="100">
        </div>
    </div>
    <?php if ($es_desembolso): ?>
        <div class="alert alert-info mt-3 mb-0 py-2" id="origen_comision" style="display:none;">
            <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
                <label for="origen_comision_monto" class="mb-0">Comisión S/</label>
                <input type="number" class="form-control form-control-sm" id="origen_comision_monto" min="0" step="0.01" style="width:100px;">
                <span>El cliente recibe: <b>S/ <span id="origen_entrega_monto">0.00</span></b></span>
            </div>
            <small>Se sugiere la tarifa, pero puede cambiarla (0 = sin comisión). La comisión queda como ingreso de la empresa. La deuda del cliente es por el monto completo.</small>
        </div>
    <?php endif; ?>
</div>
