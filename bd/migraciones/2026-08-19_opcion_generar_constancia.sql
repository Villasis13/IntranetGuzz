-- Registra la acción Cobros/generar_constancia en el control de permisos.
-- Sin esta fila el router (index.php -> Menui::verificar_permiso_usuario) bloquea la ruta
-- y el botón "Descargar constancia" redirige al inicio.
--
-- id_menu = 11 corresponde al menú cuyo menu_controlador es 'Cobros'.
-- opcion_mostrar = 0 porque es una acción interna, no un ítem de menú.

INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'generar_constancia', 'generar_constancia', '', 0, 0, 1
FROM menus m
WHERE m.menu_controlador = 'Cobros'
  AND NOT EXISTS (
        SELECT 1 FROM opciones o
        WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'generar_constancia'
  );
