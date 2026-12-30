<?php
/**
 * De dónde sale (préstamos) o a dónde entra (ventas) el dinero: método, cuenta y N° de operación,
 * y la comisión que se descuenta al entregar un préstamo por Yape o Plin.
 *
 * La comisión reduce lo que recibe el cliente, no su deuda, y es ingreso de la empresa:
 * préstamo de 300 por Yape → recibe 299, comisión 1, debe 300 + interés.
 */
class OrigenDinero
{
    /** Métodos que cobran comisión al entregar un préstamo. */
    const CON_COMISION = array('yape', 'plin');

    private $pdo;
    private $log;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    public function metodos()
    {
        try {
            return $this->pdo->query("SELECT * FROM metodos_pago
                                      ORDER BY metodo_pago_nombre <> 'Efectivo', metodo_pago_nombre")->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return array();
        }
    }

    /** Cuentas ya usadas en cobros, préstamos y ventas, para sugerirlas y no escribirlas distinto cada vez. */
    public function cuentas()
    {
        try {
            return $this->pdo->query("SELECT cuenta FROM (
                                          SELECT TRIM(pago_cuenta_receptora) AS cuenta FROM pagos
                                          UNION ALL SELECT TRIM(prestamo_desembolso_cuenta) FROM prestamos
                                          UNION ALL SELECT TRIM(venta_pago_cuenta) FROM ventas_pagos
                                      ) c WHERE cuenta IS NOT NULL AND cuenta <> ''
                                      GROUP BY cuenta ORDER BY COUNT(*) DESC, cuenta LIMIT 50")->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return array();
        }
    }

    /** Tarifas de la comisión (sistema_parametros). */
    public function tarifas()
    {
        $t = array('tope' => 500.0, 'hasta_tope' => 1.0, 'sobre_tope' => 2.0);
        try {
            $filas = $this->pdo->query("SELECT sistema_parametro_clave, sistema_parametro_valor FROM sistema_parametros
                                        WHERE sistema_parametro_clave LIKE 'comision_digital_%'")->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($t as $k => $v) {
                if (isset($filas['comision_digital_' . $k]) && is_numeric($filas['comision_digital_' . $k])) {
                    $t[$k] = max(0, floatval($filas['comision_digital_' . $k]));
                }
            }
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
        return $t;
    }

    /**
     * Comisión por entregar $monto con ese método. La tarifa debe coincidir con js/origen_dinero.js.
     * @param mixed $manual comisión digitada por el usuario (0 = sin comisión); vacía = se aplica la tarifa
     * @return float|null null si la comisión digitada no es válida (negativa, o no menor al monto)
     */
    public function comision($metodo_nombre, $monto, $manual = null)
    {
        if (!in_array(mb_strtolower(trim((string)$metodo_nombre), 'UTF-8'), self::CON_COMISION, true)) return 0.0;
        if ($manual !== null && trim((string)$manual) !== '') {
            if (!is_numeric($manual)) return null;
            $manual = round(floatval($manual), 2);
            return $manual >= 0 && $manual < floatval($monto) ? $manual : null;
        }
        $t = $this->tarifas();
        return floatval($monto) > $t['tope'] ? $t['sobre_tope'] : $t['hasta_tope'];
    }

    /**
     * Lee origen_metodo / origen_cuenta / origen_operacion del formulario.
     * @return object|null null si el método no es válido o falta la cuenta siendo obligatoria
     */
    public function leer($post, $cuenta_obligatoria)
    {
        $elegido = null;
        foreach ($this->metodos() as $m) {
            if (intval($m->id_metodo_pago) === (int)($post['origen_metodo'] ?? 0)) $elegido = $m;
        }
        if (!$elegido) return null;

        $efectivo  = mb_strtolower(trim($elegido->metodo_pago_nombre), 'UTF-8') === 'efectivo';
        $cuenta    = $efectivo ? '' : mb_substr(trim((string)($post['origen_cuenta'] ?? '')), 0, 120);
        $operacion = $efectivo ? '' : mb_substr(trim((string)($post['origen_operacion'] ?? '')), 0, 100);
        if ($cuenta_obligatoria && !$efectivo && $cuenta === '') return null;

        return (object)array(
            'id_metodo' => (int)$elegido->id_metodo_pago,
            'nombre'    => $elegido->metodo_pago_nombre,
            'cuenta'    => $cuenta !== '' ? $cuenta : null,
            'operacion' => $operacion !== '' ? $operacion : null,
        );
    }
}
