<?php
require 'app/models/Clientes.php';
require 'app/models/Builder.php';
require 'app/models/Usuario.php';
require 'app/models/Rol.php';
require 'app/models/Archivo.php';
require 'app/models/Prestamos.php';
require 'app/models/Cobros.php';
require 'app/models/Reporte.php';
require_once 'app/models/Gastos.php';
require_once 'app/models/PdfFirma.php';
require_once 'app/models/DesgloseMetodos.php';
require_once 'app/models/EstadoResultados.php';

require 'app/view/pdf/fpdf/fpdf.php';

class ReporteController
{
    private $usuario;
    private $rol;
    private $archivo;

    //Variables fijas para cada llamada al controlador
    private $sesion;
    private $encriptar;
    private $log;
    private $validar;
    private $clientes;
    private $builder;
    private $prestamos;
    private $cobros;
    private $reporte;
    private $gastos;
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
        $this->clientes = new Clientes();
        $this->builder = new Builder();
        $this->prestamos = new Prestamos();
        $this->cobros = new Cobros();
        $this->reporte = new Reporte();
        $this->gastos = new Gastos();
    }
    private function _enriquecer_amortizaciones(array $raw): array {
        if (empty($raw)) return [];

        $loan_ids  = array_unique(array_column($raw, 'id_prestamo'));
        $snapshots = [];

        foreach ($loan_ids as $id_p) {
            $prestamo = $this->prestamos->listar_x_id((int)$id_p);
            if (!$prestamo) continue;

            $tasa          = floatval($prestamo->prestamo_interes ?? 0);
            $todos_pagos   = (array)$this->cobros->listar_pagos_x_prestamo($id_p);
            $running_saldo = floatval($prestamo->prestamo_saldo_pagar ?? 0);

            foreach (array_reverse($todos_pagos) as $pago) {
                if (empty($pago->id_pago_diario)) {
                    $s_despues = $running_saldo;
                    $c_despues = $tasa > 0 ? round($s_despues / (1 + $tasa / 100), 2) : $s_despues;
                    $c_antes   = round($c_despues + floatval($pago->pago_monto), 2);
                    $s_antes   = $tasa > 0 ? round($c_antes * (1 + $tasa / 100), 2) : $c_antes;

                    $snapshots[$pago->id_pago] = [
                        'capital_antes'       => $c_antes,
                        'capital_despues'     => $c_despues,
                        'saldo_total_antes'   => $s_antes,
                        'saldo_total_despues' => $s_despues,
                        'interes'             => $tasa,
                    ];
                    $running_saldo = $s_antes;
                } else {
                    $running_saldo += floatval($pago->cuota_original ?? $pago->pago_monto);
                }
            }
        }

        foreach ($raw as $am) {
            $snap = $snapshots[$am->id_pago] ?? [];
            $am->capital_antes       = $snap['capital_antes']       ?? null;
            $am->capital_despues     = $snap['capital_despues']     ?? null;
            $am->saldo_total_antes   = $snap['saldo_total_antes']   ?? null;
            $am->saldo_total_despues = $snap['saldo_total_despues'] ?? null;
            $am->interes             = $snap['interes']             ?? null;
        }
        return $raw;
    }

    public function inicio(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/inicio.php';
            require _VIEW_PATH_ . 'footer.php';
        }
        catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }
    public function ver_reportes(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));

            $tipo_de_reporte = $_POST['tipo'];
            $con_ingresos = !empty($_POST['Ingresos']);
            $con_egresos  = !empty($_POST['Egresos']);
            $con_caja     = !empty($_POST['Caja']);

            $reporte  = [];
            $egresos  = [];
            $cajas    = [];

            if ($tipo_de_reporte == 'diario'){
                // Toma la fecha seleccionada o la de hoy si por algo llega vacío
                $fecha_diaria = !empty($_POST['fecha_diaria']) ? $_POST['fecha_diaria'] : date("Y-m-d");

                if ($con_ingresos) $reporte = $this->reporte->reporte_hoy($fecha_diaria);
                if ($con_egresos)  $egresos = $this->reporte->reporte_hoy_egresos($fecha_diaria);
                if ($con_caja)     $cajas   = $this->reporte->reporte_cajas($fecha_diaria, $fecha_diaria);

            } elseif ($tipo_de_reporte == 'mensual'){
                // Toma el mes seleccionado del dropdown
                $mes = !empty($_POST['mes_seleccionado']) ? $_POST['mes_seleccionado'] : date("n");

                if ($con_ingresos) $reporte = $this->reporte->reporte_mes($mes);
                if ($con_egresos)  $egresos = $this->reporte->reporte_mes_egresos($mes);
                if ($con_caja) {
                    $inicio_mes = sprintf('%s-%02d-01', date('Y'), $mes);
                    $cajas      = $this->reporte->reporte_cajas($inicio_mes, date('Y-m-t', strtotime($inicio_mes)));
                }

            } elseif ($tipo_de_reporte == 'fechas'){
                // Toma el rango de fechas
                $fecha_inicio = $_POST['fecha_desde'];
                $fecha_fin    = $_POST['fecha_hasta'];

                if ($con_ingresos) $reporte = $this->reporte->reporte_fechas($fecha_inicio, $fecha_fin);
                if ($con_egresos)  $egresos = $this->reporte->reporte_fechas_egresos($fecha_inicio, $fecha_fin);
                if ($con_caja)     $cajas   = $this->reporte->reporte_cajas($fecha_inicio, $fecha_fin);
            }

            // Rango de fechas del reporte (para los gastos de empresa)
            if ($tipo_de_reporte == 'diario') {
                $rango_desde = $rango_hasta = !empty($_POST['fecha_diaria']) ? $_POST['fecha_diaria'] : date('Y-m-d');
            } elseif ($tipo_de_reporte == 'mensual') {
                $mes_g       = !empty($_POST['mes_seleccionado']) ? (int)$_POST['mes_seleccionado'] : (int)date('n');
                $rango_desde = sprintf('%s-%02d-01', date('Y'), $mes_g);
                $rango_hasta = date('Y-m-t', strtotime($rango_desde));
            } else {
                $rango_desde = $_POST['fecha_desde'] ?? date('Y-m-d');
                $rango_hasta = $_POST['fecha_hasta'] ?? date('Y-m-d');
            }
            $con_gastos = !empty($_POST['Gastos']);
            $gastos     = $con_gastos ? $this->gastos->listar_gastos($rango_desde, $rango_hasta) : [];
            $total_gastos = 0;
            foreach ((array)$gastos as $g) {
                if (intval($g->gasto_empresa_estado) === 1) $total_gastos += floatval($g->gasto_empresa_monto);
            }
            // Ingresos separados por método de pago (efectivo / digital)
            $desglose_metodos = DesgloseMetodos::calcular($reporte, 'pago_monto');

            $reporte_cuotas = array_values(array_filter(
                (array)$reporte, fn($r) => ($r->tipo_pago ?? 'Cuota') !== 'Amortización'
            ));
            $reporte_amortizaciones = $this->_enriquecer_amortizaciones(array_values(array_filter(
                (array)$reporte, fn($r) => ($r->tipo_pago ?? 'Cuota') === 'Amortización'
            )));

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'admin/ver_reportes.php';
            require _VIEW_PATH_ . 'footer.php';

        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script>alert(\"Error al procesar el reporte.\"); window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }

    /** Periodo pedido (por defecto, el mes actual hasta hoy). */
    private function periodo_estado_resultados()
    {
        $valida = function ($f) { return is_string($f) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) && strtotime($f); };
        $desde = $valida($_POST['desde'] ?? null) ? $_POST['desde'] : date('Y-m-01');
        $hasta = $valida($_POST['hasta'] ?? null) ? $_POST['hasta'] : date('Y-m-d');
        if ($desde > $hasta) { $tmp = $desde; $desde = $hasta; $hasta = $tmp; }
        return array($desde, $hasta);
    }

    // Estado de Resultados y Gestión de Cartera (pantalla)
    public function estado_resultados(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            list($desde, $hasta) = $this->periodo_estado_resultados();
            $er = (new EstadoResultados())->calcular($desde, $hasta);

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/estado_resultados.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script>alert(\"Error al generar el Estado de Resultados.\"); window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }

    // Estado de Resultados y Gestión de Cartera (PDF con firma del responsable)
    public function estado_resultados_pdf(){
        try{
            date_default_timezone_set('America/Lima');
            list($desde, $hasta) = $this->periodo_estado_resultados();
            $er   = (new EstadoResultados())->calcular($desde, $hasta);
            $cart = $er['cartera'];
            $S = function ($n) { return 'S/ ' . number_format((float)$n, 2); };

            $pdf = new Fpdf();
            $pdf->AliasNbPages();
            $pdf->AddPage();
            $pdf->SetMargins(10, 10, 10);
            $pdf->SetFont('Arial', 'B', 13);
            $pdf->Cell(190, 7, 'ESTADO DE RESULTADOS Y GESTIÓN DE CARTERA', 0, 1, 'C');
            $pdf->SetFont('Arial', '', 9);
            $pdf->Cell(190, 5, 'Reporte integral de rentabilidad y cobranza - Inversiones y Multiservicios GUZZ', 0, 1, 'C');
            $pdf->Cell(190, 5, 'Periodo: ' . date('d/m/Y', strtotime($desde)) . ' al ' . date('d/m/Y', strtotime($hasta))
                . '   |   Cartera al ' . date('d/m/Y'), 0, 1, 'C');
            $pdf->Ln(3);

            // Fila de tabla: etiqueta / valor con color de fondo opcional
            $fila = function ($etiqueta, $valor, $rgb = null, $negrita = false, $sangria = 0) use ($pdf) {
                $pdf->SetFont('Arial', $negrita ? 'B' : '', 9);
                if ($rgb) $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
                $pdf->Cell(140, 6, str_repeat(' ', $sangria) . $etiqueta, 1, 0, 'L', (bool)$rgb);
                $pdf->Cell(50, 6, $valor, 1, 1, 'R', (bool)$rgb);
            };
            $titulo = function ($texto, $rgb) use ($pdf) {
                $pdf->Ln(2);
                $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetFont('Arial', 'B', 10);
                $pdf->Cell(190, 7, $texto, 1, 1, 'L', true);
                $pdf->SetTextColor(0, 0, 0);
            };
            $verde = array(236, 253, 245); $naranja = array(255, 237, 213); $rojo = array(254, 226, 226);

            // ── Estado de resultados ──
            $titulo('ESTADO DE RESULTADOS (PÉRDIDAS Y GANANCIAS)', array(37, 99, 235));
            $fila('INGRESOS', $S($er['ingresos_total']), $verde, true);
            $fila('Intereses cobrados', $S($er['interes_cobrado']), null, false, 6);
            $fila('Ventas de garantías', $S($er['ventas_garantias']), null, false, 6);
            $fila('Otras ventas', $S($er['ventas_otros']), null, false, 6);
            $fila('Comisiones Yape / Plin', $S($er['comisiones']), null, false, 6);
            $fila('(-) GASTOS OPERATIVOS', $S($er['gastos_total']), $naranja, true);
            foreach ($er['gastos_categorias'] as $g) {
                $fila($g->categoria . ' (' . (int)$g->n . ')', $S($g->total), null, false, 6);
            }
            $fila('(-) PÉRDIDAS DE CAPITAL', $S($er['perdida_capital']), $rojo, true);
            $fila('Capital condonado en descuentos', $S($er['capital_condonado_descuentos']), null, false, 6);
            $fila('Capital condonado en acuerdos de recuperación', $S($er['capital_condonado_acuerdos']), null, false, 6);
            $ganancia = $er['utilidad_neta'] >= 0;
            $pdf->SetFont('Arial', 'B', 11);
            $pdf->SetFillColor($ganancia ? 187 : 254, $ganancia ? 247 : 202, $ganancia ? 208 : 202);
            $pdf->Cell(140, 8, '= ' . ($ganancia ? 'GANANCIA' : 'PÉRDIDA') . ' NETA DEL PERIODO', 1, 0, 'L', true);
            $pdf->Cell(50, 8, $S($er['utilidad_neta']), 1, 1, 'R', true);
            $fila('Margen neto', number_format($er['margen_neto'], 1) . ' %');
            $pdf->SetFont('Arial', 'I', 8);
            $pdf->MultiCell(190, 4, 'Informativo (no es dinero cobrado): interés condonado ' . $S($er['interes_condonado'])
                . ' | intereses por plazo vencido generados ' . $S($er['interes_mora_generado'])
                . ' | recargos en acuerdos ' . $S($er['recargos_acuerdos']) . '.', 0, 'L');

            // ── Flujo de dinero ──
            $titulo('FLUJO DE DINERO DEL PERIODO', array(51, 65, 85));
            $fila('Entradas', $S($er['flujo_entradas']), $verde, true);
            $fila('Cobros de préstamos (' . $er['cobros_n'] . ' pagos)', $S($er['cobrado_total']), null, false, 6);
            $fila('de ello, capital recuperado', $S($er['capital_cobrado']), null, false, 12);
            $fila('de ello, abonos de recuperación', $S($er['cobrado_recuperacion']), null, false, 12);
            $fila('Ventas cobradas', $S($er['ventas_cobradas']), null, false, 6);
            $fila('Comisiones Yape / Plin', $S($er['comisiones']), null, false, 6);
            $fila('Salidas', $S($er['flujo_salidas']), $naranja, true);
            $fila('Préstamos otorgados (' . $er['colocaciones_n'] . ')', $S($er['colocaciones_capital']), null, false, 6);
            $fila('Gastos operativos', $S($er['gastos_total']), null, false, 6);
            $fila('Flujo neto', $S($er['flujo_neto']), null, true);

            // ── Cartera ──
            $titulo('GESTIÓN DE CARTERA (al ' . date('d/m/Y') . ')', array(30, 58, 138));
            $pdf->SetFont('Arial', 'B', 8);
            $pdf->SetFillColor(232, 232, 232);
            foreach (array(array(70, 'Situación'), array(25, 'Préstamos'), array(35, 'Saldo'), array(35, 'Vencido'), array(25, '% cartera')) as $h) {
                $pdf->Cell($h[0], 6, $h[1], 1, 0, 'C', true);
            }
            $pdf->Ln();
            $pdf->SetFont('Arial', '', 8);
            $filas_cart = array('al_dia' => array('Al día', array(220, 252, 231)),
                                'atrasada' => array('Atrasada (cuotas vencidas)', array(254, 243, 199)),
                                'recuperacion' => array('En recuperación (cartera morosa)', array(254, 226, 226)),
                                'total' => array('TOTAL CARTERA', array(241, 245, 249)));
            foreach ($filas_cart as $k => $f) {
                $pct = $cart['total']['saldo'] > 0 ? $cart[$k]['saldo'] / $cart['total']['saldo'] * 100 : 0;
                $pdf->SetFillColor($f[1][0], $f[1][1], $f[1][2]);
                $pdf->Cell(70, 6, $f[0], 1, 0, 'L', true);
                $pdf->Cell(25, 6, $cart[$k]['n'], 1, 0, 'C', true);
                $pdf->Cell(35, 6, $S($cart[$k]['saldo']), 1, 0, 'R', true);
                $pdf->Cell(35, 6, $S($cart[$k]['vencido']), 1, 0, 'R', true);
                $pdf->Cell(25, 6, number_format($pct, 1) . ' %', 1, 1, 'C', true);
            }
            $fila('Clientes marcados como morosos con deuda: ' . $cart['morosos']['n'], $S($cart['morosos']['saldo']));
            $fila('Saldo en riesgo (atrasada + en recuperación)', $S($cart['saldo_en_riesgo']), $rojo, true);
            $fila('Índice de morosidad', number_format($cart['indice_morosidad'], 1) . ' %', $rojo, true);

            $titulo('ANTIGÜEDAD DE LA DEUDA VENCIDA', array(124, 45, 18));
            foreach ($cart['antiguedad'] as $rango => $g) {
                $fila($rango . ': ' . $g['n'] . ' préstamo(s) - saldo ' . $S($g['saldo']), 'vencido ' . $S($g['vencido']));
            }

            $titulo('COBRANZA Y COLOCACIONES DEL PERIODO', array(15, 118, 110));
            $fila('Cuotas que vencían en el periodo', (string)$er['cuotas_total']);
            $fila('Pagadas / pendientes', $er['cuotas_pagadas'] . ' / ' . $er['cuotas_pendientes'] . ' (' . $S($er['cuotas_monto_pendiente']) . ')');
            $fila('Efectividad de cobranza', number_format($er['efectividad_cobranza'], 1) . ' %', null, true);
            $fila('Préstamos otorgados: ' . $er['colocaciones_n'] . ' (interés pactado ' . $S($er['colocaciones_interes']) . ')', $S($er['colocaciones_capital']));
            $fila('Préstamos anulados (no se cuentan): ' . $er['anulados_n'], $S($er['anulados_capital']));

            // ── Lista para cobranza ──
            if (!empty($cart['atrasados'])) {
                $titulo('CLIENTES ATRASADOS Y EN RECUPERACIÓN', array(185, 28, 28));
                $pdf->SetFont('Arial', 'B', 7);
                $pdf->SetFillColor(232, 232, 232);
                foreach (array(array(62, 'Cliente'), array(18, 'DNI'), array(22, 'Celular'), array(26, 'Situación'),
                               array(14, 'Días'), array(24, 'Vencido'), array(24, 'Saldo')) as $h) {
                    $pdf->Cell($h[0], 5, $h[1], 1, 0, 'C', true);
                }
                $pdf->Ln();
                $pdf->SetFont('Arial', '', 7);
                foreach ($cart['atrasados'] as $a) {
                    $moroso = intval($a->cliente_estado) === 0;
                    $pdf->SetFillColor(254, $moroso ? 226 : 255, $moroso ? 226 : 255);
                    $pdf->Cell(62, 5, mb_strimwidth(trim($a->cliente_nombre . ' ' . $a->cliente_apellido_paterno . ' ' . $a->cliente_apellido_materno), 0, 40, '...') . ($moroso ? ' [MOROSO]' : ''), 1, 0, 'L', true);
                    $pdf->Cell(18, 5, $a->cliente_dni, 1, 0, 'C', true);
                    $pdf->Cell(22, 5, (string)$a->cliente_celular, 1, 0, 'C', true);
                    $pdf->Cell(26, 5, $a->situacion, 1, 0, 'C', true);
                    $pdf->Cell(14, 5, $a->dias_atraso, 1, 0, 'C', true);
                    $pdf->Cell(24, 5, $S($a->monto_vencido), 1, 0, 'R', true);
                    $pdf->Cell(24, 5, $S($a->prestamo_saldo_pagar), 1, 1, 'R', true);
                }
            }

            PdfFirma::bloque($pdf, 190, 'Responsable del Estado de Resultados');
            $pdf->Output('I', 'Estado_Resultados_' . date('Ymd_His') . '.pdf');
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo 'No se pudo generar el PDF del Estado de Resultados.';
        }
    }

    public function exportar_pdf_reporte() {
        try {
            date_default_timezone_set('America/Lima');

            $tipo_de_reporte = $_POST['tipo'];
            $con_ingresos    = !empty($_POST['Ingresos']);
            $con_egresos     = !empty($_POST['Egresos']);
            $con_caja        = !empty($_POST['Caja']);

            $reporte = [];
            $egresos = [];
            $cajas   = [];

            if ($tipo_de_reporte == 'diario') {
                $fecha_diaria  = !empty($_POST['fecha_diaria']) ? $_POST['fecha_diaria'] : date("Y-m-d");
                $label_periodo = 'Diario: ' . date('d/m/Y', strtotime($fecha_diaria));

                if ($con_ingresos) $reporte = $this->reporte->reporte_hoy($fecha_diaria);
                if ($con_egresos)  $egresos = $this->reporte->reporte_hoy_egresos($fecha_diaria);
                if ($con_caja)     $cajas   = $this->reporte->reporte_cajas($fecha_diaria, $fecha_diaria);

            } elseif ($tipo_de_reporte == 'mensual') {
                $mes = !empty($_POST['mes_seleccionado']) ? $_POST['mes_seleccionado'] : date("n");
                $meses_es = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
                    'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
                $label_periodo = 'Mensual: ' . $meses_es[(int)$mes] . ' ' . date('Y');

                if ($con_ingresos) $reporte = $this->reporte->reporte_mes($mes);
                if ($con_egresos)  $egresos = $this->reporte->reporte_mes_egresos($mes);
                if ($con_caja) {
                    $inicio_mes = sprintf('%s-%02d-01', date('Y'), $mes);
                    $cajas      = $this->reporte->reporte_cajas($inicio_mes, date('Y-m-t', strtotime($inicio_mes)));
                }

            } elseif ($tipo_de_reporte == 'fechas') {
                $fecha_inicio  = $_POST['fecha_desde'];
                $fecha_fin     = $_POST['fecha_hasta'];
                $label_periodo = 'Rango: ' . date('d/m/Y', strtotime($fecha_inicio))
                    . ' al '   . date('d/m/Y', strtotime($fecha_fin));

                if ($con_ingresos) $reporte = $this->reporte->reporte_fechas($fecha_inicio, $fecha_fin);
                if ($con_egresos)  $egresos = $this->reporte->reporte_fechas_egresos($fecha_inicio, $fecha_fin);
                if ($con_caja)     $cajas   = $this->reporte->reporte_cajas($fecha_inicio, $fecha_fin);
            }

            // ==========================================
            // Separar cuotas de amortizaciones y calcular totales
            // ==========================================
            // Rango de fechas del reporte (para los gastos de empresa)
            if ($tipo_de_reporte == 'diario') {
                $rango_desde = $rango_hasta = !empty($_POST['fecha_diaria']) ? $_POST['fecha_diaria'] : date('Y-m-d');
            } elseif ($tipo_de_reporte == 'mensual') {
                $mes_g       = !empty($_POST['mes_seleccionado']) ? (int)$_POST['mes_seleccionado'] : (int)date('n');
                $rango_desde = sprintf('%s-%02d-01', date('Y'), $mes_g);
                $rango_hasta = date('Y-m-t', strtotime($rango_desde));
            } else {
                $rango_desde = $_POST['fecha_desde'] ?? date('Y-m-d');
                $rango_hasta = $_POST['fecha_hasta'] ?? date('Y-m-d');
            }
            $con_gastos = !empty($_POST['Gastos']);
            $gastos     = $con_gastos ? $this->gastos->listar_gastos($rango_desde, $rango_hasta) : [];
            $total_gastos = 0;
            foreach ((array)$gastos as $g) {
                if (intval($g->gasto_empresa_estado) === 1) $total_gastos += floatval($g->gasto_empresa_monto);
            }
            // Ingresos separados por método de pago (efectivo / digital)
            $desglose_metodos = DesgloseMetodos::calcular($reporte, 'pago_monto');

            $reporte_cuotas = array_values(array_filter(
                (array)$reporte, fn($r) => ($r->tipo_pago ?? 'Cuota') !== 'Amortización'
            ));
            $reporte_amortizaciones = $this->_enriquecer_amortizaciones(array_values(array_filter(
                (array)$reporte, fn($r) => ($r->tipo_pago ?? 'Cuota') === 'Amortización'
            )));

            $total_cuotas         = 0; // cobrado real
            $total_nominal_cuotas = 0; // suma de montos nominales de cuota
            $total_descuentos_cuotas = 0; // suma de descuentos aplicados
            foreach ($reporte_cuotas as $rp) {
                $total_cuotas            += floatval($rp->pago_monto);
                $total_nominal_cuotas    += floatval($rp->pago_diario_monto);
                $total_descuentos_cuotas += ($rp->pago_descuento_estado == 1) ? floatval($rp->pago_descuento_monto ?? 0) : 0;
            }

            $total_amortizaciones = 0;
            foreach ($reporte_amortizaciones as $rp) $total_amortizaciones += $rp->pago_monto;

            $total_ingresos = $total_cuotas + $total_amortizaciones;

            $total_egresos         = 0;
            $total_capital_interes = 0;
            $total_comisiones      = 0; // comisión Yape / Plin descontada al entregar préstamos
            foreach ((array)$egresos as $eg) {
                if (intval($eg->prestamo_estado) !== 5) {
                    $total_egresos         += $eg->prestamo_monto;
                    $total_capital_interes += $eg->prestamo_monto + $eg->prestamo_monto_interes;
                    $total_comisiones      += $eg->prestamo_comision;
                }
            }

            $balance        = $total_ingresos + $total_comisiones - $total_egresos - $total_gastos;
            $usuario_actual = $_SESSION['n_usuario'] ?? 'Administrador';
            $texto_emision  = "Iquitos, " . date('d/m/Y') . " a las " . date('H:i:s');

            // ── FPDF ─────────────────────────────────────────────────────────────
            $pdf = new Fpdf();
            $pdf->AliasNbPages();
            $pdf->AddPage();
            $pdf->SetMargins(10, 10, 10);

            // Encabezado
            $pdf->Image(_SERVER_._MEDIAIMG_.'MG1.png', 5, 5, 18);
            $pdf->SetFont('Arial', 'B', 13);
            $pdf->Cell(190, 7, 'REPORTE DE INGRESOS Y EGRESOS', 0, 1, 'C');
            $pdf->SetFont('Arial', '', 9);
            $pdf->Cell(190, 5, 'Inversiones y Multiservicios GUZZ', 0, 1, 'C');
            $pdf->Cell(190, 5, 'Calle Jose Olaya #324 - Tupac Amaru - Iquitos', 0, 1, 'C');
            $pdf->Ln(3);

            // Info general
            $pdf->SetFillColor(232, 232, 232);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(95, 6, 'Usuario: ' . $usuario_actual, 1, 0, 'L', true);
            $pdf->Cell(95, 6, 'Periodo: ' . $label_periodo,  1, 1, 'L', true);
            $pdf->Cell(95, 6, 'Tipo de reporte: ' . ucfirst($tipo_de_reporte), 1, 0, 'L', true);
            $pdf->Cell(95, 6, 'Generado: ' . date('d/m/Y H:i:s'), 1, 1, 'L', true);
            $pdf->Ln(4);

            // ── SECCIÓN 1: Pago de Cuotas ─────────────────────────────────────────
            $pdf->SetFillColor(200, 200, 200);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(190, 6, 'Ingresos - Pago de Cuotas', 1, 1, 'L', true);

            $pdf->SetFont('Arial', 'B', 7);
            $pdf->Cell(8,  5, '#', 1, 0, 'C', true);
            $pdf->Cell(17, 5, 'F. Cuota', 1, 0, 'C', true);
            $pdf->Cell(25, 5, 'F. Registro', 1, 0, 'C', true);
            $pdf->Cell(18, 5, 'Usuario', 1, 0, 'C', true);
            $pdf->Cell(42, 5, 'Cliente', 1, 0, 'C', true);
            $pdf->Cell(20, 5, 'Método', 1, 0, 'C', true);
            $pdf->Cell(20, 5, 'Cuota', 1, 0, 'C', true);
            $pdf->Cell(18, 5, 'Dscto.', 1, 0, 'C', true);
            $pdf->Cell(22, 5, 'Monto Pagado', 1, 1, 'C', true);

            $pdf->SetFont('Arial', '', 7);
            if (!empty($reporte_cuotas)) {
                $c = 1;
                foreach ($reporte_cuotas as $rp) {
                    $nombre_cliente = substr($rp->cliente_nombre . ' ' . $rp->cliente_apellido_paterno, 0, 25);
                    $usuario = substr($rp->usuario_nickname, 0, 12);
                    $metodo  = substr($rp->metodo_pago_nombre, 0, 12);

                    $pdf->Cell(8,  5, $c++, 1, 0, 'C');
                    $pdf->Cell(17, 5, date('d/m/Y', strtotime($rp->pago_diario_fecha)), 1, 0, 'C');
                    $pdf->Cell(25, 5, date('d/m/Y H:i', strtotime($rp->pago_fecha)), 1, 0, 'C');
                    $pdf->Cell(18, 5, $usuario, 1, 0, 'C');
                    $pdf->Cell(42, 5, $nombre_cliente, 1, 0, 'L');
                    $pdf->Cell(20, 5, $metodo, 1, 0, 'C');
                    $pdf->Cell(20, 5, 'S/ ' . number_format($rp->pago_diario_monto, 2), 1, 0, 'R');

                    if ($rp->pago_descuento_estado == 1) {
                        $pdf->Cell(18, 5, 'S/ ' . number_format($rp->pago_descuento_monto ?? 0, 2), 1, 0, 'R');
                    } else {
                        $pdf->Cell(18, 5, 'No aplica', 1, 0, 'C');
                    }

                    $pdf->SetFont('Arial', 'B', 7);
                    $pdf->Cell(22, 5, 'S/ ' . number_format($rp->pago_monto, 2), 1, 1, 'R');
                    $pdf->SetFont('Arial', '', 7);
                }
                $pdf->SetFillColor(240, 240, 240);
                $pdf->SetFont('Arial', '', 7);
                $pdf->Cell(146, 5, 'Total Nominal de Cuotas:', 1, 0, 'R', true);
                $pdf->Cell(22,  5, 'S/ ' . number_format($total_nominal_cuotas, 2), 1, 0, 'R', true);
                $pdf->Cell(22,  5, '- S/ ' . number_format($total_descuentos_cuotas, 2), 1, 1, 'R', true);
                $pdf->SetFillColor(213, 232, 212);
                $pdf->SetFont('Arial', 'B', 8);
                $pdf->Cell(168, 5, 'Total Cobrado:', 1, 0, 'R', true);
                $pdf->Cell(22,  5, 'S/ ' . number_format($total_cuotas, 2), 1, 1, 'R', true);
            } else {
                $pdf->Cell(190, 5, 'No hay cuotas registradas en este periodo.', 1, 1, 'C');
            }
            $pdf->Ln(4);

            // ── SECCIÓN 2: Amortizaciones ─────────────────────────────────────────
            $pdf->SetFillColor(200, 160, 50);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(190, 6, 'Ingresos - Amortizaciones', 1, 1, 'L', true);

            $pdf->SetFillColor(200, 200, 200);
            $pdf->SetFont('Arial', 'B', 7);
            $pdf->Cell(25, 5, 'Fecha',          1, 0, 'C', true);
            $pdf->Cell(20, 5, 'Usuario',         1, 0, 'C', true);
            $pdf->Cell(25, 5, 'Capital Antes',   1, 0, 'C', true);
            $pdf->Cell(22, 5, 'Amortizacion',    1, 0, 'C', true);
            $pdf->Cell(25, 5, 'Capital Despues', 1, 0, 'C', true);
            $pdf->Cell(14, 5, 'Interes',         1, 0, 'C', true);
            $pdf->Cell(30, 5, 'Saldo T. Antes',  1, 0, 'C', true);
            $pdf->Cell(29, 5, 'Saldo T. Despues',1, 1, 'C', true);

            $pdf->SetFont('Arial', '', 7);
            if (!empty($reporte_amortizaciones)) {
                $c = 1;
                foreach ($reporte_amortizaciones as $rp) {
                    $usuario = substr($rp->usuario_nickname, 0, 14);
                    $na      = 'N/A';

                    $pdf->Cell(25, 5, date('d/m/Y H:i', strtotime($rp->pago_fecha)), 1, 0, 'C');
                    $pdf->Cell(20, 5, $usuario, 1, 0, 'C');
                    $pdf->Cell(25, 5, $rp->capital_antes       !== null ? 'S/ '.number_format($rp->capital_antes,       2) : $na, 1, 0, 'R');
                    $pdf->SetFont('Arial', 'B', 7);
                    $pdf->Cell(22, 5, 'S/ ' . number_format($rp->pago_monto, 2), 1, 0, 'R');
                    $pdf->SetFont('Arial', '', 7);
                    $pdf->Cell(25, 5, $rp->capital_despues     !== null ? 'S/ '.number_format($rp->capital_despues,     2) : $na, 1, 0, 'R');
                    $pdf->Cell(14, 5, $rp->interes             !== null ? number_format($rp->interes, 1).' %'              : $na, 1, 0, 'C');
                    $pdf->Cell(30, 5, $rp->saldo_total_antes   !== null ? 'S/ '.number_format($rp->saldo_total_antes,   2) : $na, 1, 0, 'R');
                    $pdf->Cell(29, 5, $rp->saldo_total_despues !== null ? 'S/ '.number_format($rp->saldo_total_despues, 2) : $na, 1, 1, 'R');
                }
                $pdf->SetFillColor(255, 243, 205);
                $pdf->SetFont('Arial', 'B', 8);
                $pdf->Cell(168, 5, 'Total Amortizaciones', 1, 0, 'R', true);
                $pdf->Cell(22,  5, 'S/ ' . number_format($total_amortizaciones, 2), 1, 1, 'R', true);
            } else {
                $pdf->Cell(190, 5, 'No hay amortizaciones registradas en este periodo.', 1, 1, 'C');
            }
            $pdf->Ln(4);

            // ── SECCIÓN 3: Egresos ────────────────────────────────────────────────
            $pdf->SetFillColor(200, 200, 200);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(190, 6, 'Egresos - Préstamos Otorgados', 1, 1, 'L', true);

            // Encabezados de tabla de egresos (Suman 190)
            $pdf->SetFont('Arial', 'B', 7);
            $pdf->Cell(8,  5, '#', 1, 0, 'C', true);
            $pdf->Cell(18, 5, 'F. Emision', 1, 0, 'C', true);
            $pdf->Cell(18, 5, 'F. Inicio', 1, 0, 'C', true);
            $pdf->Cell(18, 5, 'Periodicidad', 1, 0, 'C', true);
            $pdf->Cell(14, 5, 'Usuario', 1, 0, 'C', true);
            $pdf->Cell(34, 5, 'Cliente', 1, 0, 'C', true);
            $pdf->Cell(18, 5, 'Salio de', 1, 0, 'C', true);
            $pdf->Cell(20, 5, 'Capital', 1, 0, 'C', true);
            $pdf->Cell(20, 5, 'Interés', 1, 0, 'C', true);
            $pdf->Cell(22, 5, 'Total Deuda', 1, 1, 'C', true);

            $pdf->SetFont('Arial', '', 7);
            if (!empty($egresos)) {
                $c = 1;
                foreach ($egresos as $eg) {
                    $es_anulado     = (intval($eg->prestamo_estado) === 5);
                    $monto_total    = $eg->prestamo_monto + $eg->prestamo_monto_interes;
                    $nombre_cliente = mb_substr($eg->cliente_nombre . ' ' . $eg->cliente_apellido_paterno, 0, 20);
                    $usuario        = substr($eg->usuario_nickname, 0, 9);
                    $cuotas         = $eg->prestamo_cuotas ?? '-';
                    $tipo_pago      = substr(ucfirst($eg->prestamo_tipo_pago), 0, 10) . ' ' . $cuotas . 'c';

                    if ($es_anulado) {
                        $pdf->SetFillColor(255, 204, 204); // rojo claro
                        $fill = true;
                        $num_cell = $c++ . ' [A]';
                    } else {
                        $pdf->SetFillColor(255, 255, 255);
                        $fill = false;
                        $num_cell = $c++;
                    }

                    $pdf->Cell(8,  5, $num_cell, 1, 0, 'C', $fill);
                    $pdf->Cell(18, 5, date('d/m/Y', strtotime($eg->prestamo_fecha)), 1, 0, 'C', $fill);
                    $pdf->Cell(18, 5, date('d/m/Y', strtotime($eg->prestamo_fecha_inicio)), 1, 0, 'C', $fill);
                    $pdf->Cell(18, 5, $tipo_pago, 1, 0, 'C', $fill);
                    $pdf->Cell(14, 5, $usuario, 1, 0, 'C', $fill);
                    $pdf->Cell(34, 5, $nombre_cliente, 1, 0, 'L', $fill);
                    $pdf->Cell(18, 5, $eg->desembolso_metodo_nombre ?? '-', 1, 0, 'C', $fill);

                    $capital_txt = ($es_anulado ? '(' : '') . 'S/ ' . number_format($eg->prestamo_monto, 2) . ($es_anulado ? ')' : '');
                    $interes_txt = ($es_anulado ? '(' : '') . 'S/ ' . number_format($eg->prestamo_monto_interes, 2) . ($es_anulado ? ')' : '');
                    $total_txt   = ($es_anulado ? '(' : '') . 'S/ ' . number_format($monto_total, 2) . ($es_anulado ? ')' : '');

                    $pdf->Cell(20, 5, $capital_txt, 1, 0, 'R', $fill);
                    $pdf->Cell(20, 5, $interes_txt, 1, 0, 'R', $fill);

                    $pdf->SetFont('Arial', 'B', 7);
                    $pdf->Cell(22, 5, $total_txt, 1, 1, 'R', $fill);
                    $pdf->SetFont('Arial', '', 7);
                }
                // Nota al pie de la tabla
                $pdf->SetFillColor(245, 245, 245);
                $pdf->SetFont('Arial', 'I', 6);
                $pdf->Cell(190, 4, '(*) Filas marcadas con [A] y fondo rojo corresponden a prestamos anulados. No se incluyen en los totales.', 1, 1, 'L', true);
                $pdf->SetFont('Arial', '', 7);

                // Filas de totales: una bajo "Capital" y otra bajo "Total Deuda"
                // Anchos acumulados: #(8)+F.Em(18)+F.In(18)+Per(18)+Usr(14)+Cli(34)+Salió(18) = 128
                $pdf->SetFillColor(255, 199, 206);
                $pdf->SetFont('Arial', 'B', 8);
                // Fila 1 — Total Capital alineado bajo la columna Capital (20mm)
                $pdf->Cell(128, 5, 'Total Capital:',                              1, 0, 'R', true);
                $pdf->Cell(20,  5, 'S/ ' . number_format($total_egresos, 2),      1, 0, 'R', true);
                $pdf->Cell(20,  5, '',                                             1, 0, 'C', true);
                $pdf->Cell(22,  5, '',                                             1, 1, 'C', true);
                // Fila 2 — Total Capital + Interés alineado bajo la columna Total Deuda (22mm)
                $pdf->SetFillColor(255, 235, 156);
                $pdf->Cell(168, 5, 'Total Capital + Interes:',                    1, 0, 'R', true);
                $pdf->Cell(22,  5, 'S/ ' . number_format($total_capital_interes, 2), 1, 1, 'R', true);

            } else {
                $pdf->Cell(190, 5, 'Egresos no registrados en este periodo.', 1, 1, 'C');
            }
            $pdf->Ln(5);

            // ── SECCIÓN: Gastos de Empresa (color naranja para diferenciarlos) ────
            if ($con_gastos) {
                $pdf->SetFillColor(253, 186, 116);
                $pdf->SetFont('Arial', 'B', 9);
                $pdf->Cell(190, 6, 'Egresos - Gastos de Empresa', 1, 1, 'L', true);

                $pdf->SetFillColor(255, 237, 213);
                $pdf->SetFont('Arial', 'B', 7);
                $pdf->Cell(8,  5, '#', 1, 0, 'C', true);
                $pdf->Cell(20, 5, 'Fecha', 1, 0, 'C', true);
                $pdf->Cell(36, 5, 'Categoría', 1, 0, 'C', true);
                $pdf->Cell(72, 5, 'Descripción', 1, 0, 'C', true);
                $pdf->Cell(20, 5, 'Origen', 1, 0, 'C', true);
                $pdf->Cell(12, 5, 'Usuario', 1, 0, 'C', true);
                $pdf->Cell(22, 5, 'Monto', 1, 1, 'C', true);

                $pdf->SetFont('Arial', '', 7);
                if (!empty($gastos)) {
                    $c = 1;
                    foreach ($gastos as $g) {
                        $anulado = intval($g->gasto_empresa_estado) !== 1;
                        $pdf->SetFillColor($anulado ? 230 : 255, $anulado ? 230 : 247, $anulado ? 230 : 237);
                        $pdf->Cell(8,  5, $c++, 1, 0, 'C', true);
                        $pdf->Cell(20, 5, date('d/m/Y', strtotime($g->gasto_empresa_fecha)), 1, 0, 'C', true);
                        $pdf->Cell(36, 5, mb_strimwidth($g->gasto_empresa_categoria_nombre, 0, 22, '...'), 1, 0, 'L', true);
                        $pdf->Cell(72, 5, ($anulado ? '[ANULADO] ' : '') . mb_strimwidth($g->gasto_empresa_descripcion, 0, 48, '...'), 1, 0, 'L', true);
                        $pdf->Cell(20, 5, ucfirst((string)$g->gasto_empresa_origen), 1, 0, 'C', true);
                        $pdf->Cell(12, 5, mb_strimwidth((string)($g->usuario_registro ?? '-'), 0, 8, ''), 1, 0, 'C', true);
                        $pdf->Cell(22, 5, $anulado ? '(Anulado)' : 'S/ ' . number_format($g->gasto_empresa_monto, 2), 1, 1, 'R', true);
                    }
                    $pdf->SetFillColor(253, 186, 116);
                    $pdf->SetFont('Arial', 'B', 8);
                    $pdf->Cell(168, 5, 'Total Gastos de Empresa:', 1, 0, 'R', true);
                    $pdf->Cell(22,  5, 'S/ ' . number_format($total_gastos, 2), 1, 1, 'R', true);
                } else {
                    $pdf->Cell(190, 5, 'No hay gastos de empresa registrados en este periodo.', 1, 1, 'C');
                }
                $pdf->Ln(5);
            }

            // ── SECCIÓN: Aperturas y Cierres de Caja ──────────────────────────────
            if ($con_caja) {
                $pdf->SetFillColor(200, 200, 200);
                $pdf->SetFont('Arial', 'B', 9);
                $pdf->Cell(190, 6, 'Movimientos de Caja - Aperturas y Cierres', 1, 1, 'L', true);

                $pdf->SetFont('Arial', 'B', 7);
                $pdf->Cell(8,  5, '#', 1, 0, 'C', true);
                $pdf->Cell(26, 5, 'F. Apertura', 1, 0, 'C', true);
                $pdf->Cell(26, 5, 'F. Cierre', 1, 0, 'C', true);
                $pdf->Cell(16, 5, 'Estado', 1, 0, 'C', true);
                $pdf->Cell(22, 5, 'Apertura', 1, 0, 'C', true);
                $pdf->Cell(22, 5, 'Ingr. Manual', 1, 0, 'C', true);
                $pdf->Cell(22, 5, 'Dev. Anulac.', 1, 0, 'C', true);
                $pdf->Cell(26, 5, 'Cierre / Saldo', 1, 0, 'C', true);
                $pdf->Cell(22, 5, 'Diferencia', 1, 1, 'C', true);

                $pdf->SetFont('Arial', '', 7);
                if (!empty($cajas)) {
                    $c = 1;
                    foreach ($cajas as $cj) {
                        $abierta    = intval($cj->estado_caja) === 1;
                        $diferencia = $cj->monto_caja - $cj->monto_apertura_caja;
                        $pdf->Cell(8,  5, $c++, 1, 0, 'C');
                        $pdf->Cell(26, 5, date('d/m/Y H:i', strtotime($cj->fecha_caja)), 1, 0, 'C');
                        $pdf->Cell(26, 5, $cj->caja_cierre_fecha ? date('d/m/Y H:i', strtotime($cj->caja_cierre_fecha)) : '-', 1, 0, 'C');
                        $pdf->Cell(16, 5, $abierta ? 'Abierta' : 'Cerrada', 1, 0, 'C');
                        $pdf->Cell(22, 5, 'S/ ' . number_format($cj->monto_apertura_caja, 2), 1, 0, 'R');
                        $pdf->Cell(22, 5, 'S/ ' . number_format($cj->total_ingresos_manuales, 2), 1, 0, 'R');
                        $pdf->Cell(22, 5, 'S/ ' . number_format($cj->total_anulaciones, 2), 1, 0, 'R');
                        $pdf->SetFont('Arial', 'B', 7);
                        $pdf->Cell(26, 5, 'S/ ' . number_format($cj->monto_caja, 2) . ($abierta ? ' *' : ''), 1, 0, 'R');
                        $pdf->SetFont('Arial', '', 7);
                        $pdf->Cell(22, 5, ($diferencia >= 0 ? '+' : '-') . 'S/ ' . number_format(abs($diferencia), 2), 1, 1, 'R');
                    }
                    $pdf->SetFillColor(245, 245, 245);
                    $pdf->SetFont('Arial', 'I', 6);
                    $pdf->Cell(190, 4, '(*) Caja aun abierta: se muestra el saldo actual en lugar del monto de cierre.', 1, 1, 'L', true);
                } else {
                    $pdf->Cell(190, 5, 'No hay cajas abiertas en este periodo.', 1, 1, 'C');
                }
                $pdf->Ln(5);
            }

            // ── RESUMEN FINAL ─────────────────────────────────────────────────────
            $pdf->SetFillColor(232, 232, 232);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(150, 6, 'Total Ingresos del Periodo:', 1, 0, 'R', true);
            $pdf->Cell(40,  6, 'S/ ' . number_format($total_ingresos, 2), 1, 1, 'R', true);
            if ($total_comisiones > 0) {
                $pdf->Cell(150, 6, 'Comisiones Yape / Plin por préstamos entregados:', 1, 0, 'R', true);
                $pdf->Cell(40,  6, 'S/ ' . number_format($total_comisiones, 2), 1, 1, 'R', true);
            }
            $pdf->Cell(150, 6, 'Total Egresos del Periodo (Capital):',  1, 0, 'R', true);
            $pdf->Cell(40,  6, 'S/ ' . number_format($total_egresos, 2), 1, 1, 'R', true);
            $pdf->Cell(150, 6, 'Total Egresos del Periodo (Capital + Interes):', 1, 0, 'R', true);
            $pdf->Cell(40,  6, 'S/ ' . number_format($total_capital_interes, 2), 1, 1, 'R', true);
            if ($con_gastos) {
                $pdf->SetFillColor(253, 186, 116);
                $pdf->Cell(150, 6, 'Total Gastos de Empresa del Periodo:', 1, 0, 'R', true);
                $pdf->Cell(40,  6, 'S/ ' . number_format($total_gastos, 2), 1, 1, 'R', true);
            }

            if ($balance >= 0) {
                $pdf->SetFillColor(197, 224, 180);
            } else {
                $pdf->SetFillColor(255, 199, 206);
            }
            $pdf->SetFont('Arial', 'B', 11);
            $pdf->Cell(150, 8, 'BALANCE DEL PERIODO:', 1, 0, 'R', true);
            $pdf->Cell(40,  8, 'S/ ' . number_format($balance, 2), 1, 1, 'R', true);

            $pdf->Ln(4);
            $pdf->SetFont('Arial', 'I', 8);
            $pdf->Cell(190, 5, $texto_emision, 0, 1, 'R');

            if ($con_ingresos) {
                DesgloseMetodos::pdf($pdf, $desglose_metodos, 150, 40);
            }
            PdfFirma::bloque($pdf, 190, 'Responsable del reporte ' . $tipo_de_reporte);

            $pdf->Output('I', 'Reporte_' . ucfirst($tipo_de_reporte) . '_' . date('Ymd_His') . '.pdf');

        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
    }



}