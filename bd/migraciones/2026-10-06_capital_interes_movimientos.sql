-- Capital e interés por separado + historial auditable de movimientos del préstamo.
--
-- prestamos.prestamo_capital_pendiente / prestamo_interes_pendiente: saldos de cada concepto.
-- prestamos.prestamo_saldo_pagar se mantiene SIEMPRE como capital + interés (compatibilidad).
-- pagos.pago_capital / pago_interes: cuánto de cada pago fue a capital y cuánto a interés.
-- prestamos_movimientos: cada cambio de deuda (desembolso, pago, amortización, descuento,
--   interés por plazo vencido, acuerdo, abono, anulación) con su efecto en capital e interés
--   y los saldos de ambos después del movimiento. Solo se inserta: no se edita ni se borra.
--
-- Reparto de cada pago: proporcional a lo pendiente de capital e interés (criterio que el
-- sistema ya usaba: cada cuota lleva su parte de capital y su parte de interés).
--
-- Datos existentes: se estiman con ese mismo criterio (capital = saldo / (1 + tasa)) y cada
-- préstamo vigente recibe un movimiento "saldo_inicial" que marca el punto de partida.

ALTER TABLE prestamos
    ADD COLUMN prestamo_capital_pendiente DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER prestamo_saldo_pagar,
    ADD COLUMN prestamo_interes_pendiente DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER prestamo_capital_pendiente;

UPDATE prestamos
SET prestamo_capital_pendiente = ROUND(prestamo_saldo_pagar / (1 + prestamo_interes / 100), 2),
    prestamo_interes_pendiente = prestamo_saldo_pagar - ROUND(prestamo_saldo_pagar / (1 + prestamo_interes / 100), 2)
WHERE prestamo_estado IN (1, 3) AND prestamo_saldo_pagar > 0;

ALTER TABLE pagos
    ADD COLUMN pago_capital DECIMAL(10,2) NULL DEFAULT NULL AFTER pago_monto,
    ADD COLUMN pago_interes DECIMAL(10,2) NULL DEFAULT NULL AFTER pago_capital;

-- Pagos anteriores: amortizaciones (sin cuota) fueron solo capital; el resto, proporcional a la tasa
UPDATE pagos pg
INNER JOIN prestamos p ON p.id_prestamos = pg.id_prestamo
SET pg.pago_capital = CASE WHEN pg.id_pago_diario IS NULL AND pg.pago_observacion LIKE 'AMORTIZACI%'
                           THEN pg.pago_monto
                           ELSE ROUND(pg.pago_monto / (1 + p.prestamo_interes / 100), 2) END,
    pg.pago_interes = CASE WHEN pg.id_pago_diario IS NULL AND pg.pago_observacion LIKE 'AMORTIZACI%'
                           THEN 0
                           ELSE pg.pago_monto - ROUND(pg.pago_monto / (1 + p.prestamo_interes / 100), 2) END
WHERE pg.pago_capital IS NULL;

CREATE TABLE IF NOT EXISTS prestamos_movimientos (
    id_prestamo_movimiento INT NOT NULL AUTO_INCREMENT,
    id_prestamos INT NOT NULL,
    prestamo_movimiento_tipo VARCHAR(30) NOT NULL,
    prestamo_movimiento_capital DECIMAL(10,2) NOT NULL DEFAULT 0,
    prestamo_movimiento_interes DECIMAL(10,2) NOT NULL DEFAULT 0,
    prestamo_movimiento_capital_despues DECIMAL(10,2) NOT NULL,
    prestamo_movimiento_interes_despues DECIMAL(10,2) NOT NULL,
    prestamo_movimiento_descripcion VARCHAR(255) NULL DEFAULT NULL,
    id_pago INT NULL DEFAULT NULL,
    id_usuario INT NULL DEFAULT NULL,
    prestamo_movimiento_fecha DATETIME NOT NULL,
    PRIMARY KEY (id_prestamo_movimiento),
    KEY idx_prestamo_movimiento_prestamo (id_prestamos),
    KEY idx_prestamo_movimiento_pago (id_pago)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO prestamos_movimientos (id_prestamos, prestamo_movimiento_tipo, prestamo_movimiento_capital,
       prestamo_movimiento_interes, prestamo_movimiento_capital_despues, prestamo_movimiento_interes_despues,
       prestamo_movimiento_descripcion, prestamo_movimiento_fecha)
SELECT p.id_prestamos, 'saldo_inicial', 0, 0, p.prestamo_capital_pendiente, p.prestamo_interes_pendiente,
       'Saldo al iniciar el registro separado de capital e interés (estimado)', NOW()
FROM prestamos p
WHERE p.prestamo_estado IN (1, 3) AND p.prestamo_saldo_pagar > 0
  AND NOT EXISTS (SELECT 1 FROM prestamos_movimientos m WHERE m.id_prestamos = p.id_prestamos);

-- Corrección: el descuento por cuota se guardaba como entero (S/ 8.80 quedaba en 9).
-- Se pasa a decimal y se recupera el valor exacto desde pagos.pago_descuento_monto.
ALTER TABLE pagos_diarios
    MODIFY COLUMN pago_diario_descuento_monto DECIMAL(10,2) NOT NULL DEFAULT 0;

UPDATE pagos_diarios pd
INNER JOIN pagos pg ON pg.id_pago_diario = pd.id_pago_diario
SET pd.pago_diario_descuento_monto = pg.pago_descuento_monto
WHERE pd.pago_diario_descuento_estado = 1 AND pg.pago_descuento_monto > 0;
