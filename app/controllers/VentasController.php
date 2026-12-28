<?php
require 'app/models/Ventas.php';
require 'app/models/Usuario.php';
require 'app/models/Rol.php';
require 'app/models/Archivo.php';
require 'app/models/Builder.php';
require 'app/models/Caja.php';
require 'app/models/Clientes.php';
require_once 'app/models/Prestamos.php';
require_once 'app/models/PdfFirma.php';
require_once 'app/models/OrigenDinero.php';
require_once 'app/models/DesgloseMetodos.php';
require_once 'app/view/pdf/fpdf/fpdf.php';
class VentasController
{
    private $usuario;
    private $clientes;
    private $prestamos;
    private $rol;
    private $archivo;
    //Variables fijas para cada llamada al controlador
    private $sesion;
    private $encriptar;
    private $log;
    private $validar;
    private $ventas;
    private $builder;
    private $caja;
    private $origen;
    public function __construct()
    {
        //Instancias especificas del controlador
        $this->usuario = new Usuario();
        $this->rol = new Rol();
        $this->archivo = new Archivo();
        //Instancias fijas para cada llamada al controlador
        $this->encriptar = new Encriptar();
        $this->log = new Log();
        $this->sesion = new Sesion();
        $this->validar = new Validar();
        $this->ventas = new Ventas();
        $this->builder = new Builder();
        $this->caja = new Caja();
        $this->clientes = new Clientes();
        $this->prestamos = new Prestamos();
        $this->origen = new OrigenDinero();
    }
    public function inicio(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
			$listar_estado_caja = $this->caja->traer_estado_caja()->estado_caja;
			if($listar_estado_caja == 1){
				if($_POST['dni_post']){
					$data_cliente = $this->clientes->listar_x_dni($_POST['dni_post']);
				}
			}
			
			// Solo garantías habilitadas, no vendidas y con el cliente atrasado
			$garantias_vendibles = $this->prestamos->listar_garantias_vendibles();
			// Stock de garantías en custodia (préstamos vigentes con garantía no vendida)
			$stock_garantias = $this->prestamos->listar_stock_garantias();
			$ventas_pendiente_pago = $this->ventas->ventas_pendiente_pago();
			$ventas_realizadas = $this->ventas->ventas_realizadas();
			$metodos_origen = $this->origen->metodos();
			$cuentas_origen = $this->origen->cuentas();
			$es_desembolso  = false;
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'ventas/inicio.php';
            require _VIEW_PATH_ . 'footer.php';
        }
        catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }
    // PDF con las ventas pendientes de pago y las ventas pagadas, con firma del responsable
    public function reporte_ventas(){
        try{
            date_default_timezone_set('America/Lima');
            $secciones = array(
                'Ventas pendientes de pago' => $this->ventas->ventas_pendiente_pago(),
                'Ventas pagadas'            => $this->ventas->ventas_realizadas(),
            );

            $pdf = new FPDF();
            $pdf->AliasNbPages();
            $pdf->AddPage();
            $pdf->SetMargins(10, 10, 10);
            $pdf->SetFont('Arial', 'B', 13);
            $pdf->Cell(190, 7, 'REPORTE DE VENTAS', 0, 1, 'C');
            $pdf->SetFont('Arial', '', 9);
            $pdf->Cell(190, 5, 'Inversiones y Multiservicios GUZZ', 0, 1, 'C');
            $pdf->Cell(190, 5, 'Generado el ' . date('d/m/Y H:i:s'), 0, 1, 'C');
            $pdf->Ln(4);

            $total_general = 0; $pagado_general = 0;
            foreach ($secciones as $titulo => $ventas) {
                $pdf->SetFillColor(200, 200, 200);
                $pdf->SetFont('Arial', 'B', 9);
                $pdf->Cell(190, 6, $titulo, 1, 1, 'L', true);
                $pdf->SetFillColor(232, 232, 232);
                $pdf->SetFont('Arial', 'B', 7);
                $pdf->Cell(8,  5, '#', 1, 0, 'C', true);
                $pdf->Cell(24, 5, 'Fecha', 1, 0, 'C', true);
                $pdf->Cell(44, 5, 'Cliente', 1, 0, 'C', true);
                $pdf->Cell(54, 5, 'Producto', 1, 0, 'C', true);
                $pdf->Cell(20, 5, 'Precio', 1, 0, 'C', true);
                $pdf->Cell(20, 5, 'Pagado', 1, 0, 'C', true);
                $pdf->Cell(20, 5, 'Saldo', 1, 1, 'C', true);
                $pdf->SetFont('Arial', '', 7);

                $t_precio = 0; $t_pagado = 0; $n = 1;
                foreach ((array)$ventas as $v) {
                    $pagos  = $this->ventas->listar_pagos_ventas($v->id_venta);
                    $pagado = floatval($pagos->total ?? 0);
                    $precio = floatval($v->venta_precio);
                    $t_precio += $precio; $t_pagado += $pagado;
                    $pdf->Cell(8,  5, $n++, 1, 0, 'C');
                    $pdf->Cell(24, 5, date('d/m/Y H:i', strtotime($v->venta_fecha)), 1, 0, 'C');
                    $pdf->Cell(44, 5, mb_strimwidth($v->cliente_nombre . ' ' . $v->cliente_apellido_paterno, 0, 28, '...'), 1, 0, 'L');
                    $pdf->Cell(54, 5, mb_strimwidth((string)$v->venta_producto, 0, 38, '...'), 1, 0, 'L');
                    $pdf->Cell(20, 5, 'S/ ' . number_format($precio, 2), 1, 0, 'R');
                    $pdf->Cell(20, 5, 'S/ ' . number_format($pagado, 2), 1, 0, 'R');
                    $pdf->Cell(20, 5, 'S/ ' . number_format($precio - $pagado, 2), 1, 1, 'R');
                }
                if (empty($ventas)) {
                    $pdf->Cell(190, 5, 'Sin registros.', 1, 1, 'C');
                } else {
                    $pdf->SetFont('Arial', 'B', 7);
                    $pdf->SetFillColor(240, 240, 240);
                    $pdf->Cell(130, 5, 'Totales:', 1, 0, 'R', true);
                    $pdf->Cell(20, 5, 'S/ ' . number_format($t_precio, 2), 1, 0, 'R', true);
                    $pdf->Cell(20, 5, 'S/ ' . number_format($t_pagado, 2), 1, 0, 'R', true);
                    $pdf->Cell(20, 5, 'S/ ' . number_format($t_precio - $t_pagado, 2), 1, 1, 'R', true);
                }
                $total_general += $t_precio; $pagado_general += $t_pagado;
                $pdf->Ln(4);
            }

            $pdf->SetFont('Arial', 'B', 9);
            $pdf->SetFillColor(232, 232, 232);
            $pdf->Cell(150, 6, 'Total vendido:', 1, 0, 'R', true);
            $pdf->Cell(40,  6, 'S/ ' . number_format($total_general, 2), 1, 1, 'R', true);
            $pdf->Cell(150, 6, 'Total cobrado:', 1, 0, 'R', true);
            $pdf->Cell(40,  6, 'S/ ' . number_format($pagado_general, 2), 1, 1, 'R', true);
            $pdf->Cell(150, 6, 'Saldo por cobrar:', 1, 0, 'R', true);
            $pdf->Cell(40,  6, 'S/ ' . number_format($total_general - $pagado_general, 2), 1, 1, 'R', true);

            PdfFirma::bloque($pdf, 190, 'Responsable del reporte de ventas');
            $pdf->Output('I', 'Reporte_Ventas_' . date('Ymd_His') . '.pdf');
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo 'No se pudo generar el reporte de ventas.';
        }
    }

    public function pagar_venta(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
			$id_venta = $_GET['id'];
			$monto_total = $this->ventas->listar_ventas_x_id($id_venta);
			$pagos_realizados = $this->ventas->listar_pagos_ventas($id_venta);
			$metodos_origen = $this->origen->metodos();
			$cuentas_origen = $this->origen->cuentas();
			$es_desembolso  = false;
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'ventas/pagar_venta.php';
            require _VIEW_PATH_ . 'footer.php';
        }
        catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }
    public function pagos_venta(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
			$id_venta = $_GET['id'];
			$pagos_realizados = $this->ventas->listar_pagos_ventas($id_venta)->total;
			$pagos_realizados_venta = $this->ventas->listar_datos_pagos_ventas($id_venta);
			
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'ventas/pagos_venta.php';
            require _VIEW_PATH_ . 'footer.php';
        }
        catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }

	public function guardar_realizar_venta(){
		try{
			$ok_data = true;
			$result = 2;
			$message = 'OK';

			// Venta de una garantía de préstamo: se vuelve a validar en el servidor
			$id_prestamo_garantia = (int)($_POST['id_prestamos'] ?? 0);
			if ($id_prestamo_garantia > 0) {
				$pg = $this->prestamos->info_venta_garantia($id_prestamo_garantia);
				if (!$pg || trim((string)$pg->prestamo_garantia) === '') {
					$ok_data = false; $result = 2;
				} elseif (intval($pg->prestamo_garantia_vendida) === 1) {
					$ok_data = false; $result = 6; // ya vendida
				} elseif (intval($pg->prestamo_garantia_venta_habilitada) !== 1) {
					$ok_data = false; $result = 4; // no habilitada
				} elseif (empty($pg->garantia_en_mora)) {
					$ok_data = false; $result = 5; // el cliente está pagando al día
				}
			}

			// Cómo pagó el cliente (efectivo, Yape, Plin, transferencia)
			$origen = $this->origen->leer($_POST, false);
			if ($ok_data && !$origen) {
				$ok_data = false; $result = 7;
			}

			if(!$ok_data){
				// $result ya indica el motivo
			} elseif($_POST['venta_pago'] <= $_POST['venta_precio']){
				if($ok_data){
					$fecha_venta = date('Y-m-d H:i:s');
					$mt_venta = microtime(true);
					if($_POST['venta_pago'] < $_POST['venta_precio']){
						//estado 2 porque falta pagar
						$estado_venta = 2;
					}else if($_POST['venta_pago'] == $_POST['venta_precio']){
						//estado 1 porque pago total
						$estado_venta = 1;
					}
					
					$result = $this->builder->save("ventas", array(
						'id_cliente' => $_POST['id_cliente'],
						'id_prestamos' => $id_prestamo_garantia > 0 ? $id_prestamo_garantia : null,
						'venta_producto' => $_POST['venta_producto'],
						'venta_precio' => $_POST['venta_precio'],
						'venta_pago' => $_POST['venta_pago'],
						'venta_fecha' => $fecha_venta,
						'venta_estado' => $estado_venta,
						'venta_mt' => $mt_venta,
					));
					
					if($result == 1){
						
						$data_venta = $this->ventas->listar_ventas_x_mt($mt_venta);

						// La garantía queda marcada como vendida
						if ($id_prestamo_garantia > 0) {
							$this->builder->update("prestamos", array(
								'prestamo_garantia_vendida' => 1
							), array(
								'id_prestamos' => $id_prestamo_garantia
							));
						}
						
						$result = $this->builder->save("ventas_pagos",array(
							'id_venta' => $data_venta->id_venta,
							'venta_pago_monto' => $_POST['venta_pago'],
							'venta_pago_estado' => 1,
							'venta_pago_fecha' => $fecha_venta,
							'venta_pago_metodo' => $origen->id_metodo,
							'venta_pago_cuenta' => $origen->cuenta,
							'venta_pago_operacion' => $origen->operacion,
						));
						
						if($result == 1){
							$data_caja = $this->caja->traer_datos_caja();
							$monto_caja = $data_caja->monto_caja + $_POST['venta_pago'];
							$result = $this->builder->update("caja", array(
								'monto_caja' => $monto_caja
							),array(
								'id_caja' => $data_caja->id_caja
							));
						}
						
					}
				}
			}else{
				$result = 3;
			}
			
		}catch(Exception $e) {
			$this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
			$message = $e->getMessage();
		}
		echo json_encode(array("result" => array("code" => $result, "message" => $message)));
	}
	public function guardar_pago_venta(){
		try{
			$result = 2;
			$message = 'OK';
			$origen = $this->origen->leer($_POST, false);
			$ok_data = (bool)$origen;
			if (!$ok_data) $result = 7;
			$data_venta = $this->ventas->listar_ventas_x_id($_POST['id_venta']);
			$pagos_realizados = $this->ventas->listar_pagos_ventas($_POST['id_venta'])->total;
//			if($_POST['venta_pago_monto'] <= ($data_venta->venta_precio - $pagos_realizados)){
				if($ok_data){
					if(($pagos_realizados + $_POST['venta_pago_monto']) == $data_venta->venta_precio){
						$result = $this->builder->update("ventas",array(
							'venta_estado' => 1
						),array(
							'id_venta' => $_POST['id_venta']
						));
					}
					
					$result = $this->builder->save("ventas_pagos", array(
						'id_venta' => $_POST['id_venta'],
						'venta_pago_monto' => $_POST['venta_pago_monto'],
						'venta_pago_estado' => 1,
						'venta_pago_fecha' => date('Y-m-d H:i:s'),
						'venta_pago_metodo' => $origen->id_metodo,
						'venta_pago_cuenta' => $origen->cuenta,
						'venta_pago_operacion' => $origen->operacion,
					));
					
					if($result == 1){
						$data_caja = $this->caja->traer_datos_caja();
						$monto_caja = $data_caja->monto_caja + $_POST['venta_pago_monto'];
						$result = $this->builder->update("caja", array(
							'monto_caja' => $monto_caja
						),array(
							'id_caja' => $data_caja->id_caja
						));
						
					}
				}
//			}else{
//				$result = 3;
//			}
			
		}catch(Exception $e) {
			$this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
			$message = $e->getMessage();
		}
		echo json_encode(array("result" => array("code" => $result, "message" => $message)));
	}

}