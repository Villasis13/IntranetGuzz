-- =====================================================================================
-- TODAS LAS MIGRACIONES PENDIENTES, EN ORDEN (2026-08-19 a 2026-11-30)
--
-- Se puede ejecutar aunque el servidor ya tenga algunas aplicadas:
--   * Las columnas se agregan solo si no existen (procedimiento guzz_agregar_columna).
--   * El recálculo de capital/interés pendiente se hace SOLO la primera vez
--     (cuando la columna se crea), para no pisar saldos reales.
--   * Tablas, opciones, permisos y menús usan IF NOT EXISTS / NOT EXISTS.
--
-- ANTES DE EJECUTAR: saque un respaldo de la base de datos.
-- En phpMyAdmin: seleccione la base, pestaña "SQL", pegue todo y pulse "Continuar".
-- =====================================================================================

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

-- Capital e interés pendientes: el recálculo inicial solo corre si las columnas son nuevas
DROP PROCEDURE IF EXISTS guzz_mig_capital_interes $$
CREATE PROCEDURE guzz_mig_capital_interes()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos'
                     AND COLUMN_NAME = 'prestamo_capital_pendiente') THEN
        ALTER TABLE prestamos
            ADD COLUMN prestamo_capital_pendiente DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER prestamo_saldo_pagar,
            ADD COLUMN prestamo_interes_pendiente DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER prestamo_capital_pendiente;

        UPDATE prestamos
        SET prestamo_capital_pendiente = ROUND(prestamo_saldo_pagar / (1 + prestamo_interes / 100), 2),
            prestamo_interes_pendiente = prestamo_saldo_pagar - ROUND(prestamo_saldo_pagar / (1 + prestamo_interes / 100), 2)
        WHERE prestamo_estado IN (1, 3) AND prestamo_saldo_pagar > 0;
    END IF;
END $$

DELIMITER ;

-- =====================================================================================
-- 1) 2026-08-19_opcion_generar_constancia
-- =====================================================================================
INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'generar_constancia', 'generar_constancia', '', 0, 0, 1
FROM menus m
WHERE m.menu_controlador = 'Cobros'
  AND NOT EXISTS (SELECT 1 FROM opciones o WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'generar_constancia');

-- =====================================================================================
-- 2) 2026-08-19_pago_cuenta_receptora
-- =====================================================================================
CALL guzz_agregar_columna('pagos', 'pago_cuenta_receptora', 'VARCHAR(120) NULL DEFAULT NULL AFTER pago_oper_titular');

-- =====================================================================================
-- 3) 2026-10-06_capital_interes_movimientos
-- =====================================================================================
CALL guzz_mig_capital_interes();

CALL guzz_agregar_columna('pagos', 'pago_capital', 'DECIMAL(10,2) NULL DEFAULT NULL AFTER pago_monto');
CALL guzz_agregar_columna('pagos', 'pago_interes', 'DECIMAL(10,2) NULL DEFAULT NULL AFTER pago_capital');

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

ALTER TABLE pagos_diarios
    MODIFY COLUMN pago_diario_descuento_monto DECIMAL(10,2) NOT NULL DEFAULT 0;

UPDATE pagos_diarios pd
INNER JOIN pagos pg ON pg.id_pago_diario = pd.id_pago_diario
SET pd.pago_diario_descuento_monto = pg.pago_descuento_monto
WHERE pd.pago_diario_descuento_estado = 1 AND pg.pago_descuento_monto > 0;

