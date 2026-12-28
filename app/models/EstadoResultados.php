<?php
/**
 * Estado de Resultados y Gestión de Cartera
 * (Reporte integral de rentabilidad y cobranza para Operaciones, Riesgos y Cobranzas).
 *
 * ESTADO DE RESULTADOS del periodo (base caja: lo que realmente entró y salió):
 *   + Intereses cobrados           (pagos.pago_interes)
 *   + Ventas cobradas              (ventas_pagos: garantías y otros productos)
 *   + Comisiones Yape / Plin       (prestamos.prestamo_comision, descontada al entregar el préstamo)
 *   − Gastos operativos            (gastos_empresa activos)
 *   − Pérdidas de capital          (capital condonado en descuentos y acuerdos de recuperación)
 *   = UTILIDAD (o PÉRDIDA) NETA
 *   El capital cobrado NO es ganancia: es la devolución del dinero prestado (va en el flujo).
 *
 * GESTIÓN DE CARTERA (foto al día de hoy): préstamos vigentes al día, atrasados y en
 * recuperación, clientes morosos, antigüedad de la deuda vencida e índice de morosidad.
 */
class EstadoResultados
{
    private $pdo;
    private $log;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    private function fila($sql, $params)
    {
        try {
            $stm = $this->pdo->prepare($sql);
            $stm->execute($params);
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return null;
        }
    }

    private function filas($sql, $params)
    {
        try {
            $stm = $this->pdo->prepare($sql);
            $stm->execute($params);
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return array();
        }
    }

