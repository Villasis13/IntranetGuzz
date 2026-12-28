-- Detalle estructurado de la garantía del préstamo (Prestamos/inicio).
--
-- prestamo_garantia se conserva: ahora guarda un resumen armado en el servidor
-- (tipo + nombre + datos clave) para que las vistas que ya lo leen
-- (ventas, cobros, historial del cliente, reportes de caja) sigan funcionando.
--
-- Los campos de vehículo (placa, chasis, año, color) solo se llenan cuando
-- prestamo_garantia_tipo = 'Vehículo'; en los demás casos quedan en NULL.

ALTER TABLE prestamos
    ADD COLUMN prestamo_garantia_tipo VARCHAR(50) NULL DEFAULT NULL AFTER prestamo_garantia,
    ADD COLUMN prestamo_garantia_nombre VARCHAR(250) NULL DEFAULT NULL AFTER prestamo_garantia_tipo,
    ADD COLUMN prestamo_garantia_descripcion VARCHAR(1000) NULL DEFAULT NULL AFTER prestamo_garantia_nombre,
    ADD COLUMN prestamo_garantia_estado VARCHAR(50) NULL DEFAULT NULL AFTER prestamo_garantia_descripcion,
    ADD COLUMN prestamo_garantia_valor_real DECIMAL(10,2) NULL DEFAULT NULL AFTER prestamo_garantia_estado,
    ADD COLUMN prestamo_garantia_valor_asignado DECIMAL(10,2) NULL DEFAULT NULL AFTER prestamo_garantia_valor_real,
    ADD COLUMN prestamo_garantia_placa VARCHAR(20) NULL DEFAULT NULL AFTER prestamo_garantia_valor_asignado,
    ADD COLUMN prestamo_garantia_chasis VARCHAR(50) NULL DEFAULT NULL AFTER prestamo_garantia_placa,
    ADD COLUMN prestamo_garantia_anho SMALLINT NULL DEFAULT NULL AFTER prestamo_garantia_chasis,
    ADD COLUMN prestamo_garantia_color VARCHAR(50) NULL DEFAULT NULL AFTER prestamo_garantia_anho;
