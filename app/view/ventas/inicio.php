<!--Contenido-->

<div class="container-fluid">
    <!--<div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Préstamos al Instante</h1>
        <a href="<?php /*= _SERVER_*/?>Prestamos/prestamos" class="d-none d-sm-inline-block btn btn-secondary shadow-sm text-white">
            <i class="fa fa-list text-white"></i> Ver Todos los Préstamos
        </a>
    </div>-->

	<?php
	if($listar_estado_caja == 1){
		?>
        <div class="card shadow mb-4">
            <div class="card-header bg-danger py-3">
                <h6 class="m-0 font-weight-bold text-white">Registro de Nueva Venta</h6>
            </div>
            <div class="card-body">
                <div class="row mb-4 border-bottom pb-3">
                    <form method="post" action="inicio" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Buscar por DNI <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="dni_post" id="dni_post" value="<?= $data_cliente->cliente_dni ?>" maxlength="8" >
                                <button type="submit" class="btn btn-warning">
                                    <i class="fa fa-search"></i> Buscar
                                </button>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="btn-group">
                                <a href="<?= _SERVER_ ?>Clientes/inicio" class="btn btn-success text-white">
                                    <i class="fa fa-user-plus"></i> Nuevo Cliente
                                </a>
                                <a href="https://serviciosbiometricos.reniec.gob.pe/identifica/main.do" target="_blank" class="btn btn-info">
                                    RENIEC
                                </a>
                                <a href="https://soluciones.equifax.com.pe/efx-portal-web"
                                   target="_blank" class="btn btn-light border">
                                    Infocorp
                                </a>
                                <a href="https://www.sunarp.gob.pe/seccion/servicios/detalles/0/c3.html"
                                   target="_blank" class="btn btn-dark">
                                    SUNARP
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Formulario de Préstamo -->
                <!--                <form method="post" id="formulario_prestamo" name="formulario_prestamo" target="_blank">-->
                <input type="hidden" id="id_cliente" name="id_cliente" value="<?= $data_cliente->id_cliente ?>">

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Cliente</label>
                        <input type="text" class="form-control bg-light" value="<?= $data_cliente->cliente_nombre . ' ' .
						$data_cliente->cliente_apellido_paterno . ' ' . $data_cliente->cliente_apellido_materno ?>" readonly>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="id_prestamos_garantia" class="form-label">Garantía de préstamo a vender (opcional)</label>
                        <select class="form-control" id="id_prestamos_garantia" onchange="seleccionar_garantia_venta()">
                            <option value="">— Venta de producto libre —</option>
                            <?php foreach ($garantias_vendibles as $gv) { ?>
                                <option value="<?= $gv->id_prestamos ?>"
                                        data-garantia="<?= htmlspecialchars($gv->prestamo_garantia, ENT_QUOTES, 'UTF-8') ?>"
                                        data-valor="<?= htmlspecialchars((string)$gv->prestamo_garantia_valor_asignado, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars('Préstamo #' . $gv->id_prestamos . ' — ' . $gv->cliente_nombre . ' ' . $gv->cliente_apellido_paterno
                                        . ' (DNI ' . $gv->cliente_dni . ') — ' . mb_strimwidth($gv->prestamo_garantia, 0, 80, '…')) ?>
                                </option>
                            <?php } ?>
                        </select>
                        <small class="text-muted">
                            Solo aparecen las garantías habilitadas para venta en "Ver Todos los Préstamos" cuyo cliente no está al día con sus pagos.
                        </small>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label for="venta_producto" class="form-label">Producto a vender <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <!--<span class="input-group-text">S/</span>-->
                            <input type="text" class="form-control" name="venta_producto" id="venta_producto" >
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="venta_precio" class="form-label">Precio de Venta <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <!--<span class="input-group-text">S/</span>-->
                            <input onkeyup="validar_numeros_decimales_dos(this.id)" type="text" class="form-control" name="venta_precio" id="venta_precio" >
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="venta_pago" class="form-label">Pago <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <!--<span class="input-group-text">S/</span>-->
                            <input onkeyup="validar_numeros_decimales_dos(this.id)" type="text" class="form-control" name="venta_pago" id="venta_pago" >
                        </div>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <!--<div class="col-md-4">
                        <label class="form-label">Tipo de Pago <span class="text-danger">*</span></label>
                        <div class="form-check" style="margin-left: -24px;">
                            <div class="btn-group w-100" role="group">
                                <input onchange="cambiar_proximo_cobro('diario')" type="radio" class="btn-check" name="tipo_pago2" id="diario" value="Diario" checked>
                                <label class="btn btn-outline-primary" for="diario">Diario</label>

                                <input onchange="cambiar_proximo_cobro('semanal')" type="radio" class="btn-check" name="tipo_pago2" id="semanal" value="Semanal">
                                <label class="btn btn-outline-primary" for="semanal">Semanal</label>

                                <input onchange="cambiar_proximo_cobro('mensual')" type="radio" class="btn-check" name="tipo_pago2" id="mensual" value="Mensual">
                                <label class="btn btn-outline-primary" for="mensual">Mensual</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Fecha de Préstamo</label>
                        <input  type="date" class="form-control"  id="fecha_prestamo2" name="fecha_prestamo2" value="<?php /*= date('Y-m-d') */?>" >
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Próximo Cobro</label>
                        <input  type="date" class="form-control" id="fecha_prox_cobro2" name="fecha_prox_cobro2"  value="<?php /*= date('Y-m-d', strtotime('+1 day')) */?>"
                    </div>
                </div>

                <div id="div_diario_domingos" class="col-lg-2">
                    <label for="select_domingos">¿Incluir domingos?</label>
                    <select onchange="cambiar_proximo_cobro('diario')" class="form-control" id="select_domingos" name="select_domingos">
                        <option value="si">Sí</option>
                        <option value="no">No</N></option>
                    </select>
                </div>-->



                <!--<div class="row mt-2">
                    <div class="col-lg-6">
                        <label for="prestamo_garantia" class="form-label">Garantía</label>
                        <input type="text" class="form-control" name="prestamo_garantia" id="prestamo_garantia" >
                    </div>

                    <div class="col-md-6">
                        <label for="prestamo_garante" class="form-label">Garante</label>
                        <select class="form-control" id="prestamo_garante" name="prestamo_garante">
                            <option value="">Seleccionar</option>
							<?php