    public function calcular($desde, $hasta)
    {
        $r = array('desde' => $desde, 'hasta' => $hasta);
        $p = array($desde, $hasta);

        // ── Cobros del periodo (préstamos no anulados) ──
        $c = $this->fila("SELECT COUNT(*) AS n,
                                 COALESCE(SUM(pg.pago_monto), 0)   AS total,
                                 COALESCE(SUM(pg.pago_interes), 0) AS interes,
                                 COALESCE(SUM(pg.pago_capital), 0) AS capital,
                                 COALESCE(SUM(CASE WHEN pg.id_pago_diario IS NULL AND pr.prestamo_estado IN (3,4)
                                                   THEN pg.pago_monto END), 0) AS recuperacion
                          FROM pagos pg
                          INNER JOIN prestamos pr ON pr.id_prestamos = pg.id_prestamo
                          WHERE pg.pago_estado = 1 AND pr.prestamo_estado <> 5
                            AND DATE(pg.pago_fecha) BETWEEN ? AND ?", $p);
        $r['cobros_n']            = (int)($c->n ?? 0);
        $r['cobrado_total']       = floatval($c->total ?? 0);
        $r['interes_cobrado']     = floatval($c->interes ?? 0);
        $r['capital_cobrado']     = floatval($c->capital ?? 0);
        $r['cobrado_recuperacion'] = floatval($c->recuperacion ?? 0);

        // ── Ventas cobradas (garantías y otros productos) ──
        $v = $this->fila("SELECT COALESCE(SUM(vp.venta_pago_monto), 0) AS total
                          FROM ventas_pagos vp
                          WHERE vp.venta_pago_estado = 1 AND DATE(vp.venta_pago_fecha) BETWEEN ? AND ?", $p);
        $r['ventas_cobradas'] = floatval($v->total ?? 0);
        $vg = $this->fila("SELECT COALESCE(SUM(vp.venta_pago_monto), 0) AS total
                           FROM ventas_pagos vp INNER JOIN ventas v ON v.id_venta = vp.id_venta
                           WHERE vp.venta_pago_estado = 1 AND v.id_prestamos IS NOT NULL
                             AND DATE(vp.venta_pago_fecha) BETWEEN ? AND ?", $p);
        $r['ventas_garantias'] = floatval($vg->total ?? 0);
        $r['ventas_otros']     = max(0, $r['ventas_cobradas'] - $r['ventas_garantias']);

        // ── Gastos operativos por categoría ──
        $r['gastos_categorias'] = $this->filas("SELECT c.gasto_empresa_categoria_nombre AS categoria,
                                                       COUNT(*) AS n, SUM(g.gasto_empresa_monto) AS total
                                                FROM gastos_empresa g
                                                INNER JOIN gastos_empresa_categorias c
                                                        ON c.id_gasto_empresa_categoria = g.id_gasto_empresa_categoria
                                                WHERE g.gasto_empresa_estado = 1 AND g.gasto_empresa_fecha BETWEEN ? AND ?
                                                GROUP BY c.gasto_empresa_categoria_nombre
                                                ORDER BY total DESC", $p);
        $r['gastos_total'] = 0;
        foreach ($r['gastos_categorias'] as $g) $r['gastos_total'] += floatval($g->total);

        // ── Ajustes de deuda: descuentos, acuerdos de recuperación e interés por mora ──
        $ajustes = $this->filas("SELECT m.prestamo_movimiento_tipo AS tipo,
                                        COALESCE(SUM(LEAST(m.prestamo_movimiento_capital, 0)), 0)    AS cap_neg,
                                        COALESCE(SUM(LEAST(m.prestamo_movimiento_interes, 0)), 0)    AS int_neg,
                                        COALESCE(SUM(GREATEST(m.prestamo_movimiento_capital, 0)), 0) AS cap_pos,
                                        COALESCE(SUM(GREATEST(m.prestamo_movimiento_interes, 0)), 0) AS int_pos
                                 FROM prestamos_movimientos m
                                 INNER JOIN prestamos pr ON pr.id_prestamos = m.id_prestamos
                                 WHERE pr.prestamo_estado <> 5
                                   AND m.prestamo_movimiento_tipo IN ('descuento', 'acuerdo', 'interes_plazo_vencido')
                                   AND DATE(m.prestamo_movimiento_fecha) BETWEEN ? AND ?
                                 GROUP BY m.prestamo_movimiento_tipo", $p);
        $aj = array();
        foreach ($ajustes as $a) $aj[$a->tipo] = $a;
        $neg = function ($tipo, $campo) use ($aj) { return isset($aj[$tipo]) ? -floatval($aj[$tipo]->$campo) : 0; };
        $pos = function ($tipo, $campo) use ($aj) { return isset($aj[$tipo]) ? floatval($aj[$tipo]->$campo) : 0; };

        $r['capital_condonado_descuentos'] = $neg('descuento', 'cap_neg');
        $r['capital_condonado_acuerdos']   = $neg('acuerdo', 'cap_neg');
        $r['perdida_capital']              = $r['capital_condonado_descuentos'] + $r['capital_condonado_acuerdos'];
        $r['interes_condonado']            = $neg('descuento', 'int_neg') + $neg('acuerdo', 'int_neg');
        $r['recargos_acuerdos']            = $pos('acuerdo', 'cap_pos') + $pos('acuerdo', 'int_pos');
        $r['interes_mora_generado']        = $pos('interes_plazo_vencido', 'int_pos');

        // ── Comisiones Yape / Plin de los préstamos entregados en el periodo ──
        $cm = $this->fila("SELECT COALESCE(SUM(prestamo_comision), 0) AS total
                           FROM prestamos WHERE prestamo_estado <> 5
                             AND DATE(prestamo_fecha_emision) BETWEEN ? AND ?", $p);
        $r['comisiones'] = floatval($cm->total ?? 0);

        // ── Resultado ──
        $r['ingresos_total'] = $r['interes_cobrado'] + $r['ventas_cobradas'] + $r['comisiones'];
        $r['utilidad_neta']  = $r['ingresos_total'] - $r['gastos_total'] - $r['perdida_capital'];
        $r['margen_neto']    = $r['ingresos_total'] > 0 ? $r['utilidad_neta'] / $r['ingresos_total'] * 100 : 0;

        // ── Colocaciones (préstamos otorgados) y anulaciones del periodo ──
        $col = $this->fila("SELECT COUNT(*) AS n, COALESCE(SUM(prestamo_monto), 0) AS capital,
                                   COALESCE(SUM(prestamo_monto_interes), 0) AS interes
                            FROM prestamos WHERE prestamo_estado <> 5
                              AND DATE(prestamo_fecha_emision) BETWEEN ? AND ?", $p);
        $r['colocaciones_n']       = (int)($col->n ?? 0);
        $r['colocaciones_capital'] = floatval($col->capital ?? 0);
        $r['colocaciones_interes'] = floatval($col->interes ?? 0);
        $an = $this->fila("SELECT COUNT(*) AS n, COALESCE(SUM(prestamo_monto), 0) AS capital
                           FROM prestamos WHERE prestamo_estado = 5
                             AND DATE(prestamo_fecha_emision) BETWEEN ? AND ?", $p);
        $r['anulados_n']       = (int)($an->n ?? 0);
        $r['anulados_capital'] = floatval($an->capital ?? 0);

        // ── Flujo de dinero del periodo ──
        $r['flujo_entradas'] = $r['cobrado_total'] + $r['ventas_cobradas'] + $r['comisiones'];
        $r['flujo_salidas']  = $r['colocaciones_capital'] + $r['gastos_total'];
        $r['flujo_neto']     = $r['flujo_entradas'] - $r['flujo_salidas'];

        // ── Efectividad de cobranza: cuotas que vencían en el periodo (hasta hoy) ──
        $cb = $this->fila("SELECT COUNT(*) AS total,
                                  COALESCE(SUM(pd.pago_diario_estado = 0), 0) AS pagadas,
                                  COALESCE(SUM(pd.pago_diario_estado = 1), 0) AS pendientes,
                                  COALESCE(SUM(CASE WHEN pd.pago_diario_estado = 1 THEN pd.pago_diario_monto END), 0) AS monto_pendiente
                           FROM pagos_diarios pd
                           INNER JOIN prestamos pr ON pr.id_prestamos = pd.id_prestamos
                           WHERE pr.prestamo_estado <> 5 AND pd.pago_diario_estado <> 2
                             AND pd.pago_diario_fecha BETWEEN ? AND LEAST(?, CURDATE())", $p);
        $r['cuotas_total']           = (int)($cb->total ?? 0);
        $r['cuotas_pagadas']         = (int)($cb->pagadas ?? 0);
        $r['cuotas_pendientes']      = (int)($cb->pendientes ?? 0);
        $r['cuotas_monto_pendiente'] = floatval($cb->monto_pendiente ?? 0);
        $r['efectividad_cobranza']   = $r['cuotas_total'] > 0 ? $r['cuotas_pagadas'] / $r['cuotas_total'] * 100 : 0;

        $r['cartera'] = $this->cartera();
        return $r;
    }

    /** Foto de la cartera vigente al día de hoy. */
    public function cartera()
    {
        $prestamos = $this->filas("SELECT p.id_prestamos, p.prestamo_estado, p.prestamo_saldo_pagar, p.prestamo_tipo_pago,
                                          c.cliente_estado, c.cliente_dni, c.cliente_nombre, c.cliente_apellido_paterno,
                                          c.cliente_apellido_materno, c.cliente_celular,
                                          (SELECT MIN(pd.pago_diario_fecha) FROM pagos_diarios pd
                                             WHERE pd.id_prestamos = p.id_prestamos AND pd.pago_diario_estado = 1
                                               AND pd.pago_diario_fecha < CURDATE()) AS primera_vencida,
                                          (SELECT COALESCE(SUM(pd.pago_diario_monto), 0) FROM pagos_diarios pd
                                             WHERE pd.id_prestamos = p.id_prestamos AND pd.pago_diario_estado = 1
                                               AND pd.pago_diario_fecha < CURDATE()) AS monto_vencido
                                   FROM prestamos p
                                   INNER JOIN clientes c ON c.id_cliente = p.id_cliente
                                   WHERE p.prestamo_estado IN (1, 3) AND p.prestamo_saldo_pagar > 0", array());

        $grupo = function () { return array('n' => 0, 'saldo' => 0.0, 'vencido' => 0.0); };
        $cart = array(
            'al_dia'       => $grupo(),
            'atrasada'     => $grupo(),
            'recuperacion' => $grupo(),
            'morosos'      => $grupo(),
            'total'        => $grupo(),
            'antiguedad'   => array('1 a 7 días' => $grupo(), '8 a 30 días' => $grupo(),
                                    '31 a 60 días' => $grupo(), 'Más de 60 días' => $grupo()),
            'atrasados'    => array(),
        );
        $hoy = strtotime(date('Y-m-d'));

        foreach ($prestamos as $pr) {
            $saldo   = floatval($pr->prestamo_saldo_pagar);
            $vencido = floatval($pr->monto_vencido);
            $dias    = $pr->primera_vencida ? (int)floor(($hoy - strtotime($pr->primera_vencida)) / 86400) : 0;

            if (intval($pr->prestamo_estado) === 3)  $k = 'recuperacion';
            elseif ($pr->primera_vencida)            $k = 'atrasada';
            else                                     $k = 'al_dia';

            foreach (array($k, 'total') as $g) {
                $cart[$g]['n']++;
                $cart[$g]['saldo']   += $saldo;
                $cart[$g]['vencido'] += $vencido;
            }
            if (intval($pr->cliente_estado) === 0) {
                $cart['morosos']['n']++;
                $cart['morosos']['saldo'] += $saldo;
            }
            if ($dias > 0) {
                $b = $dias <= 7 ? '1 a 7 días' : ($dias <= 30 ? '8 a 30 días' : ($dias <= 60 ? '31 a 60 días' : 'Más de 60 días'));
                $cart['antiguedad'][$b]['n']++;
                $cart['antiguedad'][$b]['saldo']   += $saldo;
                $cart['antiguedad'][$b]['vencido'] += $vencido;
            }
            if ($k !== 'al_dia') {
                $pr->dias_atraso = $dias;
                $pr->situacion   = $k === 'recuperacion' ? 'En recuperación' : 'Atrasado';
                $cart['atrasados'][] = $pr;
            }
        }

        // Índice de morosidad = saldo atrasado + en recuperación / saldo total de la cartera
        $riesgo = $cart['atrasada']['saldo'] + $cart['recuperacion']['saldo'];
        $cart['indice_morosidad'] = $cart['total']['saldo'] > 0 ? $riesgo / $cart['total']['saldo'] * 100 : 0;
        $cart['saldo_en_riesgo']  = $riesgo;

        // Lista para cobranza: los de más días de atraso primero
        usort($cart['atrasados'], function ($a, $b) {
            return $b->dias_atraso <=> $a->dias_atraso ?: floatval($b->prestamo_saldo_pagar) <=> floatval($a->prestamo_saldo_pagar);
        });
        return $cart;
    }
}
