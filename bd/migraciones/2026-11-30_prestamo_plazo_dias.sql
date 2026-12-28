-- Plazo en días para los préstamos mensuales (Prestamos/inicio).
--
-- En la modalidad Mensual el usuario digita la cantidad de días del plazo: el préstamo
-- tiene una sola cuota que vence en fecha de emisión + prestamo_plazo_dias
-- (si cae domingo se corre al lunes).
--
-- La renovación por plazo vencido (Cobros::fechas_periodo) usa este mismo plazo.
-- Los préstamos mensuales anteriores quedan en NULL y siguen con el plazo de 1 mes.

ALTER TABLE prestamos
    ADD COLUMN prestamo_plazo_dias INT NULL DEFAULT NULL AFTER prestamo_num_cuotas;