/*							foreach ($clientes_g as $c) {
								*/?>
                                <option value="<?php /*= $c->id_cliente */?>"><?php /*= $c->cliente_dni . ' ' . $c->cliente_nombre */?></option>
								<?php
/*							}
							*/?>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label for="prestamo_motivo" class="form-label">Motivo del Préstamo</label>
                        <textarea class="form-control" name="prestamo_motivo" id="prestamo_motivo" rows="2"></textarea>
                    </div>

                    <div class="col-md-12">
                        <label for="prestamo_comentario" class="form-label">Comentarios Adicionales</label>
                        <textarea id="prestamo_comentario" class="form-control" name="prestamo_comentario" rows="3"></textarea>
                    </div>
                </div>-->

                <?php require _VIEW_PATH_ . 'caja/campos_origen_dinero.php'; ?>

                <div class="text-center mt-5">
                    <a onclick="guardar_venta()" type="submit" class="btn text-white btn-primary px-5">
                        <i class="fa fa-save me-2"></i> Registrar Venta
                    </a>
                </div>
                <!--                </form>-->
            </div>
        </div>
		<?php
	}else{
	?>
    <div class="alert alert-danger text-center" role="alert">
        <h4 class="alert-heading">¡Caja Cerrada!</h4>
        <p>Para registrar una nueva venta, primero debes abrir la caja.</p>
        <hr>
        <!--            <p class="mb-0">Por favor, contacta al administrador del sistema.</p>-->
		<?php
		}
		?>
    </div>



            <!-- STOCK DE GARANTÍAS: bienes en custodia de préstamos vigentes -->
            <div class="card shadow mb-4">
                <div class="card-header bg-gray py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-white mb-0"><i class="fa fa-archive me-1"></i> Stock de Garantías</h6>
                    <small class="text-white">
                        <span class="badge" style="background:#dc2626;">Moroso</span>
                        <span class="badge" style="background:#f59e0b;">Atrasado</span>
                        <span class="badge bg-success">Al día</span>
                    </small>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm" id="dataTable2" width="100%">
                            <thead class="text-center">
                            <tr>
                                <th>Fecha de emisión</th>
                                <th>Deudor</th>
                                <th>Tipo de garantía</th>
                                <th>Bien / estado del bien</th>
                                <th>Valor</th>
                                <th>Deuda</th>
                                <th>Estado</th>
                                <th>Fotos</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach (($stock_garantias ?? []) as $sg):
                                $es_moroso   = intval($sg->cliente_estado) === 0;
                                $es_atrasado = !empty($sg->garantia_en_mora);
                                if ($es_moroso)       { $fondo = '#fee2e2'; $badge = '#dc2626'; $txt = 'Moroso'; }
                                elseif ($es_atrasado) { $fondo = '#fef3c7'; $badge = '#f59e0b'; $txt = 'Atrasado'; }
                                else                  { $fondo = '';        $badge = '#16a34a'; $txt = 'Al día'; }
                                $fotos = array_filter(explode(',', (string)$sg->fotos_ids));
                                $bien  = $sg->prestamo_garantia_nombre ?: $sg->prestamo_garantia;
                            ?>
                                <tr style="background: <?= $fondo ?>;">
                                    <td class="text-center"><?= !empty($sg->prestamo_fecha_emision) ? date('d/m/Y', strtotime($sg->prestamo_fecha_emision)) : '—' ?></td>
                                    <td>
                                        <?= htmlspecialchars($sg->cliente_nombre . ' ' . $sg->cliente_apellido_paterno . ' ' . $sg->cliente_apellido_materno) ?>
                                        <br><small class="text-muted">DNI: <?= htmlspecialchars($sg->cliente_dni) ?></small>
                                    </td>
                                    <td class="text-center"><?= htmlspecialchars($sg->prestamo_garantia_tipo ?: '—') ?></td>
                                    <td>
                                        <?= htmlspecialchars(mb_strimwidth((string)$bien, 0, 80, '…')) ?>
                                        <?php if (!empty($sg->prestamo_garantia_estado)): ?>
                                            <br><small>Estado del bien: <b><?= htmlspecialchars($sg->prestamo_garantia_estado) ?></b></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end" style="white-space:nowrap;">
                                        <?php if ($sg->prestamo_garantia_valor_asignado !== null): ?>
                                            S/ <?= number_format($sg->prestamo_garantia_valor_asignado, 2) ?><br><small class="text-muted">asignado</small>
                                        <?php elseif ($sg->prestamo_garantia_valor_real !== null): ?>
                                            S/ <?= number_format($sg->prestamo_garantia_valor_real, 2) ?><br><small class="text-muted">real</small>
                                        <?php else: ?>—<?php endif; ?>
                                    </td>
                                    <td class="text-end fw-bold" style="white-space:nowrap;">S/ <?= number_format($sg->prestamo_saldo_pagar, 2) ?></td>
                                    <td class="text-center">
                                        <span class="badge text-white" style="background: <?= $badge ?>;"><?= $txt ?></span>
                                        <br><small>Debe S/ <?= number_format($sg->prestamo_saldo_pagar, 2) ?></small>
                                        <?php if (!empty($sg->prestamo_garantia_venta_habilitada)): ?>
                                            <br><span class="badge bg-dark text-white mt-1">Venta habilitada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center" style="white-space:nowrap;">
                                        <?php if ($fotos): foreach (array_values($fotos) as $i_f => $id_f): ?>
                                            <a href="<?= _SERVER_ ?>Prestamos/ver_adjunto/<?= (int)$id_f ?>" target="_blank"
                                               class="btn btn-sm btn-outline-secondary mb-1" title="Ver foto <?= $i_f + 1 ?>">
                                                <i class="fa fa-camera"></i> <?= $i_f + 1 ?>
                                            </a>
                                        <?php endforeach; else: ?>
                                            <small class="text-muted">Sin fotos</small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header bg-gray py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-white mb-0">Ventas Realizadas Pendientes de Pago:</h6>
                    <a target="_blank" href="<?= _SERVER_ ?>Ventas/reporte_ventas" class="btn btn-danger btn-sm text-white">
                        <i class="fa fa-file-pdf-o"></i> Ver Reporte de Ventas
                    </a>
                </div>

                <div class="card-body">
                    <div class="row mb-4 pb-3">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered" id="dataTable">
                                    <thead class="thead-light">
                                    <tr class="text-center">
                                        <th class="align-middle">#</th>
                                        <th class="align-middle">Cliente</th>
                                        <th class="align-middle">Fecha</th>
                                        <th class="align-middle">Producto</th>
                                        <th class="align-middle">Precio Total de Venta</th>
                                        <th class="align-middle">Saldo que falta pagar</th>
                                        <th class="align-middle">Pagar</th>
                                        <th class="align-middle">Historial</th>
                                    </tr>
                                    </thead>
                                    <tbody>
									<?php
									$contador_vp = 1;
									foreach ($ventas_pendiente_pago as $vp){
										?>
                                        <tr class="text-center">
                                            <td class="align-middle"><?=$contador_vp?></td>
                                            <td class="align-middle"><?=$vp->cliente_nombre . ' ' . $vp->cliente_apellido_paterno?></td>

                                            <td class="align-middle"><?=$vp->venta_fecha?></td>
                                            <td class="align-middle"><?=$vp->venta_producto?></td>
                                            <td class="align-middle"><?=$vp->venta_precio?></td>
                                            <td class="align-middle">
                                                <?php
                                                $listar_pagos_venta = $this->ventas->listar_pagos_ventas($vp->id_venta)->total;
                                                ?>
                                                <?= $vp->venta_precio - $listar_pagos_venta ?>
                                            </td>
                                            <td>
                                                <a href="<?= _SERVER_ ?>ventas/pagar_venta/<?= $vp->id_venta ?>"
                                                   style="cursor: pointer" class="btn-sm btn-warning text-white">
                                                    <i class="fa fa-money"></i>
                                                </a>
                                            </td>
                                            <td>
                                                <a class="text-white btn-sm btn-primary" href="<?= _SERVER_ ?>ventas/pagos_venta/<?= $vp->id_venta ?>">
                                                    <i class="fa fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
										<?php
										$contador_vp++;
									}
									?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card shadow mb-4">
                <div class="card-header bg-gray py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-white mb-0">Ventas Realizadas:</h6>
                    <a target="_blank" href="<?= _SERVER_ ?>Ventas/reporte_ventas" class="btn btn-danger btn-sm text-white">
                        <i class="fa fa-file-pdf-o"></i> Ver Reporte de Ventas
                    </a>
                </div>
                <div class="card-body">
                    <div class="row mb-4 pb-3">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered" id="dataTable">
                                    <thead class="thead-light">
                                    <tr class="text-center">
                                        <th class="align-middle">#</th>
                                        <th class="align-middle">Cliente</th>
                                        <th class="align-middle">Fecha</th>
                                        <th class="align-middle">Producto</th>
                                        <th class="align-middle">Precio Total de Venta</th>
                                        <th class="align-middle">Saldo que falta pagar</th>
