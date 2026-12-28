<?php require_once 'app/models/EtiquetasPrestamo.php'; ?>
<style>
    .color-rojo {
        color: red !important;
    }
    .fila-anulada {
        opacity: 0.72;
    }
    .fila-anulada td {
        color: #6c757d !important;
        text-decoration: line-through;
        text-decoration-color: rgba(220, 53, 69, 0.45);
    }
    .fila-anulada .badge,
    .fila-anulada .btn {
        text-decoration: none;
    }

    /* Bloque compacto de fechas del préstamo */
    .bloque-fechas {
        display: inline-grid;
        gap: 1px;
        text-align: left;
        font-size: 11.5px;
        line-height: 1.35;
        min-width: 168px;
    }
    .bf-modalidad {
        justify-self: start;
        margin-bottom: 3px;
        padding: 1px 8px;
        border-radius: 999px;
        background: #e7f1ff;
        color: #0d6efd;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .3px;
    }
    .bf-linea {
        display: flex;
        justify-content: space-between;
        gap: 10px;
    }
    .bf-etq { color: #6c757d; }
    .bf-val { font-weight: 600; color: #212529; white-space: nowrap; }
    .bf-prox { margin-top: 2px; padding-top: 3px; border-top: 1px dashed #dee2e6; }
    .bf-prox .bf-val { color: #0d6efd; }
    .bf-alerta { color: #dc3545 !important; }
    .bf-nd { color: #adb5bd; font-style: normal; font-weight: 500; }
    .bf-cuotas { margin-top: 3px; color: #6c757d; font-size: 10.5px; }

    /* Filtro por tipo de préstamo */
    .filtro-tipo .btn { font-weight: 600; }
    .filtro-tipo .btn .badge { margin-left: 4px; }
    .filtro-tipo .btn-tipo-diario.active   { background: #e3f2fd; border-color: #90caf9; color: #0d47a1; }
    .filtro-tipo .btn-tipo-semanal.active  { background: #e8f5e9; border-color: #a5d6a7; color: #1b5e20; }
    .filtro-tipo .btn-tipo-mensual.active  { background: #fff8e1; border-color: #ffe082; color: #8d6e00; }
</style>

<div class="container-fluid">
	<div class="row">
		<div class="col-lg-12">
			<div class="card shadow mb-4">
				<div class="card-header bg-gradient-primary py-3">
					<div class="d-flex justify-content-between align-items-center">
                        <h4 style="font-weight: bold;">
                            Lista de Todos los Préstamos
                        </h4>
                        <a href="<?= _SERVER_ ?>prestamos/inicio" class="btn btn-success">
                            <i class="fa fa-arrow-left me-2"></i>Volver
                        </a>

                        <!--<button onclick="limpiar_clientes()" data-toggle="modal" data-target="#gestionCliente" class="btn btn-success btn-sm shadow-sm">
							<i class="fa fa-plus-circle me-2"></i>Nuevo Cliente
						</button>-->
					</div>
				</div>

				<div class="card-body">
					<?php require _VIEW_PATH_ . 'prestamos/avisos_recuperacion.php'; ?>
					<?php
					// Conteo de préstamos por tipo para el filtro
					$conteo_tipos = ['Diario' => 0, 'Semanal' => 0, 'Mensual' => 0];
					foreach ($prestamos_general as $p_cnt) {
						if (isset($conteo_tipos[$p_cnt->prestamo_tipo_pago])) $conteo_tipos[$p_cnt->prestamo_tipo_pago]++;
					}
					?>
					<div class="d-flex flex-wrap align-items-center mb-3" style="gap: 10px;">
						<span class="font-weight-bold text-muted"><i class="fa fa-filter"></i> Tipo de préstamo:</span>
						<div class="btn-group btn-group-sm filtro-tipo" role="group" id="filtro_tipo_prestamo">
							<button type="button" class="btn btn-outline-secondary active" data-tipo="">
								Todos <span class="badge badge-light"><?= count($prestamos_general) ?></span>
							</button>
							<button type="button" class="btn btn-outline-secondary btn-tipo-diario" data-tipo="Diario">
								Diario <span class="badge badge-light"><?= $conteo_tipos['Diario'] ?></span>
							</button>
							<button type="button" class="btn btn-outline-secondary btn-tipo-semanal" data-tipo="Semanal">
								Semanal <span class="badge badge-light"><?= $conteo_tipos['Semanal'] ?></span>
							</button>
							<button type="button" class="btn btn-outline-secondary btn-tipo-mensual" data-tipo="Mensual">
								Mensual <span class="badge badge-light"><?= $conteo_tipos['Mensual'] ?></span>
							</button>
						</div>
					</div>
					<div class="table-responsive">
						<table class="table table-hover table-bordered" id="dataTable">
							<thead class="thead-light">
							<tr class="text-center">
								<th>#</th>
								<th>Datos</th>
								<th>Monto Prestado</th>
								<th>Fechas del préstamo</th>
								<th>Días de Mora</th>
								<th>Motivo de Préstamo</th>
								<th><small>Comentarios</small></th>
								<th>Estado</th>
								<th>Acciones</th>
							</tr>
							</thead>

							<tbody>
							<?php
							$a = 1;
							foreach ($prestamos_general as $c){


								$tipo_pago = $c->prestamo_tipo_pago;
								$color_fila = '';

								// Un préstamo con saldo en cero está cancelado aunque su estado
								// no se haya actualizado: se muestra como historial, sin cobrar.
								$saldo_pendiente_fila = floatval($c->prestamo_saldo_pagar ?? 0);
								$esta_cancelado = ($saldo_pendiente_fila <= 0)
									|| in_array(intval($c->prestamo_estado), [2, 4]);

								if ($c->prestamo_estado == 5) {
									$color_fila = 'background-color: #fde8ea;'; // rojo claro — anulado
								} elseif ($tipo_pago == 'Diario') {
									$color_fila = 'background-color: #e3f2fd;'; // azul claro
								} elseif ($tipo_pago == 'Semanal') {
									$color_fila = 'background-color: #e8f5e9;'; // verde claro
								} elseif ($tipo_pago == 'Mensual') {
									$color_fila = 'background-color: #fff8e1;'; // amarillo claro
								}


								?>
								<?php
								$clase_texto  = ($c->prestamo_estado == 3 || $c->prestamo_estado == 4) ? 'color-rojo' : '';
								$clase_texto .= ($c->prestamo_estado == 5) ? ' fila-anulada' : '';
								?>
                                <tr class="text-center <?= $clase_texto ?>" style="<?= $color_fila ?>" data-tipo="<?= htmlspecialchars($tipo_pago) ?>">
									<td style="<?= EtiquetasPrestamo::borde($c) ?>"><?= $a  ?></td>
									<td style="width:50px">
                                        <?php $badges_c = EtiquetasPrestamo::badges($c); if ($badges_c): ?><?= $badges_c ?><br><?php endif; ?>
                                        <small>DNI: <b><?= $c->cliente_dni ?></b></small> <br>
									    <small>Nombre: </small>
                                        <small><b>
                                            <?= $c->cliente_nombre .' '.
                                            $c->cliente_apellido_paterno.' '.
                                            $c->cliente_apellido_materno ?></b> </small></td>
                                    <td>
                                        <small>Total:   <?= $c->prestamo_monto + $c->prestamo_monto_interes ?></small><br>
                                      <small>Saldo:   <?= $c->prestamo_saldo_pagar ?> </small><br>
                                       <b> <?= $c->prestamo_tipo_pago ?></b>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <?php
                                        // Bloque compacto de fechas: evita tener que abrir el cronograma impreso
                                        $fmt_f = function ($valor) {
                                            if (empty($valor) || $valor === '0000-00-00' || !strtotime($valor)) return null;
                                            return date('d/m/Y', strtotime($valor));
                                        };
                                        $f_emision = $fmt_f($c->prestamo_fecha_emision);
                                        $f_inicio  = $fmt_f($c->prestamo_fecha_inicio);
                                        $f_fin     = $fmt_f($c->fecha_fin_prestamo);
                                        // Próximo cobro: la cuota pendiente real; prestamo_prox_cobro solo como respaldo
                                        $f_prox    = $fmt_f($c->proxima_cuota_fecha) ?: $fmt_f($c->prestamo_prox_cobro);
                                        $vencido_f = !$esta_cancelado && $f_fin
                                                     && strtotime(date('Y-m-d')) > strtotime($c->fecha_fin_prestamo);
                                        ?>
                                        <div class="bloque-fechas">
                                            <span class="bf-modalidad"><?= htmlspecialchars($c->prestamo_tipo_pago) ?></span>
                                            <span class="bf-linea">
                                                <span class="bf-etq">Emisión</span>
                                                <span class="bf-val"><?= $f_emision ?: '—' ?></span>
                                            </span>
                                            <span class="bf-linea">
                                                <span class="bf-etq">Inicio</span>
                                                <span class="bf-val"><?= $f_inicio ?: '—' ?></span>
                                            </span>
                                            <span class="bf-linea">
                                                <span class="bf-etq">Vencimiento</span>
                                                <span class="bf-val<?= $vencido_f ? ' bf-alerta' : '' ?>">
                                                    <?= $f_fin ?: '<em class="bf-nd">No definida</em>' ?>
                                                </span>
                                            </span>
                                            <span class="bf-linea bf-prox">
                                                <span class="bf-etq">Próximo cobro</span>
                                                <span class="bf-val">
                                                    <?php if ($esta_cancelado): ?>
                                                        <em class="bf-nd">Sin cobros pendientes</em>
                                                    <?php else: ?>
                                                        <?= $f_prox ?: '<em class="bf-nd">No definido</em>' ?>
                                                    <?php endif; ?>
                                                </span>
                                            </span>
                                            <?php if (!$esta_cancelado && isset($c->cuotas_total) && $c->cuotas_total > 0): ?>
                                                <span class="bf-cuotas">
                                                    <?= (int)$c->cuotas_pendientes ?> de <?= (int)$c->cuotas_total ?> cuotas pendientes
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>0</td>
                                    <td><?= $c->prestamo_motivo ?></td>
                                    <td><?= $c->prestamo_comentario ?></td>
                                    <td>
                                        <?php
                                            if ($c->prestamo_estado == 1 && $esta_cancelado) {
                                                // Saldo en cero: el crédito ya está cancelado aunque el estado no se haya actualizado
                                                echo '<span class="badge bg-primary text-white" style="font-size: 0.85em; padding: 6px 10px; border-radius: 6px;">
                    <i class="fa fa-check-square me-1"></i> Cancelado
                  </span>';
                                            } else if ($c->prestamo_estado == 1) {
                                                // ACTIVO: Verde brillante con icono de check
                                                echo '<span class="badge bg-success text-white" style="font-size: 0.85em; padding: 6px 10px; border-radius: 6px;">
                    <i class="fa fa-check-circle me-1"></i> Activo
                  </span>';
                                            } else if ($c->prestamo_estado == 2) {
                                                // CANCELADO (Pagado): Azul con icono de doble check
                                                echo '<span class="badge bg-primary text-white" style="font-size: 0.85em; padding: 6px 10px; border-radius: 6px;">
                    <i class="fa fa-check-square me-1"></i> Cancelado
                  </span>';
                                            } else if ($c->prestamo_estado == 3) {
                                                // ANTIGUO: Amarillo con icono de reloj/historial
                                                echo '<span class="badge bg-warning text-dark" style="font-size: 0.85em; padding: 6px 10px; border-radius: 6px;">
                    <i class="fa fa-history me-1"></i> En recuperación
                  </span>';
                                            } else if ($c->prestamo_estado == 4) {
                                                // ANTIGUO CANCELADO: Gris con icono de archivo
                                                echo '<span class="badge bg-secondary text-white" style="font-size: 0.85em; padding: 6px 10px; border-radius: 6px;">
                    <i class="fa fa-archive me-1"></i> Recuperado
                  </span>';
                                            } else if($c->prestamo_estado == 5) {
                                                // ANULADO: Etiqueta roja destacada
                                                echo '<span style="
                                                    display:inline-flex;
                                                    align-items:center;
                                                    gap:5px;
                                                    background:#dc3545;
                                                    color:#fff;
                                                    font-weight:900;
                                                    font-size:0.80rem;
                                                    letter-spacing:2.5px;
                                                    padding:6px 14px;
                                                    border-radius:4px;
                                                    text-transform:uppercase;
                                                    border-left:5px solid #9a1526;
                                                    box-shadow:0 2px 8px rgba(220,53,69,0.5);
                                                ">
                                                    <i class="fa fa-ban"></i> ANULADO
                                                </span>';
                                            }
                                            ?>
                                    </td>
                                    <td>
                                        <!--<a href="<?php /*= _SERVER_ */?>prestamos/detalles/<?php /*= $c->id_prestamos */?>" class="btn-sm btn-warning text-white">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <br>-->
                                        <?php
                                        // Sin saldo pendiente no hay nada que cobrar: solo historial
                                        if($c->prestamo_estado == 1 && !$esta_cancelado){
                                            ?>
                                            <a href="<?= _SERVER_ ?>cobros/pagar/<?= $c->id_prestamos ?>"
                                               style="cursor: pointer" class="btn-sm btn-warning text-white">
                                                <i class="fa fa-money"></i> Pagar
                                            </a>
                                            <?php
                                            // Con cuotas atrasadas se puede pasar a recuperación (nuevo acuerdo y abonos parciales)
                                            if (!empty($c->proxima_cuota_fecha) && $c->proxima_cuota_fecha < date('Y-m-d')) { ?>
                                                <br>
                                                <a onclick="preguntar('¿Pasar este préstamo a recuperación? Dejará de cobrarse por cuotas y se gestionará con un acuerdo y abonos parciales.','pasar_a_recuperacion','Sí, pasar','Cancelar',<?= $c->id_prestamos ?>)"
                                                   style="cursor: pointer; white-space:nowrap" class="btn btn-sm btn-outline-danger mt-1">
                                                    <i class="fa fa-history"></i> Recuperación
                                                </a>
                                            <?php }
										} elseif (in_array(intval($c->prestamo_estado), [3, 4])) {
                                            ?>
                                            <a href="<?= _SERVER_ ?>Prestamos/recuperacion/<?= $c->id_prestamos ?>"
                                               style="cursor: pointer; white-space:nowrap" class="btn-sm btn-warning text-white">
                                                <i class="fa fa-folder-open"></i> <?= $c->prestamo_estado == 3 ? 'Abonos' : 'Historial' ?>
                                            </a>
                                        <?php
										}
                                        ?>


										<?php
										if($c->prestamo_estado != 3 && $c->prestamo_estado != 5){
											?>
                                            <a onclick="preguntar('...','transferir_prestamo','SI','NO','<?= $c->id_prestamos ?>')"
                                               class="btn btn-sm btn-secondary text-white mt-1"
                                               style="cursor:pointer; white-space:nowrap; display:none; align-items:center; gap:6px;">
                                                <i class="fa fa-refresh"></i> Transferir
                                            </a>
											<?php
										}
										?>

                                        <?php
                                        // Venta de la garantía: hay que habilitarla, y solo se vende si el cliente no está al día
                                        $tiene_garantia = trim((string)$c->prestamo_garantia) !== '';
                                        if ($tiene_garantia && $c->prestamo_estado != 5) {
                                            if (!empty($c->prestamo_garantia_vendida)) { ?>
                                                <div class="mt-1"><span class="badge bg-dark text-white"><i class="fa fa-tag"></i> Garantía vendida</span></div>
                                            <?php } elseif (!$esta_cancelado) {
                                                $habilitada = !empty($c->prestamo_garantia_venta_habilitada); ?>
                                                <div class="form-check form-switch d-inline-block text-start mt-1" style="white-space:nowrap">
                                                    <input class="form-check-input" type="checkbox" id="venta_g_<?= $c->id_prestamos ?>"
                                                           <?= $habilitada ? 'checked' : '' ?>
                                                           onchange="habilitar_venta_garantia(<?= $c->id_prestamos ?>, this)">
                                                    <label class="form-check-label small" for="venta_g_<?= $c->id_prestamos ?>">Habilitar venta</label>
                                                </div>
                                                <?php if ($habilitada) { ?>
                                                    <div>
                                                        <?php if (!empty($c->garantia_en_mora)) { ?>
                                                            <span class="badge bg-danger text-white">Se puede vender</span>
                                                        <?php } else { ?>
                                                            <span class="badge bg-secondary text-white" title="El cliente está al día con sus pagos">Cliente al día: no vendible</span>
                                                        <?php } ?>
                                                    </div>
                                                <?php }
                                            }
                                        }

                                        // Editar solo garantía / garante (no se permite en anulados)
                                        if ($c->prestamo_estado != 5) {
                                            $datos_edicion = array(
                                                'id'          => (int)$c->id_prestamos,
                                                'cliente'     => trim($c->cliente_nombre . ' ' . $c->cliente_apellido_paterno . ' ' . $c->cliente_apellido_materno),
                                                'garante'     => $c->prestamo_garante,
                                                'tipo'        => $c->prestamo_garantia_tipo,
                                                'nombre'      => $c->prestamo_garantia_nombre,
                                                'estado'      => $c->prestamo_garantia_estado,
                                                'descripcion' => $c->prestamo_garantia_descripcion,
                                                'valor_real'  => $c->prestamo_garantia_valor_real,
                                                'valor_asig'  => $c->prestamo_garantia_valor_asignado,
                                                'placa'       => $c->prestamo_garantia_placa,
                                                'chasis'      => $c->prestamo_garantia_chasis,
                                                'anho'        => $c->prestamo_garantia_anho,
                                                'color'       => $c->prestamo_garantia_color,
                                                'texto'       => $c->prestamo_garantia,
                                            );
                                            ?>
                                            <br>
                                            <a class="btn btn-sm btn-info text-white mt-1" style="cursor:pointer; white-space:nowrap"
                                               data-toggle="modal" data-target="#editarGarantia"
                                               data-prestamo="<?= htmlspecialchars(json_encode($datos_edicion), ENT_QUOTES, 'UTF-8') ?>"
                                               onclick="abrir_editar_garantia(this)">
                                                <i class="fa fa-pencil"></i> Editar garantía
                                            </a>
                                        <?php } ?>

                                        <br>
                                        <a class="text-white btn btn-sm btn-primary m-1" href="<?= _SERVER_ ?>Cobros/pagos/<?= $c->id_prestamos ?>" style="white-space:nowrap">
                                            <i class="fa fa-eye"></i> Estado de cuenta
                                        </a> <br>

                                        <a target="_blank" class="text-white btn btn-sm btn-danger" href="<?= _SERVER_ ?>Prestamos/generar_documento/<?= $c->id_prestamos ?>">
                                            <i class="fa fa-file-pdf-o"></i> Imprimir
                                        </a>
                                    </td>
								</tr>
								<?php
								$a++;
							}
							?>
							</tbody>
						</table>
					</div>
					<div class="mt-2 small"><?= EtiquetasPrestamo::leyenda() ?></div>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Modal: editar solo garantía y garante -->
<div class="modal fade" id="editarGarantia" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa fa-shield me-2"></i>Editar garantía / garante</h5>
                <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="eg_id_prestamos">
                <input type="hidden" id="eg_forzar_garante" value="0">
                <p class="mb-3 text-muted">Préstamo de: <b id="eg_cliente"></b>.
                    <small class="d-block">Solo se modifican la garantía y el garante; montos, cuotas y fechas no cambian.</small>
                </p>
                <div id="eg_texto_anterior" class="alert alert-secondary py-2 small" style="display:none;"></div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="eg_garantia_tipo" class="form-label">Tipo de Garantía</label>
                        <select class="form-control" id="eg_garantia_tipo" onchange="ajustar_campos_garantia_editar()">
                            <option value="">Seleccionar</option>
                            <option value="Vehículo">Vehículo</option>
                            <option value="Electrodoméstico">Electrodoméstico</option>
                            <option value="Equipo electrónico">Equipo electrónico</option>
                            <option value="Joya">Joya</option>
                            <option value="Herramienta / Maquinaria">Herramienta / Maquinaria</option>
                            <option value="Mueble">Mueble</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="eg_garantia_nombre" class="form-label">Nombre del Bien</label>
                        <input type="text" class="form-control" id="eg_garantia_nombre" maxlength="250">
                    </div>
                    <div class="col-md-3">
                        <label for="eg_garantia_estado" class="form-label">Estado del Bien</label>
                        <select class="form-control" id="eg_garantia_estado">
                            <option value="">Seleccionar</option>
                            <option value="Nuevo">Nuevo</option>
                            <option value="Bueno">Bueno</option>
                            <option value="Regular">Regular</option>
                            <option value="Malo">Malo</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label for="eg_garantia_descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="eg_garantia_descripcion" rows="2" maxlength="1000"></textarea>
                    </div>
                    <div class="col-md-4">
                        <label for="eg_garantia_valor_real" class="form-label">Valor Real</label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="text" class="form-control" id="eg_garantia_valor_real" onkeyup="validar_numeros_decimales_dos(this.id)">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="eg_garantia_valor_asignado" class="form-label">Valor Asignado</label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="text" class="form-control" id="eg_garantia_valor_asignado" onkeyup="validar_numeros_decimales_dos(this.id)">
                        </div>
                    </div>
                </div>

                <div id="eg_div_vehiculo" class="row g-3 mt-1" style="display:none;">
                    <div class="col-md-3">
                        <label for="eg_garantia_placa" class="form-label">Placa</label>
                        <input type="text" class="form-control text-uppercase" id="eg_garantia_placa" maxlength="20">
                    </div>
                    <div class="col-md-3">
                        <label for="eg_garantia_chasis" class="form-label">N° de Chasis</label>
                        <input type="text" class="form-control text-uppercase" id="eg_garantia_chasis" maxlength="50">
                    </div>
                    <div class="col-md-3">
                        <label for="eg_garantia_anho" class="form-label">Año</label>
                        <input type="text" class="form-control" id="eg_garantia_anho" maxlength="4" onkeyup="validar_numeros(this.id)">
                    </div>
                    <div class="col-md-3">
                        <label for="eg_garantia_color" class="form-label">Color</label>
                        <input type="text" class="form-control" id="eg_garantia_color" maxlength="50">
                    </div>
                </div>

                <!-- Fotos ya registradas y nuevas fotos -->
                <div class="row g-3 mt-2">
                    <div class="col-md-12">
                        <label class="form-label"><i class="fa fa-camera me-1"></i> Fotos del estado del bien</label>
                        <div id="eg_fotos" class="d-flex flex-wrap" style="gap:8px;"></div>
                        <input type="file" class="form-control mt-2" id="eg_garantia_fotos" multiple
                               accept="image/jpeg,image/png,image/webp,application/pdf">
                        <small class="text-muted">Las fotos nuevas se suben al guardar. JPG, PNG, WEBP o PDF, hasta 10 MB cada una.</small>
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-md-12">
                        <label for="eg_prestamo_garante" class="form-label">Garante</label>
                        <select class="form-control" id="eg_prestamo_garante" style="width:100%">
                            <option value="">Sin garante</option>
                            <?php foreach ($clientes_g as $g) { ?>
                                <option value="<?= $g->id_cliente ?>"><?= htmlspecialchars($g->cliente_dni . ' ' . $g->cliente_nombre . ' ' . $g->cliente_apellido_paterno . ' ' . $g->cliente_apellido_materno) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="eg_btn_guardar" onclick="guardar_editar_garantia()">
                    <i class="fa fa-save me-1"></i> Guardar cambios
                </button>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo _SERVER_ . _JS_;?>domain.js?v=<?= filemtime(_JS_ . 'domain.js') ?>"></script>
<script src="<?php echo _SERVER_ . _JS_;?>prestamos.js?v=<?= filemtime(_JS_ . 'prestamos.js') ?>"></script>
<script>
    // Filtro por tipo de préstamo (Diario / Semanal / Mensual) sobre el DataTable.
    // Se registra en "load" porque el footer recarga jQuery y DataTables después de esta vista.
    window.addEventListener('load', function () {
        var $j = window.jQuery;
        if (!$j || !$j.fn.dataTable) return;
        var tipoSeleccionado = '';

        $j.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
            if (settings.nTable.id !== 'dataTable' || !tipoSeleccionado) return true;
            var fila = settings.aoData[dataIndex] && settings.aoData[dataIndex].nTr;
            return fila ? fila.getAttribute('data-tipo') === tipoSeleccionado : true;
        });

        $j('#filtro_tipo_prestamo').on('click', 'button', function () {
            $j('#filtro_tipo_prestamo button').removeClass('active');
            $j(this).addClass('active');
            tipoSeleccionado = $j(this).data('tipo') || '';
            $j('#dataTable').DataTable().draw();
        });
    });
</script>