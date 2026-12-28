<?php
require_once 'app/models/Archivo.php';

/**
 * Archivos adjuntos (tabla adjuntos):
 *   - 'garantia' : fotos del estado del bien dejado en garantía (id_referencia = id_prestamos)
 *   - 'pago'     : comprobante de un pago por Yape / Plin / transferencia (id_referencia = id_pago
 *                  de la primera fila de la operación, que es el número de recibo)
 *
 * Los archivos se guardan en uploads/adjuntos/<tipo>/<id_referencia>/ (acceso web bloqueado
 * por .htaccess) y solo se sirven por Prestamos/ver_adjunto/<id>, que exige sesión y permiso.
 * Eliminar es lógico (adjunto_estado = 0): el archivo se conserva.
 */
class Adjuntos
{
    const TIPOS     = array('garantia', 'pago');
    const FORMATOS  = array(
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'pdf'  => 'application/pdf',
    );
    const MAX_BYTES = 10485760; // 10 MB
    const BASE      = 'uploads/adjuntos';

    private $pdo;
    private $log;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    /**
     * Guarda los archivos enviados en $_FILES[$campo] (input múltiple: name="campo[]").
     * Devuelve los nombres de los archivos rechazados (formato o tamaño no válido).
     */
    public function guardar($campo, $tipo, $id_referencia, $id_usuario)
    {
        $rechazados = array();
        if (!in_array($tipo, self::TIPOS, true) || (int)$id_referencia <= 0) return $rechazados;
        if (empty($_FILES[$campo]['name'])) return $rechazados;

        // Admite input simple o múltiple
        $archivos = $_FILES[$campo];
        if (!is_array($archivos['name'])) {
            foreach ($archivos as $k => $v) $archivos[$k] = array($v);
        }

        $carpeta = self::BASE . '/' . $tipo . '/' . (int)$id_referencia;
        if (!is_dir($carpeta)) mkdir($carpeta, 0755, true);
        $this->proteger_carpeta();

        $finfo   = new finfo(FILEINFO_MIME_TYPE);
        $archivo = new Archivo();

        foreach ($archivos['name'] as $i => $nombre_original) {
            if ($nombre_original === '' || $archivos['error'][$i] === UPLOAD_ERR_NO_FILE) continue;

            $tmp  = $archivos['tmp_name'][$i];
            $peso = (int)$archivos['size'][$i];
            $ext  = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));

            // La extensión y el contenido real deben coincidir con un formato permitido
            $valido = $archivos['error'][$i] === UPLOAD_ERR_OK
                && is_uploaded_file($tmp)
                && $peso > 0 && $peso <= self::MAX_BYTES
                && isset(self::FORMATOS[$ext]);
            $mime = $valido ? $finfo->file($tmp) : '';
            if (!$valido || $mime !== self::FORMATOS[$ext]) {
                $rechazados[] = $nombre_original;
                continue;
            }

            $ruta = $carpeta . '/' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            // JPG/PNG se reducen a 1600 px como máximo; el resto se guarda tal cual
            $guardado = in_array($mime, array('image/jpeg', 'image/png'), true)
                ? $archivo->subir_imagen_comprimida($tmp, $ruta, false, 1600, 1600, 85)
                : move_uploaded_file($tmp, $ruta);
            if (!$guardado || !is_file($ruta)) {
                $rechazados[] = $nombre_original;
                continue;
            }

            try {
                $this->pdo->prepare('INSERT INTO adjuntos (adjunto_tipo, id_referencia, adjunto_nombre, adjunto_ruta,
                                        adjunto_mime, adjunto_tamanho, id_usuario, adjunto_fecha, adjunto_estado)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)')
                    ->execute(array($tipo, (int)$id_referencia, mb_substr(basename($nombre_original), 0, 255),
                                    $ruta, $mime, filesize($ruta), $id_usuario ?: null, date('Y-m-d H:i:s')));
            } catch (Throwable $e) {
                $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
                $rechazados[] = $nombre_original;
            }
        }
        return $rechazados;
    }

    /** Adjuntos activos de una referencia. */
    public function listar($tipo, $id_referencia)
    {
        try {
            $stm = $this->pdo->prepare('SELECT * FROM adjuntos WHERE adjunto_tipo = ? AND id_referencia = ?
                                        AND adjunto_estado = 1 ORDER BY id_adjunto');
            $stm->execute(array($tipo, (int)$id_referencia));
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return array();
        }
    }

    /**
     * Comprobantes de la operación a la que pertenece un pago. Un cobro de varias cuotas
     * genera varias filas en "pagos" con el mismo pago_mt; el comprobante se guarda con el
     * id_pago más bajo de la operación (el N° de recibo).
     */
    public function listar_comprobantes_pago($id_pago)
    {
        try {
            $sql = "SELECT a.* FROM adjuntos a
                    WHERE a.adjunto_tipo = 'pago' AND a.adjunto_estado = 1
                      AND a.id_referencia = (
                          SELECT COALESCE(MIN(p2.id_pago), ?)
                          FROM pagos p1
                          LEFT JOIN pagos p2 ON p2.pago_mt = p1.pago_mt AND p2.id_prestamo = p1.id_prestamo
                          WHERE p1.id_pago = ?
                      )
                    ORDER BY a.id_adjunto";
            $stm = $this->pdo->prepare($sql);
            $stm->execute(array((int)$id_pago, (int)$id_pago));
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return array();
        }
    }

    public function obtener($id_adjunto)
    {
        try {
            $stm = $this->pdo->prepare('SELECT * FROM adjuntos WHERE id_adjunto = ? AND adjunto_estado = 1');
            $stm->execute(array((int)$id_adjunto));
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return null;
        }
    }

    public function eliminar($id_adjunto)
    {
        try {
            $this->pdo->prepare('UPDATE adjuntos SET adjunto_estado = 0 WHERE id_adjunto = ?')
                ->execute(array((int)$id_adjunto));
            return 1;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }

    /** Envía el archivo al navegador (imágenes y PDF en línea). */
    public function servir($id_adjunto)
    {
        $adj  = $this->obtener($id_adjunto);
        $ruta = $adj ? realpath($adj->adjunto_ruta) : false;
        $base = realpath(self::BASE);
        if (!$ruta || !$base || strpos($ruta, $base . DIRECTORY_SEPARATOR) !== 0) {
            http_response_code(404);
            echo 'Archivo no encontrado';
            return;
        }
        $nombre = str_replace(array('"', "\r", "\n"), '', $adj->adjunto_nombre);
        header('Content-Type: ' . $adj->adjunto_mime);
        header('Content-Length: ' . filesize($ruta));
        header('Content-Disposition: inline; filename="' . $nombre . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0');
        readfile($ruta);
    }

    /** Bloquea el acceso web directo a la carpeta de adjuntos. */
    private function proteger_carpeta()
    {
        $htaccess = self::BASE . '/.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Require all denied\n");
        }
    }
}
