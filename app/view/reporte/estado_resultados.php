<?php
/** @var array $er  resultado de EstadoResultados::calcular() */
$S = function ($n) { return 'S/ ' . number_format((float)$n, 2); };
$cart = $er['cartera'];
$ganancia = $er['utilidad_neta'] >= 0;
?>
<style>
    .er-kpi { border-radius: 12px; padding: 14px 16px; color: #fff; height: 100%; }
    .er-kpi small { opacity: .9; display: block; font-size: .78rem; text-transform: uppercase; letter-spacing: .4px; }
    .er-kpi b { font-size: 1.35rem; }
    .er-tabla td { padding: 6px 10px; }
    .er-ingreso  { background: #ecfdf5; }
    .er-gasto    { background: #fff7ed; }
    .er-perdida  { background: #fef2f2; }
    .er-total    { font-weight: 700; }
    .er-info     { color: #64748b; font-size: .85rem; }
</style>

<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:10px;">
        <h1 class="h3 mb-0 text-gray-800">Estado de Resultados y Gestión de Cartera</h1>
        <form method="POST" action="<?= _SERVER_ ?>Reporte/estado_resultados_pdf" target="_blank">
            <input type="hidden" name="desde" value="<?= htmlspecialchars($er['desde']) ?>">
            <input type="hidden" name="hasta" value="<?= htmlspecialchars($er['hasta']) ?>">
            <button type="submit" class="btn btn-danger"><i class="fa fa-file-pdf-o me-1"></i> Exportar PDF (con firma)</button>
        </form>
    </div>

    <!-- Periodo -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="POST" action="<?= _SERVER_ ?>Reporte/estado_resultados" class="row g-2 align-items-end" id="form_er">
                <div class="col-md-3">
                    <label class="form-label">Desde</label>
                    <input type="date" name="desde" id="er_desde" class="form-control" value="<?= htmlspecialchars($er['desde']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Hasta</label>
                    <input type="date" name="hasta" id="er_hasta" class="form-control" value="<?= htmlspecialchars($er['hasta']) ?>" required>
                </div>
                <div class="col-md-4">
                    <div class="btn-group btn-group-sm w-100" role="group">
                        <button type="button" class="btn btn-outline-secondary" onclick="er_periodo('hoy')">Hoy</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="er_periodo('mes')">Este mes</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="er_periodo('mes_anterior')">Mes anterior</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="er_periodo('anio')">Este año</button>
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fa fa-refresh me-1"></i> Calcular</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Indicadores -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg">
            <div class="er-kpi" style="background: <?= $ganancia ? '#15803d' : '#b91c1c' ?>;">
                <small><?= $ganancia ? 'Ganancia neta' : 'Pérdida neta' ?></small><b><?= $S($er['utilidad_neta']) ?></b>
            </div>
        </div>
        <div class="col-6 col-lg"><div class="er-kpi" style="background:#0f766e;"><small>Ingresos</small><b><?= $S($er['ingresos_total']) ?></b></div></div>
        <div class="col-6 col-lg"><div class="er-kpi" style="background:#ea580c;"><small>Gastos</small><b><?= $S($er['gastos_total']) ?></b></div></div>
        <div class="col-6 col-lg"><div class="er-kpi" style="background:#9f1239;"><small>Pérdidas de capital</small><b><?= $S($er['perdida_capital']) ?></b></div></div>
        <div class="col-6 col-lg"><div class="er-kpi" style="background:#1e3a8a;"><small>Índice de morosidad</small><b><?= number_format($cart['indice_morosidad'], 1) ?> %</b></div></div>
    </div>

    <div class="row g-4">
        <!-- ESTADO DE RESULTADOS -->
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header bg-primary py-3"><h6 class="m-0 font-weight-bold text-white">Estado de Resultados (Pérdidas y Ganancias)</h6></div>
                <div class="card-body p-0">
                    <table class="table er-tabla mb-0">
                        <tr class="er-ingreso er-total"><td>INGRESOS</td><td class="text-end"><?= $S($er['ingresos_total']) ?></td></tr>
                        <tr class="er-ingreso"><td class="ps-4">Intereses cobrados</td><td class="text-end"><?= $S($er['interes_cobrado']) ?></td></tr>
                        <tr class="er-ingreso"><td class="ps-4">Ventas de garantías</td><td class="text-end"><?= $S($er['ventas_garantias']) ?></td></tr>
                        <tr class="er-ingreso"><td class="ps-4">Otras ventas</td><td class="text-end"><?= $S($er['ventas_otros']) ?></td></tr>
                        <tr class="er-ingreso"><td class="ps-4">Comisiones Yape / Plin</td><td class="text-end"><?= $S($er['comisiones']) ?></td></tr>

                        <tr class="er-gasto er-total"><td>(−) GASTOS OPERATIVOS</td><td class="text-end"><?= $S($er['gastos_total']) ?></td></tr>
                        <?php foreach ($er['gastos_categorias'] as $g): ?>
                            <tr class="er-gasto"><td class="ps-4"><?= htmlspecialchars($g->categoria) ?> <span class="er-info">(<?= (int)$g->n ?>)</span></td>
                                <td class="text-end"><?= $S($g->total) ?></td></tr>
                        <?php endforeach; ?>

                        <tr class="er-perdida er-total"><td>(−) PÉRDIDAS DE CAPITAL</td><td class="text-end"><?= $S($er['perdida_capital']) ?></td></tr>
                        <tr class="er-perdida"><td class="ps-4">Capital condonado en descuentos</td><td class="text-end"><?= $S($er['capital_condonado_descuentos']) ?></td></tr>
                        <tr class="er-perdida"><td class="ps-4">Capital condonado en acuerdos de recuperación</td><td class="text-end"><?= $S($er['capital_condonado_acuerdos']) ?></td></tr>

                        <tr style="background: <?= $ganancia ? '#bbf7d0' : '#fecaca' ?>;" class="er-total">
                            <td style="font-size:1.05rem;">= <?= $ganancia ? 'GANANCIA' : 'PÉRDIDA' ?> NETA DEL PERIODO</td>
                            <td class="text-end" style="font-size:1.1rem;"><?= $S($er['utilidad_neta']) ?></td>
                        </tr>
                        <tr><td class="er-info">Margen neto</td><td class="text-end er-info"><?= number_format($er['margen_neto'], 1) ?> %</td></tr>
                    </table>
                    <div class="p-3 er-info">
                        <b>Informativo (no es dinero cobrado):</b><br>
                        Interés condonado (ingreso dejado de percibir): <?= $S($er['interes_condonado']) ?><br>
                        Intereses por plazo vencido generados: <?= $S($er['interes_mora_generado']) ?><br>
                        Recargos en acuerdos de recuperación: <?= $S($er['recargos_acuerdos']) ?>
                    </div>
                </div>
            </div>

            <!-- FLUJO DE DINERO -->
            <div class="card shadow mb-4">
                <div class="card-header py-3" style="background:#334155;"><h6 class="m-0 font-weight-bold text-white">Flujo de dinero del periodo</h6></div>
                <div class="card-body p-0">
                    <table class="table er-tabla mb-0">
                        <tr class="er-ingreso er-total"><td>Entradas</td><td class="text-end"><?= $S($er['flujo_entradas']) ?></td></tr>
                        <tr><td class="ps-4">Cobros de préstamos (<?= $er['cobros_n'] ?> pagos)</td><td class="text-end"><?= $S($er['cobrado_total']) ?></td></tr>
                        <tr><td class="ps-5 er-info">de ello, capital recuperado</td><td class="text-end er-info"><?= $S($er['capital_cobrado']) ?></td></tr>
                        <tr><td class="ps-5 er-info">de ello, abonos de recuperación</td><td class="text-end er-info"><?= $S($er['cobrado_recuperacion']) ?></td></tr>
                        <tr><td class="ps-4">Ventas cobradas</td><td class="text-end"><?= $S($er['ventas_cobradas']) ?></td></tr>
                        <tr><td class="ps-4">Comisiones Yape / Plin</td><td class="text-end"><?= $S($er['comisiones']) ?></td></tr>
                        <tr class="er-gasto er-total"><td>Salidas</td><td class="text-end"><?= $S($er['flujo_salidas']) ?></td></tr>
                        <tr><td class="ps-4">Préstamos otorgados (<?= $er['colocaciones_n'] ?>)</td><td class="text-end"><?= $S($er['colocaciones_capital']) ?></td></tr>
                        <tr><td class="ps-4">Gastos operativos</td><td class="text-end"><?= $S($er['gastos_total']) ?></td></tr>
                        <tr class="er-total"><td>Flujo neto</td><td class="text-end" style="color: <?= $er['flujo_neto'] >= 0 ? '#15803d' : '#b91c1c' ?>;"><?= $S($er['flujo_neto']) ?></td></tr>
                    </table>
                    <div class="p-3 er-info">Préstamos anulados en el periodo: <?= $er['anulados_n'] ?> (<?= $S($er['anulados_capital']) ?>), no se cuentan.</div>
                </div>
            </div>
        </div>

        <!-- GESTIÓN DE CARTERA -->
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3" style="background:#1e3a8a;"><h6 class="m-0 font-weight-bold text-white">Gestión de Cartera (al <?= date('d/m/Y') ?>)</h6></div>
                <div class="card-body p-0">
                    <table class="table er-tabla mb-0 text-center">
                        <thead class="table-light"><tr><th class="text-start">Situación</th><th>Préstamos</th><th>Saldo</th><th>Vencido</th><th>% cartera</th></tr></thead>
                        <?php
                        $filas_cart = array(
                            'al_dia'       => array('Al día', '#dcfce7'),
                            'atrasada'     => array('Atrasada (cuotas vencidas)', '#fef3c7'),
                            'recuperacion' => array('En recuperación (cartera morosa)', '#fee2e2'),
                        );
                        foreach ($filas_cart as $k => $f):
                            $pct = $cart['total']['saldo'] > 0 ? $cart[$k]['saldo'] / $cart['total']['saldo'] * 100 : 0; ?>
                            <tr style="background: <?= $f[1] ?>;">
                                <td class="text-start"><?= $f[0] ?></td><td><?= $cart[$k]['n'] ?></td>
                                <td><?= $S($cart[$k]['saldo']) ?></td><td><?= $S($cart[$k]['vencido']) ?></td><td><?= number_format($pct, 1) ?> %</td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="er-total"><td class="text-start">Total cartera</td><td><?= $cart['total']['n'] ?></td>
                            <td><?= $S($cart['total']['saldo']) ?></td><td><?= $S($cart['total']['vencido']) ?></td><td>100 %</td></tr>
                        <tr><td class="text-start">Clientes marcados como morosos con deuda</td><td><?= $cart['morosos']['n'] ?></td>
                            <td><?= $S($cart['morosos']['saldo']) ?></td><td></td><td></td></tr>
                    </table>
                    <div class="p-3">
                        <b>Saldo en riesgo:</b> <?= $S($cart['saldo_en_riesgo']) ?> &nbsp;|&nbsp;
                        <b>Índice de morosidad:</b> <?= number_format($cart['indice_morosidad'], 1) ?> %
                    </div>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header py-3" style="background:#7c2d12;"><h6 class="m-0 font-weight-bold text-white">Antigüedad de la deuda vencida</h6></div>
                <div class="card-body p-0">
                    <table class="table er-tabla mb-0 text-center">
                        <thead class="table-light"><tr><th class="text-start">Días de atraso</th><th>Préstamos</th><th>Monto vencido</th><th>Saldo total</th></tr></thead>
                        <?php foreach ($cart['antiguedad'] as $rango => $g): ?>
                            <tr><td class="text-start"><?= $rango ?></td><td><?= $g['n'] ?></td><td><?= $S($g['vencido']) ?></td><td><?= $S($g['saldo']) ?></td></tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header py-3" style="background:#0f766e;"><h6 class="m-0 font-weight-bold text-white">Cobranza y colocaciones del periodo</h6></div>
                <div class="card-body p-0">
                    <table class="table er-tabla mb-0">
                        <tr><td>Cuotas que vencían en el periodo</td><td class="text-end"><?= $er['cuotas_total'] ?></td></tr>
                        <tr><td class="ps-4">Pagadas</td><td class="text-end"><?= $er['cuotas_pagadas'] ?></td></tr>
                        <tr><td class="ps-4">Pendientes</td><td class="text-end"><?= $er['cuotas_pendientes'] ?> (<?= $S($er['cuotas_monto_pendiente']) ?>)</td></tr>
                        <tr class="er-total"><td>Efectividad de cobranza</td><td class="text-end"><?= number_format($er['efectividad_cobranza'], 1) ?> %</td></tr>
                        <tr><td>Préstamos otorgados</td><td class="text-end"><?= $er['colocaciones_n'] ?> — <?= $S($er['colocaciones_capital']) ?> de capital</td></tr>
                        <tr><td class="ps-4 er-info">Interés pactado de esos préstamos</td><td class="text-end er-info"><?= $S($er['colocaciones_interes']) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- LISTA PARA COBRANZA -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 bg-danger"><h6 class="m-0 font-weight-bold text-white">Clientes atrasados y en recuperación (para gestión de cobranza)</h6></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="dataTable">
                    <thead class="text-center table-light">
                    <tr><th>Cliente</th><th>DNI</th><th>Celular</th><th>Situación</th><th>Días de atraso</th><th>Monto vencido</th><th>Saldo</th><th>Acción</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($cart['atrasados'] as $a): ?>
                        <tr class="text-center" style="background: <?= intval($a->cliente_estado) === 0 ? '#fee2e2' : ($a->dias_atraso > 30 ? '#fff7ed' : '') ?>;">
                            <td class="text-start"><?= htmlspecialchars($a->cliente_nombre . ' ' . $a->cliente_apellido_paterno . ' ' . $a->cliente_apellido_materno) ?>
                                <?php if (intval($a->cliente_estado) === 0): ?><span class="badge bg-danger text-white">Moroso</span><?php endif; ?></td>
                            <td><?= htmlspecialchars($a->cliente_dni) ?></td>
                            <td><?= htmlspecialchars((string)$a->cliente_celular) ?></td>
                            <td><?= $a->situacion ?></td>
                            <td><?= $a->dias_atraso ?></td>
                            <td><?= $S($a->monto_vencido) ?></td>
                            <td class="fw-bold"><?= $S($a->prestamo_saldo_pagar) ?></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="<?= _SERVER_ ?>Cobros/pagos/<?= $a->id_prestamos ?>">Estado de cuenta</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function er_periodo(tipo) {
        var hoy = new Date(), d, h;
        var f = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
        if (tipo === 'hoy') { d = h = hoy; }
        else if (tipo === 'mes') { d = new Date(hoy.getFullYear(), hoy.getMonth(), 1); h = hoy; }
        else if (tipo === 'mes_anterior') { d = new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1); h = new Date(hoy.getFullYear(), hoy.getMonth(), 0); }
        else { d = new Date(hoy.getFullYear(), 0, 1); h = hoy; }
        document.getElementById('er_desde').value = f(d);
        document.getElementById('er_hasta').value = f(h);
        document.getElementById('form_er').submit();
    }
</script>
