-- Cuenta o titular receptor del pago (dato INTERNO para conciliación de caja).
-- Ejemplos: "Plin Guzmán", "Yape Ana", "Transferencia BCP".
--
-- No se imprime en el voucher del cliente: ahí solo va el método general
-- (Efectivo / Yape / Plin / Transferencia). Se muestra en caja/historial_pagos.php
-- y en los reportes internos de caja.
--
-- Distinto de pago_oper_titular, que es quien EMITE el pago (lado del cliente).

ALTER TABLE pagos
    ADD COLUMN pago_cuenta_receptora VARCHAR(120) NULL DEFAULT NULL AFTER pago_oper_titular;
