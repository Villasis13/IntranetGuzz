-- Verifica si las migraciones 2026-08-19 a 2026-12-07 están aplicadas. SOLO LECTURA: no modifica nada.
-- Seleccione la base de datos del sistema en phpMyAdmin, pegue todo en la pestaña "SQL" y ejecute.
-- Lo que falta sale primero, marcado como FALTA. Si no hay ninguna fila FALTA, la estructura está completa.
SELECT v.estado, v.migracion, v.tipo, v.elemento
FROM (
SELECT r.migracion, r.tipo, CONCAT_WS(' / ', r.a, NULLIF(r.b, ''), NULLIF(r.c, '')) AS elemento,
    CASE WHEN (CASE r.tipo
        WHEN 'columna' THEN (SELECT COUNT(*) FROM information_schema.COLUMNS i
            WHERE i.TABLE_SCHEMA = DATABASE() AND CONVERT(i.TABLE_NAME USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(r.a USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(i.COLUMN_NAME USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(r.b USING utf8mb4) COLLATE utf8mb4_general_ci)
        WHEN 'tabla' THEN (SELECT COUNT(*) FROM information_schema.TABLES i
            WHERE i.TABLE_SCHEMA = DATABASE() AND CONVERT(i.TABLE_NAME USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(r.a USING utf8mb4) COLLATE utf8mb4_general_ci)
        WHEN 'opcion' THEN (SELECT COUNT(*) FROM opciones o INNER JOIN menus m ON m.id_menu = o.id_menu
            WHERE CONVERT(m.menu_controlador USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(r.a USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(o.opcion_funcion USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(r.b USING utf8mb4) COLLATE utf8mb4_general_ci)
        WHEN 'permiso' THEN (SELECT COUNT(*) FROM permisos p INNER JOIN opciones o ON o.id_opcion = p.id_opcion
            INNER JOIN menus m ON m.id_menu = o.id_menu
            WHERE CONVERT(m.menu_controlador USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(r.a USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(o.opcion_funcion USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(r.b USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(p.permiso_accion USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(r.c USING utf8mb4) COLLATE utf8mb4_general_ci)
    END) > 0 THEN 'OK' ELSE 'FALTA' END AS estado
FROM (
    SELECT '2026-08-19' AS migracion, 'columna' AS tipo, 'pagos' AS a, 'pago_cuenta_receptora' AS b, '' AS c UNION ALL
    SELECT '2026-10-06', 'columna', 'pagos', 'pago_capital', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'pagos', 'pago_interes', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_capital_pendiente', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_interes_pendiente', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_fecha_recuperacion', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_garantia_tipo', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_garantia_nombre', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_garantia_descripcion', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_garantia_estado', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_garantia_valor_real', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_garantia_valor_asignado', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_garantia_placa', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_garantia_chasis', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_garantia_anho', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'prestamos', 'prestamo_garantia_color', '' UNION ALL
    SELECT '2026-11-30', 'columna', 'prestamos', 'prestamo_plazo_dias', '' UNION ALL
    SELECT '2026-11-30', 'columna', 'prestamos', 'prestamo_garantia_venta_habilitada', '' UNION ALL
    SELECT '2026-11-30', 'columna', 'prestamos', 'prestamo_garantia_vendida', '' UNION ALL
    SELECT '2026-10-06', 'columna', 'pagos_diarios', 'id_prestamo_renovacion', '' UNION ALL
    SELECT '2026-11-30', 'columna', 'ventas', 'id_prestamos', '' UNION ALL
    SELECT '2026-12-07', 'columna', 'clientes', 'cliente_celular3', '' UNION ALL
    SELECT '2026-12-07', 'columna', 'clientes_historial_cambios', 'cliente_celular3', '' UNION ALL
    SELECT '2026-12-28', 'columna', 'prestamos', 'prestamo_desembolso_metodo', '' UNION ALL
    SELECT '2026-12-28', 'columna', 'prestamos', 'prestamo_desembolso_cuenta', '' UNION ALL
    SELECT '2026-12-28', 'columna', 'prestamos', 'prestamo_desembolso_operacion', '' UNION ALL
    SELECT '2026-12-28', 'columna', 'prestamos', 'prestamo_comision', '' UNION ALL
    SELECT '2026-12-28', 'columna', 'ventas_pagos', 'venta_pago_metodo', '' UNION ALL
    SELECT '2026-12-28', 'columna', 'ventas_pagos', 'venta_pago_cuenta', '' UNION ALL
    SELECT '2026-12-28', 'columna', 'ventas_pagos', 'venta_pago_operacion', '' UNION ALL
    SELECT '2026-10-06', 'tabla', 'prestamos_movimientos', '', '' UNION ALL
    SELECT '2026-10-06', 'tabla', 'clientes_documentos', '', '' UNION ALL
    SELECT '2026-10-06', 'tabla', 'gastos_empresa_categorias', '', '' UNION ALL
    SELECT '2026-10-06', 'tabla', 'gastos_empresa', '', '' UNION ALL
    SELECT '2026-10-06', 'tabla', 'sistema_parametros', '', '' UNION ALL
    SELECT '2026-10-06', 'tabla', 'prestamos_renovaciones', '', '' UNION ALL
    SELECT '2026-10-06', 'tabla', 'prestamos_acuerdos', '', '' UNION ALL
    SELECT '2026-11-30', 'tabla', 'adjuntos', '', '' UNION ALL
    SELECT '2026-08-19', 'opcion', 'Cobros', 'generar_constancia', '' UNION ALL
    SELECT '2026-10-06', 'opcion', 'Clientes', 'ver_documento', '' UNION ALL
    SELECT '2026-10-06', 'opcion', 'Gastos', 'inicio', '' UNION ALL
    SELECT '2026-10-06', 'opcion', 'Prestamos', 'recuperacion', '' UNION ALL
    SELECT '2026-11-30', 'opcion', 'Prestamos', 'ver_adjunto', '' UNION ALL
    SELECT '2026-11-30', 'opcion', 'Ventas', 'reporte_ventas', '' UNION ALL
    SELECT '2026-11-30', 'opcion', 'Reporte', 'estado_resultados', '' UNION ALL
    SELECT '2026-11-30', 'opcion', 'Reporte', 'estado_resultados_pdf', '' UNION ALL
    SELECT '2026-10-06', 'permiso', 'Clientes', 'inicio', 'eliminar_documento_cliente' UNION ALL
    SELECT '2026-10-06', 'permiso', 'Clientes', 'inicio', 'resumen_comportamiento_cliente' UNION ALL
    SELECT '2026-10-06', 'permiso', 'Gastos', 'inicio', 'guardar_gasto' UNION ALL
    SELECT '2026-10-06', 'permiso', 'Gastos', 'inicio', 'anular_gasto' UNION ALL
    SELECT '2026-10-06', 'permiso', 'Prestamos', 'recuperacion', 'guardar_acuerdo_recuperacion' UNION ALL
    SELECT '2026-10-06', 'permiso', 'Prestamos', 'recuperacion', 'guardar_abono_recuperacion' UNION ALL
    SELECT '2026-10-06', 'permiso', 'Prestamos', 'recuperacion', 'pasar_a_recuperacion' UNION ALL
    SELECT '2026-11-30', 'permiso', 'Prestamos', 'prestamos', 'editar_garantia_garante' UNION ALL
    SELECT '2026-11-30', 'permiso', 'Prestamos', 'prestamos', 'habilitar_venta_garantia' UNION ALL
    SELECT '2026-11-30', 'permiso', 'Prestamos', 'prestamos', 'fotos_garantia' UNION ALL
    SELECT '2026-11-30', 'permiso', 'Prestamos', 'prestamos', 'eliminar_foto_garantia'
) r
) v
ORDER BY v.estado = 'OK', v.migracion, v.tipo, v.elemento;