-- =====================================================================================
-- 4) 2026-10-06_clientes_documentos
-- =====================================================================================
CREATE TABLE IF NOT EXISTS clientes_documentos (
    id_cliente_documento INT NOT NULL AUTO_INCREMENT,
    id_cliente INT NOT NULL,
    cliente_documento_tipo VARCHAR(50) NOT NULL,
    cliente_documento_descripcion VARCHAR(255) NULL DEFAULT NULL,
    cliente_documento_nombre VARCHAR(255) NOT NULL,
    cliente_documento_ruta VARCHAR(255) NOT NULL,
    cliente_documento_mime VARCHAR(100) NOT NULL,
    cliente_documento_tamanho INT NOT NULL,
    id_usuario INT NULL DEFAULT NULL,
    cliente_documento_fecha DATETIME NOT NULL,
    cliente_documento_estado TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_cliente_documento),
    KEY idx_cliente_documento_cliente (id_cliente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'ver_documento', 'ver_documento', '', 0, 0, 1
FROM menus m
WHERE m.menu_controlador = 'Clientes'
  AND NOT EXISTS (SELECT 1 FROM opciones o WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'ver_documento');

INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, 'eliminar_documento_cliente', 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
WHERE m.menu_controlador = 'Clientes' AND o.opcion_funcion = 'inicio'
  AND NOT EXISTS (SELECT 1 FROM permisos p WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = 'eliminar_documento_cliente');

-- =====================================================================================
-- 5) 2026-10-06_gastos_empresa
-- =====================================================================================
CREATE TABLE IF NOT EXISTS gastos_empresa_categorias (
    id_gasto_empresa_categoria INT NOT NULL AUTO_INCREMENT,
    gasto_empresa_categoria_nombre VARCHAR(100) NOT NULL,
    gasto_empresa_categoria_orden INT NOT NULL DEFAULT 0,
    gasto_empresa_categoria_estado TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_gasto_empresa_categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO gastos_empresa_categorias (gasto_empresa_categoria_nombre, gasto_empresa_categoria_orden)
SELECT c.nombre, c.orden FROM (
    SELECT 'Luz' AS nombre, 1 AS orden UNION ALL
    SELECT 'Agua', 2 UNION ALL
    SELECT 'Internet', 3 UNION ALL
    SELECT 'Teléfono / Celular', 4 UNION ALL
    SELECT 'Alquiler', 5 UNION ALL
    SELECT 'Compras menores', 6 UNION ALL
    SELECT 'Útiles de oficina', 7 UNION ALL
    SELECT 'Limpieza', 8 UNION ALL
    SELECT 'Movilidad / Transporte', 9 UNION ALL
    SELECT 'Mantenimiento', 10 UNION ALL
    SELECT 'Alimentación', 11 UNION ALL
    SELECT 'Otros', 99
) c
WHERE NOT EXISTS (SELECT 1 FROM gastos_empresa_categorias);

CREATE TABLE IF NOT EXISTS gastos_empresa (
    id_gasto_empresa INT NOT NULL AUTO_INCREMENT,
    id_gasto_empresa_categoria INT NOT NULL,
    gasto_empresa_descripcion VARCHAR(255) NOT NULL,
    gasto_empresa_monto DECIMAL(10,2) NOT NULL,
    gasto_empresa_fecha DATE NOT NULL,
    gasto_empresa_origen VARCHAR(30) NOT NULL,
    gasto_empresa_comprobante VARCHAR(60) NULL DEFAULT NULL,
    id_caja INT NULL DEFAULT NULL,
    id_usuario INT NULL DEFAULT NULL,
    gasto_empresa_fecha_registro DATETIME NOT NULL,
    gasto_empresa_estado TINYINT(1) NOT NULL DEFAULT 1,
    gasto_empresa_anulacion_motivo VARCHAR(255) NULL DEFAULT NULL,
    gasto_empresa_anulacion_fecha DATETIME NULL DEFAULT NULL,
    id_usuario_anulacion INT NULL DEFAULT NULL,
    PRIMARY KEY (id_gasto_empresa),
    KEY idx_gasto_empresa_fecha (gasto_empresa_fecha),
    KEY idx_gasto_empresa_caja (id_caja),
    KEY idx_gasto_empresa_categoria (id_gasto_empresa_categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO menus (menu_nombre, menu_controlador, menu_icono, menu_orden, menu_mostrar, menu_estado)
SELECT 'Gastos de Empresa', 'Gastos', 'fa fa-calculator', 8, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM menus WHERE menu_controlador = 'Gastos');

INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'Registro de Gastos', 'inicio', '', 1, 1, 1
FROM menus m
WHERE m.menu_controlador = 'Gastos'
  AND NOT EXISTS (SELECT 1 FROM opciones o WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'inicio');

INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, a.accion, 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
CROSS JOIN (SELECT 'guardar_gasto' AS accion UNION ALL SELECT 'anular_gasto') a
WHERE m.menu_controlador = 'Gastos' AND o.opcion_funcion = 'inicio'
  AND NOT EXISTS (SELECT 1 FROM permisos p WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = a.accion);

INSERT INTO roles_menus (id_rol, id_menu)
SELECT r.id_rol, m.id_menu
FROM roles r
INNER JOIN menus m ON m.menu_controlador = 'Gastos'
WHERE r.id_rol IN (2, 3)
  AND NOT EXISTS (SELECT 1 FROM roles_menus rm WHERE rm.id_rol = r.id_rol AND rm.id_menu = m.id_menu);

-- =====================================================================================
-- 6) 2026-10-06_interes_plazo_vencido
-- =====================================================================================
CREATE TABLE IF NOT EXISTS sistema_parametros (
    sistema_parametro_clave VARCHAR(60) NOT NULL,
    sistema_parametro_valor VARCHAR(255) NOT NULL,
    sistema_parametro_descripcion VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (sistema_parametro_clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO sistema_parametros (sistema_parametro_clave, sistema_parametro_valor, sistema_parametro_descripcion)
SELECT 'interes_atraso_desde', DATE_FORMAT(CURDATE(), '%Y-%m-%d'),
       'Interés por plazo vencido: solo para préstamos con vencimiento original desde esta fecha'
WHERE NOT EXISTS (SELECT 1 FROM sistema_parametros WHERE sistema_parametro_clave = 'interes_atraso_desde');

CREATE TABLE IF NOT EXISTS prestamos_renovaciones (
    id_prestamo_renovacion INT NOT NULL AUTO_INCREMENT,
    id_prestamos INT NOT NULL,
    prestamo_renovacion_vencimiento DATE NOT NULL,
    prestamo_renovacion_capital DECIMAL(10,2) NOT NULL,
    prestamo_renovacion_tasa DECIMAL(10,2) NOT NULL,
    prestamo_renovacion_interes DECIMAL(10,2) NOT NULL,
    prestamo_renovacion_saldo_anterior DECIMAL(10,2) NOT NULL,
    prestamo_renovacion_saldo_nuevo DECIMAL(10,2) NOT NULL,
    prestamo_renovacion_nuevo_vencimiento DATE NOT NULL,
    prestamo_renovacion_fecha DATETIME NOT NULL,
    PRIMARY KEY (id_prestamo_renovacion),
    KEY idx_prestamo_renovacion_prestamo (id_prestamos)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CALL guzz_agregar_columna('pagos_diarios', 'id_prestamo_renovacion', 'INT NULL DEFAULT NULL');

INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, 'resumen_comportamiento_cliente', 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
WHERE m.menu_controlador = 'Clientes' AND o.opcion_funcion = 'inicio'
  AND NOT EXISTS (SELECT 1 FROM permisos p WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = 'resumen_comportamiento_cliente');

-- =====================================================================================
-- 7) 2026-10-06_prestamo_garantia_detalle
-- =====================================================================================
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_tipo',           'VARCHAR(50) NULL DEFAULT NULL AFTER prestamo_garantia');
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_nombre',         'VARCHAR(250) NULL DEFAULT NULL AFTER prestamo_garantia_tipo');
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_descripcion',    'VARCHAR(1000) NULL DEFAULT NULL AFTER prestamo_garantia_nombre');
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_estado',         'VARCHAR(50) NULL DEFAULT NULL AFTER prestamo_garantia_descripcion');
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_valor_real',     'DECIMAL(10,2) NULL DEFAULT NULL AFTER prestamo_garantia_estado');
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_valor_asignado', 'DECIMAL(10,2) NULL DEFAULT NULL AFTER prestamo_garantia_valor_real');
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_placa',          'VARCHAR(20) NULL DEFAULT NULL AFTER prestamo_garantia_valor_asignado');
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_chasis',         'VARCHAR(50) NULL DEFAULT NULL AFTER prestamo_garantia_placa');
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_anho',           'SMALLINT NULL DEFAULT NULL AFTER prestamo_garantia_chasis');
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_color',          'VARCHAR(50) NULL DEFAULT NULL AFTER prestamo_garantia_anho');

-- =====================================================================================
-- 8) 2026-10-06_prestamos_recuperacion
-- =====================================================================================
CALL guzz_agregar_columna('prestamos', 'prestamo_fecha_recuperacion', 'DATETIME NULL DEFAULT NULL AFTER prestamo_estado');

CREATE TABLE IF NOT EXISTS prestamos_acuerdos (
    id_prestamo_acuerdo INT NOT NULL AUTO_INCREMENT,
    id_prestamos INT NOT NULL,
    prestamo_acuerdo_deuda_anterior DECIMAL(10,2) NOT NULL,
    prestamo_acuerdo_monto DECIMAL(10,2) NOT NULL,
    prestamo_acuerdo_abono_sugerido DECIMAL(10,2) NULL DEFAULT NULL,
    prestamo_acuerdo_frecuencia VARCHAR(20) NOT NULL,
    prestamo_acuerdo_proxima_fecha DATE NULL DEFAULT NULL,
    prestamo_acuerdo_observacion VARCHAR(500) NULL DEFAULT NULL,
    prestamo_acuerdo_fecha DATETIME NOT NULL,
    id_usuario INT NULL DEFAULT NULL,
    prestamo_acuerdo_estado TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_prestamo_acuerdo),
    KEY idx_prestamo_acuerdo_prestamo (id_prestamos)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'recuperacion', 'recuperacion', '', 0, 0, 1
FROM menus m
WHERE m.menu_controlador = 'Prestamos'
  AND NOT EXISTS (SELECT 1 FROM opciones o WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'recuperacion');

INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, a.accion, 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
CROSS JOIN (
    SELECT 'guardar_acuerdo_recuperacion' AS accion UNION ALL
    SELECT 'guardar_abono_recuperacion' UNION ALL
    SELECT 'pasar_a_recuperacion'
) a
WHERE m.menu_controlador = 'Prestamos' AND o.opcion_funcion = 'recuperacion'
  AND NOT EXISTS (SELECT 1 FROM permisos p WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = a.accion);

-- =====================================================================================
-- 9) 2026-11-30_prestamo_plazo_dias  (plazo en días del préstamo mensual)
-- =====================================================================================
CALL guzz_agregar_columna('prestamos', 'prestamo_plazo_dias', 'INT NULL DEFAULT NULL AFTER prestamo_num_cuotas');

-- =====================================================================================
-- 10) 2026-11-30_permiso_editar_garantia_garante
-- =====================================================================================
INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, 'editar_garantia_garante', 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
WHERE m.menu_controlador = 'Prestamos' AND o.opcion_funcion = 'prestamos'
  AND NOT EXISTS (SELECT 1 FROM permisos p WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = 'editar_garantia_garante');

