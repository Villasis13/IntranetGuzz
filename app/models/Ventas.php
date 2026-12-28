<?php
class Ventas
{
    private $pdo;
    private $log;
    public function __construct(){
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }
	
    public function listar_ventas_x_mt($mt){
        try {
            $sql = 'SELECT * FROM ventas where venta_mt = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$mt]);
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_ventas_x_id($id){
        try {
            $sql = 'SELECT * FROM ventas where id_venta = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_pagos_ventas($id_v){
        try {
            $sql = 'SELECT sum(venta_pago_monto) as total FROM ventas_pagos where id_venta = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_v]);
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_datos_pagos_ventas($id_v){
        try {
            $sql = 'SELECT vp.*, mp.metodo_pago_nombre FROM ventas_pagos vp
                    LEFT JOIN metodos_pago mp ON mp.id_metodo_pago = vp.venta_pago_metodo
                    WHERE vp.id_venta = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_v]);
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    // Cobros de ventas desde la apertura de caja (para el arqueo)
    public function listar_pagos_desde($fecha_apertura){
        try {
            $sql = 'SELECT vp.*, v.venta_producto, c.cliente_nombre, c.cliente_apellido_paterno, mp.metodo_pago_nombre
                    FROM ventas_pagos vp
                    INNER JOIN ventas v ON v.id_venta = vp.id_venta
                    INNER JOIN clientes c ON c.id_cliente = v.id_cliente
                    LEFT JOIN metodos_pago mp ON mp.id_metodo_pago = vp.venta_pago_metodo
                    WHERE vp.venta_pago_fecha >= ? AND vp.venta_pago_estado = 1 AND vp.venta_pago_monto > 0
                    ORDER BY vp.venta_pago_fecha';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$fecha_apertura]);
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function ventas_pendiente_pago(){
        try {
            $sql = 'SELECT * FROM ventas as v 
         			inner join clientes as c on v.id_cliente = c.id_cliente
         			where v.venta_estado = 2';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function ventas_realizadas(){
        try {
            $sql = 'SELECT * FROM ventas as v 
         			inner join clientes as c on v.id_cliente = c.id_cliente
         			where v.venta_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
}