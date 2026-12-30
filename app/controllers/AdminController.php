<?php
require 'app/models/Caja.php';
require 'app/models/Prestamos.php';
require 'app/models/Cobros.php';
require 'app/models/Clientes.php';
class AdminController{
    private $sesion;
    private $encriptar;
    private $log;
    private $validar;
    private $caja;
    private $prestamos;
    private $cobros;
    private $clientes;
    public function __construct()
    {
        //Instancias fijas para cada llamada al controlador
        $this->encriptar = new Encriptar();
        $this->log = new Log();
		$this->validar = new Validar();
        $this->sesion = new Sesion();
        $this->caja = new Caja();
        $this->caja = new Caja();
        $this->prestamos = new Prestamos();
        $this->cobros = new Cobros();
        $this->clientes = new Clientes();
    }
    public function inicio(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            // Aplica el interés de los préstamos cuyo plazo venció con saldo (una vez por periodo)
            // (y pasa a recuperación los que llevan 4 meses sin pagar)
            $this->cobros->aplicar_intereses_vencidos();
            $avisos_recuperacion = $this->cobros->avisos_recuperacion();
            $num_clientes = $this->nav->num_clientes();

            $fecha = date("Y-m-d");
            $estado_caja = $this->caja->traer_estado_caja();

            // 1. PRÉSTAMOS Y EGRESOS (Todo en una sola consulta)
            $datos_prestamos = $this->prestamos->prestamos_hoy($fecha);

            // Separamos los datos para enviarlos a la vista de forma sencilla
            $cantidad_prestamos_hoy = $datos_prestamos->cantidad;
            $egresos_hoy            = $datos_prestamos->total;

            // 2. INGRESOS (Cobros)
            $ingresos_hoy      = $this->cobros->prestamos_hoy($fecha)->total;
            $amortizaciones_hoy = $this->cobros->amortizaciones_hoy($fecha)->total;

            $actualizar_clientes = $this->clientes->listar_clientes_actualizar();
            // Dos cuadros: lo que toca cobrar (atrasado, hoy o en los próximos días) y los que están al día
            $proximos_cobros = array();
            $cobros_al_dia   = array();
            foreach ($this->cobros->listar_proximos_cobros() as $cobro) {
                if (Cobros::esta_al_dia($cobro)) $cobros_al_dia[] = $cobro;
                else $proximos_cobros[] = $cobro;
            }


            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'admin/inicio.php';
            require _VIEW_PATH_ . 'footer.php';

        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }

    public function cambiar_estado()
    {
        $result = 2;
        $message = 'OK';
        try {
            $prestamo=$_POST['id_prestamo'];
            if (!empty($prestamo)){
                $result=$this->cobros->cambiar_estado_antiguo($prestamo);
            } else {
                $result = 2;
            }

        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }

    public function documentos(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'admin/documentos.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }
    public function reportes(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'admin/reportes.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }
    public function finalizar_sesion(){
        $this->sesion->finalizar_sesion();
    }
}