<!--                                        <th class="align-middle">Pagar</th>-->
                                        <th class="align-middle">Historial</th>
                                    </tr>
                                    </thead>
                                    <tbody>
									<?php
									$contador_vp = 1;
									foreach ($ventas_realizadas as $vp){
										?>
                                        <tr class="text-center">
                                            <td class="align-middle"><?=$contador_vp?></td>
                                            <td class="align-middle"><?=$vp->cliente_nombre . ' ' . $vp->cliente_apellido_paterno?></td>

                                            <td class="align-middle"><?=$vp->venta_fecha?></td>
                                            <td class="align-middle"><?=$vp->venta_producto?></td>
                                            <td class="align-middle"><?=$vp->venta_precio?></td>
                                            <td class="align-middle">
                                                <?php
                                                $listar_pagos_venta = $this->ventas->listar_pagos_ventas($vp->id_venta)->total;
                                                ?>
                                                <?= $vp->venta_precio - $listar_pagos_venta ?>
                                            </td>
                                            <!--<td>
                                                <a href="<?php /*= _SERVER_ */?>ventas/pagar_venta/<?php /*= $vp->id_venta */?>"
                                                   style="cursor: pointer" class="btn-sm btn-warning text-white">
                                                    <i class="fa fa-money"></i>
                                                </a>
                                            </td>-->
                                            <td>
                                                <a class="text-white btn-sm btn-primary" href="<?= _SERVER_ ?>ventas/pagos_venta/<?= $vp->id_venta ?>">
                                                    <i class="fa fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
										<?php
										$contador_vp++;
									}
									?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
    
    
   

<script src="<?php echo _SERVER_ . _JS_;?>domain.js"></script>
<script src="<?php echo _SERVER_ . _JS_;?>origen_dinero.js?v=<?= filemtime(_JS_ . 'origen_dinero.js') ?>"></script>
<script src="<?php echo _SERVER_ . _JS_;?>ventas.js?v=<?= filemtime(_JS_ . 'ventas.js') ?>"></script>
