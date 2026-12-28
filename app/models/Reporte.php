<?php
class Reporte
{
    private $pdo;
    private $log;
    public function __construct(){
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    public function reporte_hoy($dia){
        try{
            $sql = 'SELECT p.*, pr.*, cl.*, u.usuario_nickname,
                        COALESCE(pg.pago_diario_fecha, DATE(p.pago_fecha)) AS pago_diario_fecha,
                        COALESCE(p.pago_monto + COALESCE(p.pago_descuento_monto, 0), pg.pago_diario_monto, p.pago_monto) AS pago_diario_monto,
                        mp.metodo_pago_nombre,
                        CASE WHEN p.id_pago_diario IS NULL THEN "Amortización" ELSE "Cuota" END AS tipo_pago
                    FROM pagos p
                    INNER JOIN prestamos    pr ON p.id_prestamo  = pr.id_prestamos
                    INNER JOIN clientes     cl ON pr.id_cliente  = cl.id_cliente
                    INNER JOIN usuarios     u  ON p.id_usuario   = u.id_usuario
                    LEFT  JOIN pagos_diarios pg ON p.id_pago_diario = pg.id_pago_diario
                    LEFT  JOIN metodos_pago  mp ON p.pago_metodo    = mp.id_metodo_pago
                    WHERE DATE(p.pago_fecha) = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$dia]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function reporte_hoy_egresos($dia){
        try{
            $sql = 'select pr.*, pr.prestamo_fecha_emision as prestamo_fecha, cl.cliente_nombre, cl.cliente_apellido_paterno, u.usuario_nickname,
                       mp.metodo_pago_nombre as desembolso_metodo_nombre
                from prestamos pr 
                left join metodos_pago mp on mp.id_metodo_pago = pr.prestamo_desembolso_metodo
                inner join clientes cl on pr.id_cliente=cl.id_cliente
                inner join usuarios u  on u.id_usuario=pr.id_usuario
                where date(pr.prestamo_fecha_emision) = ? ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$dia]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function reporte_mes($mes){
        try{
            $sql = 'SELECT p.*, pr.*, cl.*, u.usuario_nickname,
                        COALESCE(pg.pago_diario_fecha, DATE(p.pago_fecha)) AS pago_diario_fecha,
                        COALESCE(p.pago_monto + COALESCE(p.pago_descuento_monto, 0), pg.pago_diario_monto, p.pago_monto) AS pago_diario_monto,
                        mp.metodo_pago_nombre,
                        CASE WHEN p.id_pago_diario IS NULL THEN "Amortización" ELSE "Cuota" END AS tipo_pago
                    FROM pagos p
                    INNER JOIN prestamos     pr ON p.id_prestamo   = pr.id_prestamos
                    INNER JOIN clientes      cl ON pr.id_cliente   = cl.id_cliente
                    INNER JOIN usuarios      u  ON p.id_usuario    = u.id_usuario
                    LEFT  JOIN pagos_diarios pg ON p.id_pago_diario = pg.id_pago_diario
                    LEFT  JOIN metodos_pago  mp ON p.pago_metodo    = mp.id_metodo_pago
                    WHERE MONTH(p.pago_fecha) = ? AND YEAR(p.pago_fecha) = ?';
            // Mes del año en curso (igual que las cajas y los gastos del reporte mensual)
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$mes, date('Y')]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function reporte_mes_egresos($mes){
        try{
            $sql = 'select pr.*, pr.prestamo_fecha_emision as prestamo_fecha, cl.cliente_nombre, cl.cliente_apellido_paterno, u.usuario_nickname,
                       mp.metodo_pago_nombre as desembolso_metodo_nombre
                from prestamos pr 
                left join metodos_pago mp on mp.id_metodo_pago = pr.prestamo_desembolso_metodo
                inner join clientes cl on pr.id_cliente=cl.id_cliente
                inner join usuarios u on pr.id_usuario=u.id_usuario
                where month(pr.prestamo_fecha_emision) = ? and year(pr.prestamo_fecha_emision) = ? ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$mes, date('Y')]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function reporte_fechas($inicio,$fin){
        try{
            $sql = 'SELECT p.*, pr.*, cl.*, u.usuario_nickname,
                        COALESCE(pg.pago_diario_fecha, DATE(p.pago_fecha)) AS pago_diario_fecha,
                        COALESCE(p.pago_monto + COALESCE(p.pago_descuento_monto, 0), pg.pago_diario_monto, p.pago_monto) AS pago_diario_monto,
                        mp.metodo_pago_nombre,
                        CASE WHEN p.id_pago_diario IS NULL THEN "Amortización" ELSE "Cuota" END AS tipo_pago
                    FROM pagos p
                    INNER JOIN prestamos     pr ON p.id_prestamo    = pr.id_prestamos
                    INNER JOIN clientes      cl ON pr.id_cliente    = cl.id_cliente
                    INNER JOIN usuarios      u  ON p.id_usuario     = u.id_usuario
                    LEFT  JOIN pagos_diarios pg ON p.id_pago_diario = pg.id_pago_diario
                    LEFT  JOIN metodos_pago  mp ON p.pago_metodo    = mp.id_metodo_pago
                    WHERE DATE(p.pago_fecha) BETWEEN ? AND ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$inicio,$fin]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function reporte_fechas_egresos($inicio, $fin){
        try{
            // Añadimos el alias as prestamo_fecha para no romper las vistas
            $sql = 'select pr.*, pr.prestamo_fecha_emision as prestamo_fecha, cl.cliente_nombre, cl.cliente_apellido_paterno, u.usuario_nickname,
                       mp.metodo_pago_nombre as desembolso_metodo_nombre
                from prestamos pr 
                left join metodos_pago mp on mp.id_metodo_pago = pr.prestamo_desembolso_metodo
                inner join clientes cl on pr.id_cliente=cl.id_cliente
                inner join usuarios u on pr.id_usuario=u.id_usuario
                where date(pr.prestamo_fecha_emision) between ? and ? ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$inicio, $fin]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    // Cajas abiertas en el rango, con su apertura, saldo de cierre (monto_caja) y movimientos manuales
    // Tipo 1 = Ingreso manual de dinero, Tipo 3 = Devolución por anulación de préstamo
    public function reporte_cajas($inicio, $fin){
        try{
            $sql = 'SELECT c.*,
                        COALESCE(SUM(CASE WHEN cm.caja_movimiento_tipo = 1 THEN cm.caja_movimiento_monto END), 0) AS total_ingresos_manuales,
                        COALESCE(SUM(CASE WHEN cm.caja_movimiento_tipo = 3 THEN cm.caja_movimiento_monto END), 0) AS total_anulaciones
                    FROM caja c
                    LEFT JOIN caja_movimientos cm ON cm.id_caja = c.id_caja
                    WHERE DATE(c.fecha_caja) BETWEEN ? AND ?
                    GROUP BY c.id_caja
                    ORDER BY c.fecha_caja ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$inicio, $fin]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

}