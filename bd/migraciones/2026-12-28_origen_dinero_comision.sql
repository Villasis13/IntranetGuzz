-- Origen del dinero y comisión Yape / Plin (2026-12-28). Ejecutar DESPUÉS de las migraciones anteriores.
-- Se puede ejecutar más de una vez.
--
-- 1) Préstamos: con qué método (Efectivo / Yape / Plin / Transferencia) y desde qué cuenta se entregó
--    el dinero, y la comisión descontada. Los préstamos anteriores quedan en NULL (sin registrar) y
--    el arqueo los sigue contando como efectivo.
--
-- 2) Comisión Yape / Plin: se descuenta de lo que recibe el cliente y es ingreso de la empresa.
--    La deuda sigue siendo por el monto completo (préstamo de 300 → recibe 299, comisión 1).
--    Hasta S/ 500 = S/ 1; más de S/ 500 = S/ 2. Valores editables en sistema_parametros.
--
-- 3) Pagos de ventas: método y cuenta que recibió el dinero.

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

CALL guzz_agregar_columna('prestamos', 'prestamo_desembolso_metodo', 'INT NULL DEFAULT NULL');
CALL guzz_agregar_columna('prestamos', 'prestamo_desembolso_cuenta', 'VARCHAR(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL');
CALL guzz_agregar_columna('prestamos', 'prestamo_desembolso_operacion', 'VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL');
CALL guzz_agregar_columna('prestamos', 'prestamo_comision', 'DECIMAL(10,2) NOT NULL DEFAULT 0.00');

CALL guzz_agregar_columna('ventas_pagos', 'venta_pago_metodo', 'INT NULL DEFAULT NULL');
CALL guzz_agregar_columna('ventas_pagos', 'venta_pago_cuenta', 'VARCHAR(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL');
CALL guzz_agregar_columna('ventas_pagos', 'venta_pago_operacion', 'VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL');

INSERT INTO sistema_parametros (sistema_parametro_clave, sistema_parametro_valor, sistema_parametro_descripcion)
SELECT p.clave, p.valor, p.descripcion FROM (
    SELECT 'comision_digital_tope' AS clave, '500' AS valor,
           'Comisión Yape/Plin al entregar préstamos: monto hasta el que se cobra la tarifa menor' AS descripcion UNION ALL
    SELECT 'comision_digital_hasta_tope', '1', 'Comisión Yape/Plin (S/) para préstamos hasta el tope' UNION ALL
    SELECT 'comision_digital_sobre_tope', '2', 'Comisión Yape/Plin (S/) para préstamos mayores al tope'
) p
WHERE NOT EXISTS (SELECT 1 FROM sistema_parametros s
                  WHERE CONVERT(s.sistema_parametro_clave USING utf8mb4) COLLATE utf8mb4_general_ci
                      = CONVERT(p.clave USING utf8mb4) COLLATE utf8mb4_general_ci);

DROP PROCEDURE IF EXISTS guzz_agregar_columna;
