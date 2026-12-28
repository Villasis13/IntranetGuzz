<?php
/**
 * SIMULACIÓN DE FLUJOS CON FECHAS CUMPLIDAS
 *
 * Crea clientes y préstamos de prueba en una COPIA de la base de datos y "adelanta el tiempo"
 * corriendo hacia atrás todas las fechas de cada préstamo (emisión, cuotas, pagos, renovaciones
 * y movimientos): para el sistema es lo mismo que si esos días ya hubieran pasado.
 * Luego verifica saldos, interés por plazo vencido, amortización, pase automático a recuperación,
 * listas y reportes (que cuadren con lo cobrado y que Yape y Plin salgan por separado).
 * Al final aplica las reglas a TODOS los préstamos de la copia, para ver el efecto en datos reales.
 *
 * Uso (solo consola, nunca desde el navegador):
 *   1) Copia de la BD:   mysqldump guzz_bd | mysql guzz_bd_sim
 *      y aplicar en la copia las migraciones de bd/migraciones (EJECUTAR_TODAS + las posteriores)
 *   2) php tests/simular_flujos.php guzz_bd_sim
 *
 * Por seguridad solo corre sobre bases cuyo nombre termina en "_sim".
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$db = $argv[1] ?? 'guzz_bd_sim';
if (!preg_match('/_sim$/', $db)) {
    fwrite(STDERR, "Solo se ejecuta sobre una copia de la base cuyo nombre termine en _sim (recibido: $db)\n");
    exit(1);
}

chdir(dirname(__DIR__));
define('_DB_', $db);
error_reporting(E_ALL & ~E_WARNING & ~E_DEPRECATED);   // globals.php vuelve a definir _DB_: se ignora
require 'core/globals.php';
error_reporting(E_ALL & ~E_DEPRECATED);
$_SERVER['REMOTE_ADDR'] = 'simulacion';
$_SESSION = array();

require 'app/models/Log.php';
require 'core/Database.php';
require 'app/models/Validar.php';
require 'app/models/Encriptar.php';
require 'app/models/Sesion.php';
require 'app/controllers/CobrosController.php';
require_once 'app/models/Reporte.php';
require_once 'app/models/DesgloseMetodos.php';

$pdo = Database::getConnection();
$cobros = new Cobros();
$prestamos_m = new Prestamos();
$clientes_m = new Clientes();
$ctrl = new CobrosController();

// ---------------------------------------------------------------------------------------------
// Preparación de la copia
// ---------------------------------------------------------------------------------------------
$id_usuario = (int)$pdo->query('SELECT id_usuario FROM usuarios ORDER BY id_usuario LIMIT 1')->fetchColumn();
$_SESSION['c_u'] = (new Encriptar())->encriptar((string)$id_usuario, _FULL_KEY_);

// En la copia el interés por plazo vencido aplica a cualquier fecha (los préstamos de prueba se corren al pasado).
// Se guarda el valor real para la sección 9.
$interes_desde_real = $pdo->query("SELECT sistema_parametro_valor FROM sistema_parametros WHERE sistema_parametro_clave = 'interes_atraso_desde'")->fetchColumn();
$pdo->exec("UPDATE sistema_parametros SET sistema_parametro_valor = '2000-01-01' WHERE sistema_parametro_clave = 'interes_atraso_desde'");

// Caja abierta para cobrar
$caja = $pdo->query('SELECT * FROM caja ORDER BY id_caja DESC LIMIT 1')->fetch();
if (!$caja || intval($caja->estado_caja) !== 1) {
    $cols = $pdo->query('SHOW COLUMNS FROM caja')->fetchAll(PDO::FETCH_COLUMN);
    $datos = array('fecha_caja' => date('Y-m-d H:i:s'), 'monto_caja' => 100000, 'estado_caja' => 1, 'monto_apertura_caja' => 100000);
    foreach (array_keys($datos) as $k) if (!in_array($k, $cols, true)) unset($datos[$k]);
    $pdo->prepare('INSERT INTO caja (' . implode(',', array_keys($datos)) . ') VALUES (' . implode(',', array_fill(0, count($datos), '?')) . ')')
        ->execute(array_values($datos));
}

$metodos = array();
foreach ($pdo->query('SELECT * FROM metodos_pago')->fetchAll() as $m) $metodos[mb_strtolower($m->metodo_pago_nombre)] = (int)$m->id_metodo_pago;

// ---------------------------------------------------------------------------------------------
// Utilidades
// ---------------------------------------------------------------------------------------------
$ok = 0; $fallas = 0;
function check($desc, $cond, $detalle = '') {
    global $ok, $fallas;
    if ($cond) { $ok++; echo "   [OK]    $desc\n"; }
    else { $fallas++; echo "   [FALLA] $desc" . ($detalle !== '' ? "  →  $detalle" : '') . "\n"; }
}
function igual($a, $b) { return abs(round($a, 2) - round($b, 2)) < 0.011; }
function titulo($t) { echo "\n== $t ==\n"; }

function crear_cliente($sufijo, $fecha_registro = null) {
    global $pdo;
    $dni = '9' . str_pad((string)mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
    $pdo->prepare('INSERT INTO clientes (cliente_dni, cliente_apellido_paterno, cliente_apellido_materno, cliente_nombre,
                   cliente_direccion, cliente_celular, cliente_credito, cliente_estado, cliente_fecha)
                   VALUES (?, ?, ?, ?, ?, ?, 10000, 1, ?)')
        ->execute([$dni, 'SIMULACION', $sufijo, 'PRUEBA', 'Dirección de prueba', '900000000', $fecha_registro ?: date('Y-m-d')]);
    return (int)$pdo->lastInsertId();
}

// Mismo cálculo que PrestamosController::guardar_prestamo (capital + interés, cuotas redondeadas al décimo)
function crear_prestamo($id_cliente, $monto, $tasa, $tipo = 'Mensual', $num_cuotas = 1, $plazo_dias = 30) {
    global $pdo, $cobros, $id_usuario;
    $hoy = date('Y-m-d');
    $total = $monto + $monto * $tasa / 100;
    $fechas = array();
    $f = new DateTime($hoy);
    for ($i = 0; $i < $num_cuotas; $i++) {
        $f->add(new DateInterval($tipo === 'Mensual' ? "P{$plazo_dias}D" : ($tipo === 'Semanal' ? 'P7D' : 'P1D')));
        if ($f->format('w') == 0) $f->add(new DateInterval('P1D'));
        $fechas[] = $f->format('Y-m-d');
    }
    $pdo->prepare('INSERT INTO prestamos (id_cliente, id_usuario, prestamo_monto, prestamo_interes, prestamo_tipo_pago,
                   prestamo_num_cuotas, prestamo_plazo_dias, prestamo_fecha_emision, prestamo_fecha_sistema, prestamo_fecha_inicio,
                   prestamo_prox_cobro, prestamo_monto_interes, prestamo_saldo_pagar, prestamo_capital_pendiente,
                   prestamo_interes_pendiente, prestamo_garantia, prestamo_garante, prestamo_estado, prestamo_motivo,
                   prestamo_comentario, prestamo_domingo, prestamo_mt)
                   VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?, ?, ?, \'\', \'\', 1, \'SIMULACION\', \'\', \'no\', ?)')
        ->execute([$id_cliente, $id_usuario, $monto, $tasa, $tipo, $num_cuotas, $tipo === 'Mensual' ? $plazo_dias : null,
                   $hoy, $fechas[0], ceil($monto * $tasa / 100), $total, $monto, round($monto * $tasa / 100, 2), microtime(true)]);
    $id = (int)$pdo->lastInsertId();
    $cobros->registrar_movimiento($id, 'desembolso', 0, 0, 'Préstamo de simulación', null, $id_usuario);
    $cuota = ceil($total / $num_cuotas * 10) / 10;
    $acum = 0;
    foreach ($fechas as $i => $fecha) {
        $m = ($i === $num_cuotas - 1) ? round($total - $acum, 2) : $cuota;
        $acum += $m;
        $pdo->prepare('INSERT INTO pagos_diarios (id_prestamos, pago_diario_monto, pago_diario_fecha, pago_diario_estado) VALUES (?, ?, ?, 1)')
            ->execute([$id, $m, $fecha]);
    }
    return $id;
}

// "Adelanta el tiempo" $dias días para un préstamo: corre al pasado todas sus fechas
function viajar($id, $dias) {
    global $pdo;
    $d = (int)$dias;
    $pdo->exec("UPDATE prestamos SET prestamo_fecha_emision = prestamo_fecha_emision - INTERVAL $d DAY,
                    prestamo_fecha_sistema = prestamo_fecha_sistema - INTERVAL $d DAY,
                    prestamo_fecha_inicio = prestamo_fecha_inicio - INTERVAL $d DAY,
                    prestamo_prox_cobro = prestamo_prox_cobro - INTERVAL $d DAY,
                    prestamo_fecha_recuperacion = prestamo_fecha_recuperacion - INTERVAL $d DAY
                WHERE id_prestamos = $id");
    $pdo->exec("UPDATE pagos_diarios SET pago_diario_fecha = pago_diario_fecha - INTERVAL $d DAY WHERE id_prestamos = $id");
    $pdo->exec("UPDATE pagos SET pago_fecha = pago_fecha - INTERVAL $d DAY WHERE id_prestamo = $id");
    $pdo->exec("UPDATE prestamos_renovaciones SET prestamo_renovacion_vencimiento = prestamo_renovacion_vencimiento - INTERVAL $d DAY,
                    prestamo_renovacion_nuevo_vencimiento = prestamo_renovacion_nuevo_vencimiento - INTERVAL $d DAY,
                    prestamo_renovacion_fecha = prestamo_renovacion_fecha - INTERVAL $d DAY WHERE id_prestamos = $id");
    $pdo->exec("UPDATE prestamos_movimientos SET prestamo_movimiento_fecha = prestamo_movimiento_fecha - INTERVAL $d DAY WHERE id_prestamos = $id");
}

function prestamo($id) {
    global $pdo;
    $s = $pdo->prepare('SELECT * FROM prestamos WHERE id_prestamos = ?');
    $s->execute([$id]);
    return $s->fetch();
}
function cuotas_pendientes($id) {
    global $pdo;
    $s = $pdo->prepare('SELECT * FROM pagos_diarios WHERE id_prestamos = ? AND pago_diario_estado = 1 ORDER BY pago_diario_fecha, id_pago_diario');
    $s->execute([$id]);
    return $s->fetchAll();
}
function llamar($metodo, $post) {
    global $ctrl;
    $_POST = $post;
    $_FILES = array();
    ob_start();
    $ctrl->$metodo();
    $r = json_decode(ob_get_clean());
    return $r->result ?? $r;
}
function pagar($id, $metodo, $monto_recibido = null, $ids = null) {
    global $metodos, $cobros;
    // Igual que la pantalla Cobros/pagar: al abrirla se aplica el interés vencido y luego se elige la cuota
    $cobros->aplicar_intereses_vencidos($id);
    if ($ids === null) $ids = array_map(fn($c) => $c->id_pago_diario, array_slice(cuotas_pendientes($id), 0, 1));
    return llamar('guardar_pago', array('id_prestamo' => $id, 'id_pagos' => $ids, 'pago_metodo' => $metodos[$metodo],
        'monto_recibido' => $monto_recibido, 'monto_vuelto' => 0));
}
function amortizar($id, $monto, $metodo = 'efectivo') {
    global $metodos;
    return llamar('guardar_amortizacion', array('id_prestamo' => $id, 'monto_amortizar' => $monto, 'pago_metodo' => $metodos[$metodo]));
}
function saldo($id) { $p = prestamo($id); return round(floatval($p->prestamo_saldo_pagar), 2); }

$caja_inicial = floatval($pdo->query('SELECT monto_caja FROM caja ORDER BY id_caja DESC LIMIT 1')->fetchColumn());
$cobrado_hoy = array();   // id_pago => monto, para cuadrar con reportes y caja

// =============================================================================================
titulo('1. Interés por plazo vencido: 100 al 16% mensual sin pagar (116 → 132 → 148)');
$c1 = crear_cliente('ESC1');
$p1 = crear_prestamo($c1, 100, 16);
check('Al otorgar debe 116', igual(saldo($p1), 116), saldo($p1));
viajar($p1, 31); $cobros->aplicar_intereses_vencidos($p1);
check('Pasó el 1er mes sin pagar: debe 132 (16% sobre capital 100)', igual(saldo($p1), 132), saldo($p1));
viajar($p1, 30); $cobros->aplicar_intereses_vencidos($p1);
check('Pasó el 2do mes sin pagar: debe 148', igual(saldo($p1), 148), saldo($p1));
$pp = prestamo($p1);
check('El capital sigue en 100 (el interés no se capitaliza)', igual($pp->prestamo_capital_pendiente, 100), $pp->prestamo_capital_pendiente);
$cp = cuotas_pendientes($p1);
check('Queda una cuota pendiente por 148 con vencimiento futuro', count($cp) === 1 && igual($cp[0]->pago_diario_monto, 148) && $cp[0]->pago_diario_fecha > date('Y-m-d'),
      count($cp) . ' cuotas / ' . ($cp[0]->pago_diario_monto ?? '-'));

// =============================================================================================
titulo('2. Amortización: 100 al 16% (116), amortiza 50 → capital 66; al vencer 66 + 16% = 76.56');
$c2 = crear_cliente('ESC2');
$p2 = crear_prestamo($c2, 100, 16);
$r = amortizar($p2, 50, 'yape');
check('Amortización registrada', ($r->code ?? 0) == 1, json_encode($r));
// (esta amortización no entra al cuadre del día: luego el préstamo se corre 31 días al pasado)
$pp = prestamo($p2);
check('Nuevo capital 66 (116 - 50), sin interés pendiente', igual($pp->prestamo_capital_pendiente, 66) && igual($pp->prestamo_interes_pendiente, 0),
      "capital {$pp->prestamo_capital_pendiente} / interés {$pp->prestamo_interes_pendiente}");
$pg = $pdo->query("SELECT * FROM pagos WHERE id_pago = " . (int)($r->id_pago ?? 0))->fetch();
check('El pago se registró como 16 de interés y 34 de capital', $pg && igual($pg->pago_interes, 16) && igual($pg->pago_capital, 34),
      $pg ? "interés {$pg->pago_interes} / capital {$pg->pago_capital}" : 'sin pago');
$cp = cuotas_pendientes($p2);
check('La cuota pendiente queda en 66', count($cp) === 1 && igual($cp[0]->pago_diario_monto, 66), $cp[0]->pago_diario_monto ?? '-');
viajar($p2, 31); $cobros->aplicar_intereses_vencidos($p2);
check('Venció sin pagar: debe 76.56 (16% sobre 66)', igual(saldo($p2), 76.56), saldo($p2));
$r = pagar($p2, 'plin');
check('Paga la cuota completa con Plin', ($r->code ?? 0) == 1, json_encode($r));
if (!empty($r->id_pago)) $cobrado_hoy[$r->id_pago] = 76.56;
$pp = prestamo($p2);
check('Préstamo cancelado (estado 2, saldo 0)', intval($pp->prestamo_estado) === 2 && igual($pp->prestamo_saldo_pagar, 0), "estado {$pp->prestamo_estado} saldo {$pp->prestamo_saldo_pagar}");
$t = $pdo->query("SELECT SUM(pago_capital) c, SUM(pago_interes) i, SUM(pago_monto) m FROM pagos WHERE id_prestamo = $p2")->fetch();
check('Total cobrado 126.56 = capital 100 + interés 26.56', igual($t->m, 126.56) && igual($t->c, 100) && igual($t->i, 26.56), "cobrado {$t->m} capital {$t->c} interés {$t->i}");

// =============================================================================================
titulo('3. Amortización con un mes vencido: debe 132, amortiza 50 → capital 82; al vencer 82 + 16% = 95.12');
$c3 = crear_cliente('ESC3');
$p3 = crear_prestamo($c3, 100, 16);
viajar($p3, 31); $cobros->aplicar_intereses_vencidos($p3);
$r = amortizar($p3, 50);
check('Amortización registrada', ($r->code ?? 0) == 1, json_encode($r));
$pp = prestamo($p3);
check('Cubre los 32 de interés y 18 de capital: capital 82', igual($pp->prestamo_capital_pendiente, 82) && igual($pp->prestamo_saldo_pagar, 82),
      "capital {$pp->prestamo_capital_pendiente} saldo {$pp->prestamo_saldo_pagar}");
viajar($p3, 31); $cobros->aplicar_intereses_vencidos($p3);
check('Venció otra vez: debe 95.12', igual(saldo($p3), 95.12), saldo($p3));

// =============================================================================================
titulo('4. Cuatro meses sin pagar → pasa solo a recuperación');
$c4 = crear_cliente('ESC4');
$p4 = crear_prestamo($c4, 100, 16);
viajar($p4, 100); $cobros->aplicar_intereses_vencidos($p4);
check('Con 100 días sin pagar sigue activo', intval(prestamo($p4)->prestamo_estado) === 1, prestamo($p4)->prestamo_estado);
$av = $cobros->avisos_recuperacion();
$en_aviso = array_filter($av['por_pasar'], fn($x) => (int)$x->id_prestamos === $p4);
check('…pero aparece en el aviso "pasará a recuperación"', count($en_aviso) === 1);
viajar($p4, 25); $cobros->aplicar_intereses_vencidos($p4);
$pp = prestamo($p4);
check('Con 125 días sin pagar pasó a recuperación (estado 3)', intval($pp->prestamo_estado) === 3, $pp->prestamo_estado);
check('Debe 180: 116 + 4 meses de interés (16 c/u) antes de pasar', igual($pp->prestamo_saldo_pagar, 180), $pp->prestamo_saldo_pagar);
check('Queda registrada la fecha de recuperación', !empty($pp->prestamo_fecha_recuperacion));
$mv = $pdo->query("SELECT COUNT(*) FROM prestamos_movimientos WHERE id_prestamos = $p4 AND prestamo_movimiento_tipo = 'recuperacion_automatica'")->fetchColumn();
check('Queda el movimiento "recuperación automática" en su historial', (int)$mv === 1, $mv);
$av = $cobros->avisos_recuperacion();
check('Aparece en el aviso de "enviados automáticamente"', count(array_filter($av['enviados'], fn($x) => (int)$x->id_prestamos === $p4)) === 1);
$r = pagar($p4, 'efectivo');
check('Ya no se puede cobrar como cuota (se cobra con abonos de recuperación)', ($r->code ?? 0) == 8, json_encode($r));
$cobros->aplicar_intereses_vencidos($p4);
check('En recuperación ya no se le suma interés por plazo vencido', igual(saldo($p4), 180), saldo($p4));

titulo('4b. Préstamo antiguo pero con un pago reciente → NO pasa a recuperación');
$c5 = crear_cliente('ESC4B');
$p5 = crear_prestamo($c5, 100, 16);
viajar($p5, 110);
$r = pagar($p5, 'efectivo', 20);  // abono parcial de 20
check('Abono parcial de 20 registrado', ($r->code ?? 0) == 1, json_encode($r));
viajar($p5, 20); $cobros->aplicar_intereses_vencidos($p5);
check('130 días desde el préstamo pero último pago hace 20 días: sigue activo', intval(prestamo($p5)->prestamo_estado) === 1, prestamo($p5)->prestamo_estado);

// =============================================================================================
titulo('5. Préstamo diario pagado completo con Yape, Plin y Efectivo + reportes');
$c6 = crear_cliente('ESC5');
$p6 = crear_prestamo($c6, 300, 20, 'Diario', 3);
$montos = array();
foreach (array('yape', 'plin', 'efectivo') as $met) {
    $cp = cuotas_pendientes($p6);
    $r = pagar($p6, $met);
    check("Cuota pagada con " . ucfirst($met), ($r->code ?? 0) == 1, json_encode($r));
    if (!empty($r->id_pago)) { $cobrado_hoy[$r->id_pago] = floatval($cp[0]->pago_diario_monto); $montos[$met] = floatval($cp[0]->pago_diario_monto); }
}
$pp = prestamo($p6);
check('Préstamo cancelado (estado 2)', intval($pp->prestamo_estado) === 2, $pp->prestamo_estado);
$t = $pdo->query("SELECT SUM(pago_capital) c, SUM(pago_interes) i FROM pagos WHERE id_prestamo = $p6")->fetch();
check('Pagos repartidos en capital 300 e interés 60', igual($t->c, 300) && igual($t->i, 60), "capital {$t->c} interés {$t->i}");
$lista = array_map(fn($x) => (int)$x->id_prestamos, $prestamos_m->listar_prestamos());
check('El cancelado no aparece en la lista de todos los préstamos', !in_array($p6, $lista, true));

$rep = array_values(array_filter((new Reporte())->reporte_fechas(date('Y-m-d'), date('Y-m-d')),
    fn($x) => isset($cobrado_hoy[$x->id_pago])));
check('El reporte del día trae todos los cobros de hoy de la simulación', count($rep) === count($cobrado_hoy), count($rep) . ' de ' . count($cobrado_hoy));
check('El total del reporte cuadra con lo cobrado', igual(array_sum(array_map(fn($x) => $x->pago_monto, $rep)), array_sum($cobrado_hoy)),
      array_sum(array_map(fn($x) => $x->pago_monto, $rep)) . ' vs ' . array_sum($cobrado_hoy));
$des = DesgloseMetodos::calcular($rep, 'pago_monto');
check('Yape y Plin salen por separado en el desglose', array_key_exists('Yape', $des['metodos']) && array_key_exists('Plin', $des['metodos']));
check('Yape = cuota ' . $montos['yape'], igual($des['metodos']['Yape'], $montos['yape']), $des['metodos']['Yape']);
check('Plin = cuota 76.56 + cuota ' . $montos['plin'], igual($des['metodos']['Plin'], 76.56 + $montos['plin']), $des['metodos']['Plin']);
$mes = array_values(array_filter((new Reporte())->reporte_mes((int)date('n')), fn($x) => isset($cobrado_hoy[$x->id_pago])));
check('El reporte mensual también los trae (solo del año actual)', count($mes) === count($cobrado_hoy), count($mes));

// =============================================================================================
titulo('6. Anulación: el préstamo anulado sale de la lista de todos los préstamos');
$c7 = crear_cliente('ESC6');
$p7 = crear_prestamo($c7, 200, 10);
$_POST = array('id_prestamo' => $p7);
ob_start(); $ctrl->anular(); $r = json_decode(ob_get_clean());
check('Préstamo anulado', ($r->codigo ?? 0) == 1, json_encode($r));
$lista = array_map(fn($x) => (int)$x->id_prestamos, $prestamos_m->listar_prestamos());
check('El anulado no aparece en la lista', !in_array($p7, $lista, true));
check('Los préstamos activos de la simulación sí aparecen', in_array($p1, $lista, true) && in_array($p3, $lista, true));
check('El préstamo en recuperación sigue en la lista', in_array($p4, $lista, true));

// =============================================================================================
titulo('7. Clientes sin actividad en 6 meses');
$c8 = crear_cliente('ESC7', date('Y-m-d', strtotime('-7 months')));
$c9 = crear_cliente('ESC7B', date('Y-m-d', strtotime('-7 months')));
$p9 = crear_prestamo($c9, 100, 10);
$inactivos = $clientes_m->clientes_sin_actividad();
check('Cliente registrado hace 7 meses sin préstamos: marcado sin actividad', array_key_exists($c8, $inactivos));
check('Cliente antiguo con un préstamo de hoy: no está marcado', !array_key_exists($c9, $inactivos));
viajar($p9, 200);
$inactivos = $clientes_m->clientes_sin_actividad();
check('Su último préstamo fue hace 200 días: ahora sí está marcado', array_key_exists($c9, $inactivos));

// =============================================================================================
titulo('8. Caja: el dinero cobrado entró a la caja');
$caja_final = floatval($pdo->query('SELECT monto_caja FROM caja ORDER BY id_caja DESC LIMIT 1')->fetchColumn());
$todos_pagos = floatval($pdo->query("SELECT COALESCE(SUM(pago_monto), 0) FROM pagos p INNER JOIN prestamos pr ON pr.id_prestamos = p.id_prestamo
                                      WHERE pr.prestamo_motivo = 'SIMULACION'")->fetchColumn());
// La caja también recibe la devolución del préstamo anulado (capital 200); la simulación no descuenta los desembolsos
check('Caja = inicial + cobros + devolución por anulación', igual($caja_final, $caja_inicial + $todos_pagos + 200),
      "caja $caja_final, esperado " . ($caja_inicial + $todos_pagos + 200));

// =============================================================================================
titulo('9. Fechas cumplidas sobre TODOS los préstamos reales de la copia');
// Con la fecha de corte real del interés por plazo vencido (como en producción)
$pdo->prepare("UPDATE sistema_parametros SET sistema_parametro_valor = ? WHERE sistema_parametro_clave = 'interes_atraso_desde'")
    ->execute([$interes_desde_real]);
$antes = $pdo->query("SELECT prestamo_estado, COUNT(*) n FROM prestamos WHERE prestamo_motivo <> 'SIMULACION' GROUP BY prestamo_estado")->fetchAll(PDO::FETCH_KEY_PAIR);
$aplicados = $cobros->aplicar_intereses_vencidos();
$despues = $pdo->query("SELECT prestamo_estado, COUNT(*) n FROM prestamos WHERE prestamo_motivo <> 'SIMULACION' GROUP BY prestamo_estado")->fetchAll(PDO::FETCH_KEY_PAIR);
$nombres = array(1 => 'Activos', 2 => 'Cancelados', 3 => 'En recuperación', 4 => 'Recuperación cancelada', 5 => 'Anulados');
echo "   Periodos de interés aplicados hoy a préstamos reales: $aplicados\n";
foreach ($nombres as $e => $n) printf("   %-24s antes %3d  ahora %3d\n", $n, $antes[$e] ?? 0, $despues[$e] ?? 0);
$movidos = $pdo->query("SELECT COUNT(*) FROM prestamos_movimientos m INNER JOIN prestamos p ON p.id_prestamos = m.id_prestamos
                         WHERE m.prestamo_movimiento_tipo = 'recuperacion_automatica' AND p.prestamo_motivo <> 'SIMULACION'")->fetchColumn();
echo "   Préstamos reales que pasarían hoy solos a recuperación: $movidos\n";

// Cuadre general: saldo = capital + interés y cuotas pendientes = saldo en todos los activos
$descuadres = $pdo->query('SELECT p.id_prestamos, p.prestamo_saldo_pagar s, p.prestamo_capital_pendiente + p.prestamo_interes_pendiente ci,
                                  (SELECT COALESCE(SUM(pago_diario_monto), 0) FROM pagos_diarios pd WHERE pd.id_prestamos = p.id_prestamos AND pd.pago_diario_estado = 1) cuotas
                           FROM prestamos p WHERE p.prestamo_estado = 1 AND p.prestamo_saldo_pagar > 0')->fetchAll();
$mal_ci = array_filter($descuadres, fn($x) => !igual($x->s, $x->ci));
$mal_cuotas = array_filter($descuadres, fn($x) => !igual($x->s, $x->cuotas));
check('Saldo = capital + interés en todos los préstamos activos', empty($mal_ci), 'préstamos: ' . implode(', ', array_map(fn($x) => $x->id_prestamos, $mal_ci)));
check('Suma de cuotas pendientes = saldo en todos los préstamos activos', empty($mal_cuotas),
      count($mal_cuotas) . ' préstamo(s): ' . implode(', ', array_map(fn($x) => "#{$x->id_prestamos} saldo {$x->s} cuotas {$x->cuotas}", array_slice($mal_cuotas, 0, 8))));

echo "\nResultado: $ok correctos, $fallas con falla.\n";
exit($fallas > 0 ? 1 : 0);
