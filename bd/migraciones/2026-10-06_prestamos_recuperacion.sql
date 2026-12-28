-- Préstamos en recuperación (préstamos antiguos): deudas que ya no siguen el cronograma
-- y se cobran con un nuevo acuerdo mediante abonos parciales.
--
-- Estados de prestamos usados:
--   3 = En recuperación (antes "Préstamo antiguo")
--   4 = Recuperación cancelada (deuda saldada)
--
-- prestamos_acuerdos guarda cada acuerdo con el cliente. Solo uno está vigente
-- (prestamo_acuerdo_estado = 1); al hacer uno nuevo, el anterior queda en 0 como historial.
-- prestamo_acuerdo_deuda_anterior = saldo que tenía el préstamo al momento del acuerdo
-- prestamo_acuerdo_monto           = nuevo total acordado (puede incluir descuento o recargo)
-- Al guardar el acuerdo, prestamos.prestamo_saldo_pagar pasa a ser el monto acordado.
--
-- Los abonos se guardan en la tabla pagos (id_pago_diario NULL), igual que las amortizaciones,
-- así entran a la caja, al arqueo, al historial del cliente y al reporte de préstamos antiguos.

ALTER TABLE prestamos
    ADD COLUMN prestamo_fecha_recuperacion DATETIME NULL DEFAULT NULL AFTER prestamo_estado;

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

-- La opción de menú existente pasa a llamarse "Préstamos en Recuperación"
UPDATE opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
SET o.opcion_nombre = 'Préstamos en Recuperación'
WHERE m.menu_controlador = 'Prestamos' AND o.opcion_funcion = 'prestamos_antiguos';

-- Vista interna Prestamos/recuperacion/<id> (ficha del préstamo en recuperación)
INSERT INTO opciones (id_menu, opcion_nombre, opcion_funcion, opcion_icono, opcion_mostrar, opcion_orden, opcion_estado)
SELECT m.id_menu, 'recuperacion', 'recuperacion', '', 0, 0, 1
FROM menus m
WHERE m.menu_controlador = 'Prestamos'
  AND NOT EXISTS (SELECT 1 FROM opciones o WHERE o.id_menu = m.id_menu AND o.opcion_funcion = 'recuperacion');

-- Acciones API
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
