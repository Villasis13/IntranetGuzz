-- Documentos y fotos adjuntos del cliente (DNI, recibo de luz, foto personal, otros).
-- Se gestionan desde el modal Agregar/Editar Cliente en Clientes/inicio.
--
-- Los archivos se guardan en uploads/clientes/<id_cliente>/ con un nombre generado;
-- esa carpeta tiene acceso web bloqueado (.htaccess) y solo se sirven por
-- Clientes/ver_documento/<id>, que exige sesión y permiso.
-- Eliminar un documento es lógico (cliente_documento_estado = 0): el archivo se conserva.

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

-- Vista interna Clientes/ver_documento (abre el archivo; no es ítem de menú).
INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'ver_documento', 'ver_documento', '', 0, 0, 1
FROM menus m
WHERE m.menu_controlador = 'Clientes'
  AND NOT EXISTS (
        SELECT 1 FROM opciones o
        WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'ver_documento'
  );

-- Acción API api/Clientes/eliminar_documento_cliente, colgada de la opción "inicio"
-- (igual que guardar_editar_clientes y edicion_clientes).
INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, 'eliminar_documento_cliente', 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
WHERE m.menu_controlador = 'Clientes' AND o.opcion_funcion = 'inicio'
  AND NOT EXISTS (
        SELECT 1 FROM permisos p
        WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = 'eliminar_documento_cliente'
  );
