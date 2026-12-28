<?php
/**
 * Marca visual de los préstamos con garantía, con garante o con ambos.
 *
 * El operador debe notar de un vistazo, sin revisar el detalle, si un préstamo tiene
 * garantía (bien en custodia), garante (persona que responde) o ambos. Se usa en la lista
 * de préstamos, Próximos Cobros, el historial del cliente y la pantalla de cobro.
 */
class EtiquetasPrestamo
{
    const COLORES = array(
        'garantia' => '#7c3aed', // morado: solo garantía
        'garante'  => '#0891b2', // turquesa: solo garante
        'ambos'    => '#db2777', // fucsia: garantía + garante
    );

    /** 'garantia' | 'garante' | 'ambos' | '' */
    public static function tipo($p)
    {
        $garantia = trim((string)($p->prestamo_garantia ?? '')) !== '';
        $garante  = !empty($p->prestamo_garante);
        if ($garantia && $garante) return 'ambos';
        if ($garantia) return 'garantia';
        if ($garante) return 'garante';
        return '';
    }

    /** Insignias HTML ("Garantía", "Garante" o "Garantía + Garante"). */
    public static function badges($p)
    {
        $tipo = self::tipo($p);
        if ($tipo === '') return '';
        $textos = array(
            'garantia' => '<i class="fa fa-shield"></i> Garantía',
            'garante'  => '<i class="fa fa-user"></i> Garante',
            'ambos'    => '<i class="fa fa-shield"></i> Garantía + <i class="fa fa-user"></i> Garante',
        );
        return '<span class="badge text-white" style="background:' . self::COLORES[$tipo] . ';font-size:0.72rem;">'
             . $textos[$tipo] . '</span>';
    }

    /** Borde izquierdo de color para la fila de la tabla (CSS inline). */
    public static function borde($p)
    {
        $tipo = self::tipo($p);
        return $tipo === '' ? '' : 'box-shadow: inset 6px 0 0 ' . self::COLORES[$tipo] . ';';
    }

    /** Leyenda de colores para poner bajo las tablas. */
    public static function leyenda()
    {
        $html = '<span class="me-3"><strong>Préstamo con:</strong></span>';
        foreach (array('garantia' => 'Garantía', 'garante' => 'Garante', 'ambos' => 'Garantía + Garante') as $k => $t) {
            $html .= '<span class="me-3" style="white-space:nowrap;"><span style="display:inline-block;width:14px;height:14px;border-radius:3px;vertical-align:middle;background:'
                   . self::COLORES[$k] . ';"></span> ' . $t . '</span>';
        }
        return $html;
    }
}
