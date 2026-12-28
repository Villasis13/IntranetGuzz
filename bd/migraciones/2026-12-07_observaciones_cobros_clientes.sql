-- Observaciones de cobros y clientes (2026-12-07). Ejecutar DESPUÉS de 2026-11-30_EJECUTAR_TODAS.sql.
-- Se puede ejecutar más de una vez.
--
-- 1) Tercer número de contacto del cliente: clientes.cliente_celular3 (y en su historial de cambios).
--
-- 2) Recuperación automática: un préstamo activo con saldo que lleva N meses sin ningún pago
--    (desde el último pago o, si nunca pagó, desde la emisión) y con deuda vencida pasa solo a
--    "En recuperación" (estado 3). Queda en prestamos_movimientos con tipo 'recuperacion_automatica'
--    y se avisa en el Inicio, en Cobros y en la lista de préstamos.
--    sistema_parametros.recuperacion_automatica_meses = 4 (0 desactiva la regla).
--
-- 3) Amortización: no requiere cambios de BD. Desde esta versión la amortización cubre primero el
--    interés pendiente y el resto baja el capital (100 al 16% = 116; amortiza 50 → nuevo capital 66).

DELIMITER $$
DROP PROCEDURE IF EXISTS guzz_agregar_columna $$
CREATE PROCEDURE guzz_agregar_columna(IN p_tabla VARCHAR(64), IN p_columna VARCHAR(64), IN p_definicion VARCHAR(500))
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabla AND COLUMN_NAME = p_columna) THEN
        SET @guzz_sql = CONCAT('ALTER TABLE `', p_tabla, '` ADD COLUMN `', p_columna, '` ', p_definicion);
        PREPARE guzz_stm FROM @guzz_sql;
        EXECUTE guzz_stm;
        DEALLOCATE PREPARE guzz_stm;
    END IF;
END $$
DELIMITER ;

CALL guzz_agregar_columna('clientes', 'cliente_celular3', 'VARCHAR(20) NULL DEFAULT NULL AFTER cliente_celular2');
CALL guzz_agregar_columna('clientes_historial_cambios', 'cliente_celular3', 'VARCHAR(20) NULL DEFAULT NULL AFTER cliente_celular2');

INSERT INTO sistema_parametros (sistema_parametro_clave, sistema_parametro_valor, sistema_parametro_descripcion)
SELECT 'recuperacion_automatica_meses', '4',
       'Meses sin ningún pago para que un préstamo vencido pase solo a recuperación (0 = desactivado)'
WHERE NOT EXISTS (SELECT 1 FROM sistema_parametros WHERE sistema_parametro_clave = 'recuperacion_automatica_meses');

DROP PROCEDURE IF EXISTS guzz_agregar_columna;
