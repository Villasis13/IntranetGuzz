-- Módulo "Gastos de Empresa": gastos generales (luz, agua, internet, compras menores, etc.)
-- separados de los movimientos de préstamos.
--
-- Cada gasto indica de dónde salió el dinero (gasto_empresa_origen):
--   'Caja'  -> se descuenta de la caja abierta (id_caja) y aparece como egreso en el arqueo.
--   otro    -> solo queda registrado; no afecta la caja.
-- Anular (gasto_empresa_estado = 0) un gasto pagado con Caja devuelve el monto a esa caja,
-- y solo se permite mientras esa caja siga abierta.
--
-- Las tablas antiguas gastos / detalle_gasto no se usan en el sistema y no se tocan.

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

-- Menú lateral "Gastos de Empresa"
INSERT INTO menus (menu_nombre, menu_controlador, menu_icono, menu_orden, menu_mostrar, menu_estado)
SELECT 'Gastos de Empresa', 'Gastos', 'fa fa-calculator', 8, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM menus WHERE menu_controlador = 'Gastos');

INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'Registro de Gastos', 'inicio', '', 1, 1, 1
FROM menus m
WHERE m.menu_controlador = 'Gastos'
  AND NOT EXISTS (SELECT 1 FROM opciones o WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'inicio');

-- Acciones API de la opción "inicio"
INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, a.accion, 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
CROSS JOIN (SELECT 'guardar_gasto' AS accion UNION ALL SELECT 'anular_gasto') a
WHERE m.menu_controlador = 'Gastos' AND o.opcion_funcion = 'inicio'
  AND NOT EXISTS (SELECT 1 FROM permisos p WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = a.accion);

-- Acceso para SuperAdmin (2) y Admin (3), los mismos roles que tienen Caja
INSERT INTO roles_menus (id_rol, id_menu)
SELECT r.id_rol, m.id_menu
FROM roles r
INNER JOIN menus m ON m.menu_controlador = 'Gastos'
WHERE r.id_rol IN (2, 3)
  AND NOT EXISTS (SELECT 1 FROM roles_menus rm WHERE rm.id_rol = r.id_rol AND rm.id_menu = m.id_menu);
