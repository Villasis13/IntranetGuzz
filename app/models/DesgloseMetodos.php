<?php
/**
 * Desglose de ingresos por método de pago (Efectivo / Yape / Plin / Transferencia...).
 *
 * Todo ingreso se registraba en caja como si fuera efectivo. Este desglose separa el dinero
 * físico del dinero digital, para que el arqueo y los reportes muestren cuánto efectivo debe
 * haber realmente en caja y cuánto entró por cuentas (Yape, Plin, transferencias).
 */
class DesgloseMetodos
{
    /** Métodos que siempre se muestran, cada uno por separado (aunque estén en cero). */
    const BASE = array('Efectivo', 'Yape', 'Plin', 'Transferencia');

    /** Colores por método para distinguirlos a simple vista (Yape morado, Plin celeste). */
    const COLORES = array(
        'efectivo'      => array('#198754', '#ffffff'),
        'yape'          => array('#742284', '#ffffff'),
        'plin'          => array('#00b4d8', '#ffffff'),
        'transferencia' => array('#0d6efd', '#ffffff'),
    );

    /** Badge HTML del método de pago. */
    public static function badge($nombre)
    {
        $nombre = trim((string)$nombre);
        if ($nombre === '') return '<span class="text-muted">—</span>';
        $c = self::COLORES[mb_strtolower($nombre, 'UTF-8')] ?? array('#6c757d', '#ffffff');
        return '<span class="badge" style="background:' . $c[0] . ';color:' . $c[1] . ';">'
            . htmlspecialchars(mb_convert_case($nombre, MB_CASE_TITLE, 'UTF-8')) . '</span>';
    }

    /**
     * @param array  $filas       pagos con metodo_pago_nombre
     * @param string $campo_monto propiedad con el monto (ingreso_display, pago_monto...)
     * @return array ['metodos' => [nombre => monto], 'efectivo' => float, 'digital' => float]
     */
    public static function calcular($filas, $campo_monto)
    {
        $metodos = array_fill_keys(self::BASE, 0);
        foreach ((array)$filas as $f) {
            $nombre = trim((string)($f->metodo_pago_nombre ?? ''));
            $nombre = $nombre !== '' ? mb_convert_case($nombre, MB_CASE_TITLE, 'UTF-8') : 'Efectivo';
            $metodos[$nombre] = ($metodos[$nombre] ?? 0) + floatval($f->$campo_monto ?? 0);
        }
        // Efectivo primero, luego el resto por nombre
        uksort($metodos, function ($a, $b) {
            if (self::es_efectivo($a)) return -1;
            if (self::es_efectivo($b)) return 1;
            return strcmp($a, $b);
        });

        $efectivo = 0;
        $digital  = 0;
        foreach ($metodos as $nombre => $monto) {
            if (self::es_efectivo($nombre)) $efectivo += $monto;
            else $digital += $monto;
        }
        return array('metodos' => $metodos, 'efectivo' => round($efectivo, 2), 'digital' => round($digital, 2));
    }

    public static function es_efectivo($nombre)
    {
        return mb_strtolower(trim($nombre), 'UTF-8') === 'efectivo';
    }

    /** Une dos desgloses (p. ej. cuotas + amortizaciones). */
    public static function sumar($a, $b)
    {
        $metodos = $a['metodos'];
        foreach ($b['metodos'] as $n => $m) $metodos[$n] = ($metodos[$n] ?? 0) + $m;
        uksort($metodos, function ($x, $y) {
            if (self::es_efectivo($x)) return -1;
            if (self::es_efectivo($y)) return 1;
            return strcmp($x, $y);
        });
        return array(
            'metodos'  => $metodos,
            'efectivo' => round($a['efectivo'] + $b['efectivo'], 2),
            'digital'  => round($a['digital'] + $b['digital'], 2),
        );
    }

