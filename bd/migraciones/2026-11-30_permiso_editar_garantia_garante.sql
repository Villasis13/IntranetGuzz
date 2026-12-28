-- Edición de préstamos: solo garantía y garante (Prestamos/prestamos, botón "Editar garantía").
--
-- Registra la acción API api/Prestamos/editar_garantia_garante en el control de permisos,
-- colgada de la opción "prestamos" (la lista de todos los préstamos). Sin esta fila el
-- router de la API (Menui::verificar_permiso_usuario_api) rechaza la petición.

INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, 'editar_garantia_garante', 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
WHERE m.menu_controlador = 'Prestamos' AND o.opcion_funcion = 'prestamos'
  AND NOT EXISTS (
        SELECT 1 FROM permisos p
        WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = 'editar_garantia_garante'
  );
