<?php
require 'app/models/Gastos.php';
require 'app/models/Caja.php';

class GastosController
{
    // De dónde sale el dinero del gasto. Solo 'Caja' afecta el saldo de la caja.
    const ORIGENES = array('Caja', 'Banco / Transferencia', 'Yape / Plin', 'Otro');

    //Variables fijas para cada llamada al controlador
    private $sesion;
    private $encriptar;
    private $log;
    private $validar;
    private $gastos;
    private $caja;
    private $nav;
    public function __construct()
    {
        //Instancias fijas para cada llamada al controlador
        $this->encriptar = new Encriptar();
        $this->log = new Log();
        $this->sesion = new Sesion();
        $this->validar = new Validar();
        $this->gastos = new Gastos();
        $this->caja = new Caja();
    }

    //Vistas
    public function inicio(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));

            // Filtros (POST: las reglas del .htaccess no conservan el query string). Por defecto, el mes actual
            $desde = $this->fecha_valida($_POST['desde'] ?? '') ?: date('Y-m-01');
            $hasta = $this->fecha_valida($_POST['hasta'] ?? '') ?: date('Y-m-t');
            if ($desde > $hasta) {
                list($desde, $hasta) = array($hasta, $desde);
            }
            $id_categoria_filtro = (int)($_POST['categoria'] ?? 0);

            $categorias = $this->gastos->listar_categorias();
            $gastos = $this->gastos->listar_gastos($desde, $hasta, $id_categoria_filtro ?: null);
            $origenes = self::ORIGENES;

            // Totales del periodo (sin anulados)
            $total_periodo = 0;
            $total_caja = 0;
            $cantidad_gastos = 0;
            $totales_categoria = array();
            foreach ($gastos as $g) {
                if (intval($g->gasto_empresa_estado) !== 1) continue;
                $monto = floatval($g->gasto_empresa_monto);
                $total_periodo += $monto;
                $cantidad_gastos++;
                if ($g->gasto_empresa_origen === 'Caja') $total_caja += $monto;
                $cat = $g->gasto_empresa_categoria_nombre;
                $totales_categoria[$cat] = ($totales_categoria[$cat] ?? 0) + $monto;
            }
            arsort($totales_categoria);

            $ultima_caja = $this->caja->listar_ultima_caja();
            $caja_abierta = $ultima_caja && intval($ultima_caja->estado_caja) === 1;
            $saldo_caja = $caja_abierta ? floatval($ultima_caja->monto_caja) : 0;

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'gastos/inicio.php';
            require _VIEW_PATH_ . 'footer.php';
        }
        catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }

    //Funciones
    // Códigos: 1 ok, 2 error, 3 saldo de caja insuficiente, 4 caja cerrada, 6 datos inválidos
    public function guardar_gasto(){
        $result = 2;
        $message = 'OK';
        try{
            $id_categoria = (int)($_POST['id_gasto_empresa_categoria'] ?? 0);
            $descripcion  = trim($_POST['gasto_empresa_descripcion'] ?? '');
            $monto        = $_POST['gasto_empresa_monto'] ?? '';
            $fecha        = $this->fecha_valida($_POST['gasto_empresa_fecha'] ?? '');
            $origen       = $_POST['gasto_empresa_origen'] ?? '';
            $comprobante  = trim($_POST['gasto_empresa_comprobante'] ?? '');

            $ok_data = $this->gastos->existe_categoria($id_categoria)
                && $descripcion !== ''
                && is_numeric($monto) && round((float)$monto, 2) > 0
                && $fecha && $fecha <= date('Y-m-d')
                && in_array($origen, self::ORIGENES, true);

            if ($ok_data) {
                $result = $this->gastos->guardar_gasto(array(
                    'id_gasto_empresa_categoria'   => $id_categoria,
                    'gasto_empresa_descripcion'    => mb_substr($descripcion, 0, 255),
                    'gasto_empresa_monto'          => round((float)$monto, 2),
                    'gasto_empresa_fecha'          => $fecha,
                    'gasto_empresa_origen'         => $origen,
                    'gasto_empresa_comprobante'    => $comprobante !== '' ? mb_substr($comprobante, 0, 60) : null,
                    'id_usuario'                   => $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_),
                    'gasto_empresa_fecha_registro' => date('Y-m-d H:i:s'),
                    'gasto_empresa_estado'         => 1,
                ));
            } else {
                $result = 6;
                $message = "Integridad de datos fallida. Algún parametro se está enviando mal";
            }
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }

    // Códigos: 1 ok, 2 error, 3 la caja del gasto ya está cerrada, 4 ya anulado, 6 sin motivo
    public function anular_gasto(){
        $result = 2;
        $message = 'OK';
        try{
            $motivo = trim($_POST['motivo'] ?? '');
            if ($motivo === '') {
                $result = 6;
            } else {
                $result = $this->gastos->anular_gasto(
                    (int)($_POST['id_gasto_empresa'] ?? 0),
                    mb_substr($motivo, 0, 255),
                    $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_)
                );
            }
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }

    // Devuelve la fecha (Y-m-d) si es válida; si no, false
    private function fecha_valida($fecha){
        $d = DateTime::createFromFormat('Y-m-d', (string)$fecha);
        return ($d && $d->format('Y-m-d') === $fecha) ? $fecha : false;
    }
}
