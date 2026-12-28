-- Estado de Resultados y Gestión de Cartera, y nombre "Préstamos en Recuperación".
--
-- 1) Menú Reportes: nueva opción visible "Estado de Resultados" (Reporte/estado_resultados)
--    y su exportación a PDF (acción interna, no se muestra en el menú).
-- 2) La opción del menú "Prestamos Antiguos" pasa a llamarse "Préstamos en Recuperación":
--    son los préstamos vencidos con saldo que se cobran con acuerdo y abonos (cartera morosa).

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