    /**
     * Efectivo y digital del turno de caja. La usan la pantalla y el PDF del arqueo.
     *
     * Los préstamos salen por el método con que se entregaron (sin registrar = efectivo) y por lo
     * que recibió el cliente: la comisión Yape / Plin se queda en la cuenta. Los anulados no cuentan.
     * efectivo_fisico + digital_neto = saldo de caja del turno.
     */
    public static function arqueo($apertura, $manuales, $gastos, $pagos, $amortizaciones, $ventas, $prestamos)
    {
        $vigentes = array_filter((array)$prestamos, function ($p) { return intval($p->prestamo_estado) !== 5; });
        $ingresos = self::sumar(
            self::sumar(self::calcular($pagos, 'ingreso_display'), self::calcular($amortizaciones, 'ingreso_display')),
            self::calcular($ventas, 'venta_pago_monto')
        );
        $salidas  = self::calcular($vigentes, 'desembolso_neto');
        $comisiones = 0;
        foreach ($vigentes as $p) $comisiones += floatval($p->prestamo_comision);
        return array(
            'ingresos'        => $ingresos,
            'salidas'         => $salidas,
            'comisiones'      => round($comisiones, 2),
            'efectivo_fisico' => round($apertura + $manuales + $ingresos['efectivo'] - $salidas['efectivo'] - $gastos, 2),
            'digital_neto'    => round($ingresos['digital'] - $salidas['digital'], 2),
        );
    }

    /** Tabla del desglose en un PDF (FPDF). $arqueo: resultado de arqueo(), agrega las salidas por préstamos. */
    public static function pdf($pdf, $desglose, $ancho_etiqueta, $ancho_valor, $arqueo = null)
    {
        $pdf->Ln(3);
        $pdf->SetFillColor(220, 230, 245);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell($ancho_etiqueta + $ancho_valor, 6, 'Ingresos por método de pago (efectivo y digital por separado)', 1, 1, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        if (array_sum($desglose['metodos']) == 0) {
            $pdf->Cell($ancho_etiqueta + $ancho_valor, 6, 'Sin ingresos por cobros en este periodo.', 1, 1, 'C');
        }
        foreach ($desglose['metodos'] as $nombre => $monto) {
            $pdf->Cell($ancho_etiqueta, 6, $nombre . (self::es_efectivo($nombre) ? ' (dinero físico)' : ' (cuenta / digital)'), 1, 0, 'R');
            $pdf->Cell($ancho_valor, 6, 'S/ ' . number_format($monto, 2), 1, 1, 'R');
        }
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor(255, 243, 205);
        $pdf->Cell($ancho_etiqueta, 6, 'Total en efectivo:', 1, 0, 'R', true);
        $pdf->Cell($ancho_valor, 6, 'S/ ' . number_format($desglose['efectivo'], 2), 1, 1, 'R', true);
        $pdf->SetFillColor(220, 235, 255);
        $pdf->Cell($ancho_etiqueta, 6, 'Total digital (Yape + Plin + Transferencia):', 1, 0, 'R', true);
        $pdf->Cell($ancho_valor, 6, 'S/ ' . number_format($desglose['digital'], 2), 1, 1, 'R', true);
        if ($arqueo !== null) {
            $pdf->SetFillColor(253, 226, 226);
            $pdf->Cell($ancho_etiqueta + $ancho_valor, 6, 'Préstamos entregados, según de dónde salió el dinero (monto recibido por el cliente)', 1, 1, 'L', true);
            $pdf->SetFont('Arial', '', 9);
            foreach ($arqueo['salidas']['metodos'] as $nombre => $monto) {
                $pdf->Cell($ancho_etiqueta, 6, $nombre . (self::es_efectivo($nombre) ? ' (dinero físico)' : ' (cuenta / digital)'), 1, 0, 'R');
                $pdf->Cell($ancho_valor, 6, 'S/ ' . number_format($monto, 2), 1, 1, 'R');
            }
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->SetFillColor(220, 235, 255);
            $pdf->Cell($ancho_etiqueta, 6, 'Movimiento neto en cuentas (digital que entró - digital que salió):', 1, 0, 'R', true);
            $pdf->Cell($ancho_valor, 6, 'S/ ' . number_format($arqueo['digital_neto'], 2), 1, 1, 'R', true);
            $pdf->SetFillColor(197, 224, 180);
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->Cell($ancho_etiqueta, 7, 'EFECTIVO FÍSICO QUE DEBE HABER EN CAJA:', 1, 0, 'R', true);
            $pdf->Cell($ancho_valor, 7, 'S/ ' . number_format($arqueo['efectivo_fisico'], 2), 1, 1, 'R', true);
        }
        $pdf->SetFont('Arial', '', 9);
    }
}
