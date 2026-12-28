<?php
// Gastos generales de la empresa (luz, agua, internet, compras menores...),
// separados de los movimientos de préstamos.
class Gastos
{
    private $pdo;
    private $log;
    public function __construct(){
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    public function listar_categorias(){
        try{
            $sql = 'SELECT * FROM gastos_empresa_categorias
                    WHERE gasto_empresa_categoria_estado = 1
                    ORDER BY gasto_empresa_categoria_orden, gasto_empresa_categoria_nombre';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function existe_categoria($id_categoria){
        try{
            $stm = $this->pdo->prepare('SELECT 1 FROM gastos_empresa_categorias
                                        WHERE id_gasto_empresa_categoria = ? AND gasto_empresa_categoria_estado = 1');
            $stm->execute([$id_categoria]);
            return (bool)$stm->fetchColumn();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return false;
        }
    }

    // Gastos entre dos fechas (del gasto), opcionalmente de una categoría. Incluye los anulados.
    public function listar_gastos($desde, $hasta, $id_categoria = null){
        try{
            $sql = 'SELECT g.*, c.gasto_empresa_categoria_nombre,
                           u.usuario_nickname AS usuario_registro
                    FROM gastos_empresa g
                    INNER JOIN gastos_empresa_categorias c ON c.id_gasto_empresa_categoria = g.id_gasto_empresa_categoria
                    LEFT JOIN usuarios u ON u.id_usuario = g.id_usuario
                    WHERE g.gasto_empresa_fecha BETWEEN ? AND ?';
            $params = [$desde, $hasta];
            if ($id_categoria) {
                $sql .= ' AND g.id_gasto_empresa_categoria = ?';
                $params[] = $id_categoria;
            }
            $sql .= ' ORDER BY g.gasto_empresa_fecha DESC, g.id_gasto_empresa DESC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute($params);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    // Gastos pagados con dinero de una caja (para el arqueo). Incluye anulados para mostrarlos tachados.
    public function listar_gastos_caja($id_caja){
        try{
            $sql = 'SELECT g.*, c.gasto_empresa_categoria_nombre
                    FROM gastos_empresa g
                    INNER JOIN gastos_empresa_categorias c ON c.id_gasto_empresa_categoria = g.id_gasto_empresa_categoria
                    WHERE g.id_caja = ? AND g.gasto_empresa_origen = \'Caja\'
                    ORDER BY g.gasto_empresa_fecha_registro ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_caja]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function listar_gasto($id_gasto){
        try{
            $stm = $this->pdo->prepare('SELECT * FROM gastos_empresa WHERE id_gasto_empresa = ?');
            $stm->execute([$id_gasto]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return null;
        }
    }

    // Registra el gasto. Si sale de Caja, descuenta el monto de la caja abierta en la misma transacción.
    // Devuelve 1 = ok, 2 = error, 3 = saldo insuficiente, 4 = no hay caja abierta.
    public function guardar_gasto($datos){
        try{
            $this->pdo->beginTransaction();
            $datos['id_caja'] = null;

            if ($datos['gasto_empresa_origen'] === 'Caja') {
                $caja = $this->pdo->query('SELECT id_caja, monto_caja, estado_caja FROM caja
                                           ORDER BY id_caja DESC LIMIT 1 FOR UPDATE')->fetch();
                if (!$caja || intval($caja->estado_caja) !== 1) {
                    $this->pdo->rollBack();
                    return 4;
                }
                if (floatval($caja->monto_caja) < floatval($datos['gasto_empresa_monto'])) {
                    $this->pdo->rollBack();
                    return 3;
                }
                $this->pdo->prepare('UPDATE caja SET monto_caja = monto_caja - ? WHERE id_caja = ?')
                    ->execute([$datos['gasto_empresa_monto'], $caja->id_caja]);
                $datos['id_caja'] = $caja->id_caja;
            }

            $columnas = array_keys($datos);
            $sql = 'INSERT INTO gastos_empresa (' . implode(',', $columnas) . ')
                    VALUES (' . implode(',', array_fill(0, count($columnas), '?')) . ')';
            $this->pdo->prepare($sql)->execute(array_values($datos));

            $this->pdo->commit();
            return 1;
        } catch (Throwable $e){
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }

    // Anula el gasto. Si salió de Caja, devuelve el monto a esa caja, siempre que siga abierta.
    // Devuelve 1 = ok, 2 = error, 3 = la caja del gasto ya se cerró, 4 = ya estaba anulado o no existe.
    public function anular_gasto($id_gasto, $motivo, $id_usuario){
        try{
            $this->pdo->beginTransaction();
            $stm = $this->pdo->prepare('SELECT * FROM gastos_empresa WHERE id_gasto_empresa = ? FOR UPDATE');
            $stm->execute([$id_gasto]);
            $gasto = $stm->fetch();
            if (!$gasto || intval($gasto->gasto_empresa_estado) !== 1) {
                $this->pdo->rollBack();
                return 4;
            }

            if ($gasto->gasto_empresa_origen === 'Caja' && $gasto->id_caja) {
                $stm = $this->pdo->prepare('SELECT estado_caja FROM caja WHERE id_caja = ? FOR UPDATE');
                $stm->execute([$gasto->id_caja]);
                $caja = $stm->fetch();
                if (!$caja || intval($caja->estado_caja) !== 1) {
                    $this->pdo->rollBack();
                    return 3;
                }
                $this->pdo->prepare('UPDATE caja SET monto_caja = monto_caja + ? WHERE id_caja = ?')
                    ->execute([$gasto->gasto_empresa_monto, $gasto->id_caja]);
            }

            $this->pdo->prepare('UPDATE gastos_empresa SET gasto_empresa_estado = 0,
                                        gasto_empresa_anulacion_motivo = ?,
                                        gasto_empresa_anulacion_fecha = ?,
                                        id_usuario_anulacion = ?
                                 WHERE id_gasto_empresa = ?')
                ->execute([$motivo, date('Y-m-d H:i:s'), $id_usuario, $id_gasto]);

            $this->pdo->commit();
            return 1;
        } catch (Throwable $e){
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
}
