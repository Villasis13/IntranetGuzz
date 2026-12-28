-- Venta de garantías: solo las habilitadas manualmente y solo si el cliente NO está al día.
--
-- prestamos.prestamo_garantia_venta_habilitada: 1 = se habilitó la venta desde
--   Prestamos/prestamos (interruptor "Habilitar venta"). Por defecto 0: ninguna garantía se vende.
-- prestamos.prestamo_garantia_vendida: 1 = la garantía ya se vendió desde Ventas/inicio.
-- ventas.id_prestamos: préstamo cuya garantía se vendió (NULL en ventas de productos libres).
--
-- Regla "cliente al día" (Prestamos::SQL_GARANTIA_EN_MORA): se puede vender solo si el préstamo
-- tiene saldo y, si está activo, tiene una cuota vencida sin pagar; si está en recuperación, no
-- tiene acuerdo, su próximo abono ya venció, o (acuerdo sin fecha) no abonó en 30 días.

ALTER TABLE prestamos
    ADD COLUMN prestamo_garantia_venta_habilitada TINYINT(1) NOT NULL DEFAULT 0 AFTER prestamo_garantia_color,
    ADD COLUMN prestamo_garantia_vendida TINYINT(1) NOT NULL DEFAULT 0 AFTER prestamo_garantia_venta_habilitada;

ALTER TABLE ventas
    ADD COLUMN id_prestamos INT NULL DEFAULT NULL AFTER id_cliente;

-- Acción API api/Prestamos/habilitar_venta_garantia, colgada de la opción "prestamos"
INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, 'habilitar_venta_garantia', 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
WHERE m.menu_controlador = 'Prestamos' AND o.opcion_funcion = 'prestamos'
  AND NOT EXISTS (
        SELECT 1 FROM permisos p
        WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = 'habilitar_venta_garantia'
  );
