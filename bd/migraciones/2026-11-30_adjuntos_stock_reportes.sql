-- Fotos de garantía, comprobantes de pagos no en efectivo, stock de garantías y reporte de ventas.
--
-- adjuntos: archivos subidos al sistema.
--   adjunto_tipo = 'garantia' -> fotos del estado del bien (id_referencia = prestamos.id_prestamos)
--   adjunto_tipo = 'pago'     -> captura/comprobante de Yape, Plin o transferencia
--                                (id_referencia = pagos.id_pago de la operación = N° de recibo)
-- Los archivos van a uploads/adjuntos/<tipo>/<id>/ (acceso web bloqueado) y se abren solo
-- por Prestamos/ver_adjunto/<id>, con sesión y permiso. Eliminar es lógico (adjunto_estado = 0).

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

-- Vistas internas (no son ítems de menú): abrir un adjunto y el PDF de ventas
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

-- Acciones API de las fotos de garantía (modal "Editar garantía" en Prestamos/prestamos)
INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, a.accion, 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
CROSS JOIN (
    SELECT 'fotos_garantia' AS accion UNION ALL
    SELECT 'eliminar_foto_garantia'
) a
WHERE m.menu_controlador = 'Prestamos' AND o.opcion_funcion = 'prestamos'
  AND NOT EXISTS (SELECT 1 FROM permisos p WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = a.accion);