-- =====================================================================================
-- 11) 2026-11-30_venta_garantias
-- =====================================================================================
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_venta_habilitada', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER prestamo_garantia_color');
CALL guzz_agregar_columna('prestamos', 'prestamo_garantia_vendida',          'TINYINT(1) NOT NULL DEFAULT 0 AFTER prestamo_garantia_venta_habilitada');
CALL guzz_agregar_columna('ventas', 'id_prestamos', 'INT NULL DEFAULT NULL AFTER id_cliente');

INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, 'habilitar_venta_garantia', 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
WHERE m.menu_controlador = 'Prestamos' AND o.opcion_funcion = 'prestamos'
  AND NOT EXISTS (SELECT 1 FROM permisos p WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = 'habilitar_venta_garantia');

-- =====================================================================================
-- 12) 2026-11-30_adjuntos_stock_reportes  (fotos de garantía, comprobantes, reporte de ventas)
-- =====================================================================================
CREATE TABLE IF NOT EXISTS adjuntos (
    id_adjunto INT NOT NULL AUTO_INCREMENT,
    adjunto_tipo VARCHAR(20) NOT NULL,
    id_referencia INT NOT NULL,
    adjunto_nombre VARCHAR(255) NOT NULL,
    adjunto_ruta VARCHAR(255) NOT NULL,
    adjunto_mime VARCHAR(100) NOT NULL,
    adjunto_tamanho INT NOT NULL,
    id_usuario INT NULL DEFAULT NULL,
    adjunto_fecha DATETIME NOT NULL,
    adjunto_estado TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_adjunto),
    KEY idx_adjunto_referencia (adjunto_tipo, id_referencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'ver_adjunto', 'ver_adjunto', '', 0, 0, 1
FROM menus m
WHERE m.menu_controlador = 'Prestamos'
  AND NOT EXISTS (SELECT 1 FROM opciones o WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'ver_adjunto');

INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'reporte_ventas', 'reporte_ventas', '', 0, 0, 1
FROM menus m
WHERE m.menu_controlador = 'Ventas'
  AND NOT EXISTS (SELECT 1 FROM opciones o WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'reporte_ventas');

INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, a.accion, 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
CROSS JOIN (SELECT 'fotos_garantia' AS accion UNION ALL SELECT 'eliminar_foto_garantia') a
WHERE m.menu_controlador = 'Prestamos' AND o.opcion_funcion = 'prestamos'
  AND NOT EXISTS (SELECT 1 FROM permisos p WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = a.accion);

-- =====================================================================================
-- 13) 2026-11-30_estado_resultados_recuperacion
-- =====================================================================================
INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'Estado de Resultados', 'estado_resultados', '', 1, 1, 1
FROM menus m
WHERE m.menu_controlador = 'Reporte'
  AND NOT EXISTS (SELECT 1 FROM opciones o WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'estado_resultados');

INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'estado_resultados_pdf', 'estado_resultados_pdf', '', 0, 0, 1
FROM menus m
WHERE m.menu_controlador = 'Reporte'
  AND NOT EXISTS (SELECT 1 FROM opciones o WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'estado_resultados_pdf');

UPDATE opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
SET o.opcion_nombre = 'Préstamos en Recuperación'
WHERE m.menu_controlador = 'Prestamos' AND o.opcion_funcion = 'prestamos_antiguos';

-- =====================================================================================
-- Limpieza de los procedimientos auxiliares
-- =====================================================================================
DROP PROCEDURE IF EXISTS guzz_agregar_columna;
DROP PROCEDURE IF EXISTS guzz_mig_capital_interes;
