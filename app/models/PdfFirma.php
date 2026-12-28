<?php
/**
 * Bloque de firma para los reportes PDF (arqueo, reportes generales, ventas, recuperaciones).
 *
 * Para supervisión y cuadre del flujo de dinero, cada reporte lleva al final:
 * línea de firma, nombre completo y cargo (rol) del usuario que lo emite,
 * y la fecha y hora exactas en que se generó.
 *
 * Los datos salen de la sesión (Sesion::guardar_sesion los guarda encriptados).
 * Las celdas de FPDF de este proyecto ya convierten UTF-8, así que se pasan tal cual.
 */
class PdfFirma
{
    /** [nombre completo, cargo] del usuario en sesión. */
    public static function datos_usuario()
    {
        $nombre = '';
        $cargo  = '';
        try {
            $enc = new Encriptar();
            $leer = function ($clave) use ($enc) {
                return isset($_SESSION[$clave]) ? trim((string)$enc->desencriptar($_SESSION[$clave], _FULL_KEY_)) : '';
            };
            $nombre = trim(preg_replace('/\s+/', ' ', $leer('p_n') . ' ' . $leer('p_p') . ' ' . $leer('p_m')));
            if ($nombre === '') $nombre = $leer('_n');
            $cargo = $leer('rn');
        } catch (Throwable $e) {
            // Sin datos de sesión: se dejan los valores por defecto
        }
        return array($nombre !== '' ? $nombre : 'Usuario del sistema', $cargo !== '' ? $cargo : '-');
    }

    /**
     * Dibuja el bloque de firma a todo el ancho útil.
     * @param FPDF   $pdf
     * @param float  $ancho  ancho útil de la página (180 o 190 según el reporte)
     * @param string $titulo texto sobre la firma, p. ej. "Responsable del arqueo"
     */
    public static function bloque($pdf, $ancho, $titulo = 'Responsable del reporte')
    {
        list($nombre, $cargo) = self::datos_usuario();
        date_default_timezone_set('America/Lima');

        // Que el bloque no quede partido entre dos hojas
        if ($pdf->GetY() + 42 > $pdf->GetPageHeight() - 15) {
            $pdf->AddPage();
        }

        $x = $pdf->GetX();
        $pdf->Ln(14);
        $mitad = $ancho / 2;

        // Línea de firma (izquierda) y datos de emisión (derecha)
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetX($x);
        $pdf->Cell($mitad, 5, '____________________________________', 0, 0, 'C');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell($mitad, 5, 'Fecha y hora de emisión', 0, 1, 'C');

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetX($x);
        $pdf->Cell($mitad, 5, 'Firma', 0, 0, 'C');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell($mitad, 5, date('d/m/Y') . '  -  ' . date('H:i:s'), 0, 1, 'C');

        $pdf->SetX($x);
        $pdf->Cell($mitad, 5, 'Nombre: ' . $nombre, 0, 0, 'C');
        $pdf->Cell($mitad, 5, '', 0, 1, 'C');

        $pdf->SetX($x);
        $pdf->Cell($mitad, 5, 'Cargo: ' . $cargo, 0, 0, 'C');
        $pdf->Cell($mitad, 5, '', 0, 1, 'C');

        $pdf->SetFont('Arial', 'I', 8);
        $pdf->SetX($x);
        $pdf->Cell($mitad, 5, $titulo, 0, 1, 'C');
    }
}
