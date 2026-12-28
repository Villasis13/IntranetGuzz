-- Interés por plazo vencido.
--
-- Cuando un préstamo activo llega al final de su plazo (fecha de su última cuota) y todavía
-- tiene saldo, el sistema suma automáticamente: tasa del préstamo × capital pendiente
-- (nunca sobre el monto original ni sobre intereses anteriores) y reprograma el saldo en un
-- nuevo periodo de igual duración: mismo número de cuotas y misma modalidad (diario, semanal, mensual).
-- Si pasaron varios periodos, se aplica una vez por cada uno.
--
-- Las cuotas que quedaron sin pagar se marcan como reprogramadas (pago_diario_estado = 2)
-- y las nuevas cuotas llevan id_prestamo_renovacion. Las cuotas originales tienen NULL.
--
-- sistema_parametros.interes_atraso_desde: solo se aplica a préstamos cuyo vencimiento original
-- es igual o posterior a esta fecha (la de puesta en marcha). Así los préstamos que ya estaban
-- vencidos no reciben de golpe varios periodos de interés.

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

ALTER TABLE pagos_diarios
    ADD COLUMN id_prestamo_renovacion INT NULL DEFAULT NULL;

-- Resumen de comportamiento de pago (modal "Pasar a moroso" en Clientes/inicio)
INSERT INTO permisos (id_opcion, permiso_accion, permiso_estado)
SELECT o.id_opcion, 'resumen_comportamiento_cliente', 1
FROM opciones o
INNER JOIN menus m ON m.id_menu = o.id_menu
WHERE m.menu_controlador = 'Clientes' AND o.opcion_funcion = 'inicio'
  AND NOT EXISTS (SELECT 1 FROM permisos p WHERE p.id_opcion = o.id_opcion AND p.permiso_accion = 'resumen_comportamiento_cliente');
