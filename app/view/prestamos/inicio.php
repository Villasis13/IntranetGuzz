<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Préstamos al Instante</h1>
        <a href="<?= _SERVER_?>Prestamos/prestamos" class="d-none d-sm-inline-block btn btn-secondary shadow-sm text-white">
            <i class="fa fa-list text-white"></i> Ver Todos los Préstamos
        </a>
    </div>

    <?php
    if($listar_estado_caja == 1){
        ?>
        <div class="card shadow mb-4">
            <div class="card-header bg-primary py-3">
                <h6 class="m-0 font-weight-bold text-white">Registro de Nuevo Préstamo</h6>
            </div>
            <div class="card-body">

                <div class="row mb-4 border-bottom pb-3">
                    <form id="formBuscar" method="post" action="inicio" class="row g-3 align-items-end">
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
                                <a href="https://soluciones.equifax.com.pe/efx-portal-web" target="_blank" class="btn btn-light border">
                                    Infocorp
                                </a>
                                <a href="https://www.sunarp.gob.pe/seccion/servicios/detalles/0/c3.html" target="_blank" class="btn btn-dark">
                                    SUNARP
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <input type="hidden" id="id_cliente" name="id_cliente" value="<?= $data_cliente->id_cliente ?>">
                <?php
                // Cliente marcado como MOROSO: no se le presta sin autorización de administración / gerencia
                $es_cliente_moroso = $data_cliente && intval($data_cliente->cliente_estado) === 0;
                ?>
                <input type="hidden" id="cliente_moroso" value="<?= $es_cliente_moroso ? '1' : '0' ?>">
                <?php if ($es_cliente_moroso): ?>
                    <div class="alert alert-danger d-flex align-items-start mb-4" role="alert" style="border-left: 8px solid #b91c1c;">
                        <i class="fa fa-ban fa-3x me-3"></i>
                        <div>
                            <h4 class="alert-heading mb-1">CLIENTE MOROSO</h4>
                            <p class="mb-1"><b><?= htmlspecialchars($data_cliente->cliente_nombre . ' ' . $data_cliente->cliente_apellido_paterno . ' ' . $data_cliente->cliente_apellido_materno) ?></b>
                                (DNI <?= htmlspecialchars($data_cliente->cliente_dni) ?>) está registrado como <b>moroso</b>.</p>
                            <?php if (!empty($motivos_moroso)): $ultimo_motivo = end($motivos_moroso); ?>
                                <p class="mb-1"><small>Motivo registrado: <?= htmlspecialchars((string)($ultimo_motivo->cliente_historial_moroso_comentario ?? '')) ?></small></p>
                            <?php endif; ?>
                            <p class="mb-0">No se puede otorgar un préstamo <b>sin autorización de administración o gerencia</b>.
                                Al registrar, se pedirá el usuario y la contraseña de un administrador.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Cliente</label>
                        <input type="text" class="form-control bg-light" value="<?= $data_cliente->cliente_nombre . ' ' .
                        $data_cliente->cliente_apellido_paterno . ' ' . $data_cliente->cliente_apellido_materno ?>" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Línea de Crédito</label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input id="linea_actual" name="linea_actual" type="text" class="form-control text-danger fw-bold"
                                   value="<?= $data_cliente->cliente_credito ?? 0 ?>" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <?php if($data_cliente){ ?>
                            <a href="<?= _SERVER_ ?>Prestamos/aumentarLineaCredito/<?= $data_cliente->id_cliente ?>" class="btn btn-primary w-100" style="margin-top: 29px;">
                                <i class="fas fa-chart-line"></i> Ajustar línea de crédito
                            </a>
                        <?php } ?>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <label for="monto_prestamo" class="form-label">Monto del Préstamo <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input oninput="validar_monto_linea(); calcular_cuota();" onkeyup="validar_numeros_decimales_dos(this.id)"
                                   type="text" class="form-control" name="monto_prestamo" id="monto_prestamo" >
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tasa de Interés <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input onkeyup="validar_numeros_decimales_dos(this.id)" oninput="calcular_cuota()"
                                   type="text" class="form-control" name="interes" id="interes" value="15">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-primary fw-bold">Total a Pagar</label>
                        <div class="input-group">
                            <span class="input-group-text bg-primary text-white">S/</span>
                            <input type="text" class="form-control bg-light text-primary fw-bold" id="total_pagar_visual" readonly value="0.00">
                        </div>
                    </div>

                    <div id="div_cuotas" class="col-md-3">
                        <label id="label_cuotas_dias" class="form-label">Días a Pagar <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="prestamo_num_cuotas" id="prestamo_num_cuotas" min="1"
                               max="31" value="1" onkeyup="validar_numeros(this.id)" oninput="cambiar_proximo_cobro(); calcular_cuota()">
                        <!-- Semanal y Mensual fijan el número de cuotas: el campo queda de solo lectura -->
                        <small id="aviso_cuotas_fijas" class="text-muted d-block mt-1" style="display:none; font-size:0.75rem;">
                            <i class="fa fa-lock me-1"></i>
                            Fijado por la modalidad: <b id="texto_cuotas_fijas">4 cuotas</b>
                        </small>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Tipo de Pago <span class="text-danger">*</span></label>
                        <div class="form-check" style="margin-left: -24px;">
                            <div class="btn-group w-100" role="group">
                                <input onchange="cambiar_proximo_cobro('diario'); ajustar_interfaz_tipo_pago(); calcular_cuota();" type="radio" class="btn-check" name="tipo_pago2" id="diario" value="Diario" checked>
                                <label class="btn btn-outline-primary" for="diario">Diario</label>

                                <input onchange="cambiar_proximo_cobro('semanal'); ajustar_interfaz_tipo_pago();" type="radio" class="btn-check" name="tipo_pago2" id="semanal" value="Semanal">
                                <label class="btn btn-outline-primary" for="semanal">Semanal</label>

                                <input onchange="cambiar_proximo_cobro('mensual'); ajustar_interfaz_tipo_pago();" type="radio" class="btn-check" name="tipo_pago2" id="mensual" value="Mensual">
                                <label class="btn btn-outline-primary" for="mensual">Mensual</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4" style="position: relative; margin-bottom: 20px;">
                        <label class="form-label"><b>Fecha de Emisión</b></label>
                        <input type="date" class="form-control" id="fecha_prestamo2" name="fecha_prestamo2"
                               value="<?= date('Y-m-d') ?>"
                               onchange="actualizar_mensaje_inicio(); ajustar_interfaz_tipo_pago(true);">

                        <input type="hidden" id="prestamo_fecha_inicio" name="prestamo_fecha_inicio" value="<?= date('Y-m-d', strtotime('+1 day')) ?>">

                        <div style="position: absolute; width: 100%; margin-top: 2px;">
                            <small style="font-size: 0.75rem; color: #566a7f;">
                                El préstamo inicia el:
                                <span id="texto_fecha_inicio" class="fw-bold" style="color: #566a7f;">
                <?= date('d-m-Y', strtotime('+1 day')) ?>
            </span>
                            </small>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Fecha de Primer Cobro</label>
                        <input  type="date" class="form-control" id="fecha_prox_cobro2" name="fecha_prox_cobro2"  value="<?= date('Y-m-d', strtotime('+1 day')) ?>" >
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div id="div_diario_domingos" class="col-md-3" style="display: none;">
                        <label for="select_domingos" class="form-label">¿Incluir domingos?</label>
                        <select onchange="ajustar_interfaz_tipo_pago();" class="form-control" id="select_domingos" name="select_domingos">
                            <option value="si" selected>Sí</option>
                            <option value="no">No</option>
                        </select>
                    </div>

                    <div id="div_cuota_diaria" class="col-md-3">
                        <label class="form-label text-success fw-bold">Cuota Estimada</label>
                        <div class="input-group">
                            <span class="input-group-text bg-success text-white">S/</span>
                            <input type="text" class="form-control bg-light text-success fw-bold" id="cuota_diaria_visual" readonly value="0.00">
                            <input type="hidden" name="cuota_calculada_hidden" id="cuota_calculada_hidden" value="0">
                        </div>
                        <small class="text-muted" style="font-size: 0.75rem;">(Capital + Interés) / Cuotas</small>
                    </div>
                </div>

                <?php require _VIEW_PATH_ . 'caja/campos_origen_dinero.php'; ?>

                <!-- Garantía y garante: apagados por defecto, se habilitan con el check -->
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="check_garantia" onchange="toggle_garantia_garante()">
                    <label class="form-check-label fw-bold" for="check_garantia">
                        Registrar garantía / garante
                    </label>
                </div>

                <div id="div_garantia_garante" style="display: none;">
                <!-- Registro de la garantía -->
                <div class="border rounded p-3 mb-4 bg-light">
                    <h6 class="fw-bold text-primary mb-3"><i class="fa fa-shield-alt me-1"></i> Garantía</h6>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="garantia_tipo" class="form-label">Tipo de Garantía</label>
                            <select class="form-control" id="garantia_tipo" name="garantia_tipo" onchange="ajustar_campos_garantia()">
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
                            <label for="garantia_nombre" class="form-label">Nombre del Bien</label>
                            <input type="text" class="form-control" id="garantia_nombre" name="garantia_nombre" maxlength="250"
                                   placeholder="Ej.: Motocicleta Honda XR150, Televisor LG 55&quot;">
                        </div>
                        <div class="col-md-4">
                            <label for="garantia_estado" class="form-label">Estado del Bien</label>
                            <select class="form-control" id="garantia_estado" name="garantia_estado">
                                <option value="">Seleccionar</option>
                                <option value="Nuevo">Nuevo</option>
                                <option value="Bueno">Bueno</option>
                                <option value="Regular">Regular</option>
                                <option value="Malo">Malo</option>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label for="garantia_descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="garantia_descripcion" name="garantia_descripcion" rows="2" maxlength="1000"
                                      placeholder="Marca, modelo, serie, accesorios, observaciones del estado..."></textarea>
                        </div>

                        <div class="col-md-3">
                            <label for="garantia_valor_real" class="form-label">Valor Real</label>
                            <div class="input-group">
                                <span class="input-group-text">S/</span>
                                <input type="text" class="form-control" id="garantia_valor_real" name="garantia_valor_real"
                                       onkeyup="validar_numeros_decimales_dos(this.id)">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="garantia_valor_asignado" class="form-label">Valor Asignado como Garantía</label>
                            <div class="input-group">
                                <span class="input-group-text">S/</span>
                                <input type="text" class="form-control" id="garantia_valor_asignado" name="garantia_valor_asignado"
                                       onkeyup="validar_numeros_decimales_dos(this.id)">
                            </div>
                        </div>
                    </div>

                    <!-- Fotos del estado del bien -->
                    <div class="row g-3 mt-1">
                        <div class="col-md-12">
                            <label for="garantia_fotos" class="form-label"><i class="fa fa-camera me-1"></i> Fotos del estado del bien</label>
                            <input type="file" class="form-control" id="garantia_fotos" name="garantia_fotos[]" multiple
                                   accept="image/jpeg,image/png,image/webp,application/pdf">
                            <small class="text-muted">Puede subir varias fotos (JPG, PNG, WEBP o PDF, hasta 10 MB cada una).</small>
                        </div>
                    </div>

                    <!-- Solo para vehículos -->
                    <div id="div_garantia_vehiculo" class="row g-3 mt-1" style="display: none;">
                        <div class="col-md-3">
                            <label for="garantia_placa" class="form-label">Placa</label>
                            <input type="text" class="form-control text-uppercase" id="garantia_placa" name="garantia_placa" maxlength="20">
                        </div>
                        <div class="col-md-3">
                            <label for="garantia_chasis" class="form-label">N° de Chasis</label>
                            <input type="text" class="form-control text-uppercase" id="garantia_chasis" name="garantia_chasis" maxlength="50">
                        </div>
                        <div class="col-md-3">
                            <label for="garantia_anho" class="form-label">Año</label>
                            <input type="text" class="form-control" id="garantia_anho" name="garantia_anho" maxlength="4"
                                   onkeyup="validar_numeros(this.id)">
                        </div>
                        <div class="col-md-3">
                            <label for="garantia_color" class="form-label">Color</label>
                            <input type="text" class="form-control" id="garantia_color" name="garantia_color" maxlength="50">
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="prestamo_garante" class="form-label">Garante</label>
                        <select class="form-control" id="prestamo_garante" name="prestamo_garante">
                            <option value="">Seleccionar</option>
                            <?php foreach ($clientes_g as $c) { ?>
                                <option value="<?= $c->id_cliente ?>"><?= $c->cliente_dni . ' ' . $c->cliente_nombre. ' ' .$c->cliente_apellido_paterno. ' '.  $c->cliente_apellido_materno ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
                </div><!-- /div_garantia_garante -->

                <div class="row mt-2">
                    <div class="col-md-12 mt-3">
                        <label for="prestamo_motivo" class="form-label">Motivo del Préstamo</label>
                        <textarea class="form-control" name="prestamo_motivo" id="prestamo_motivo" rows="2"></textarea>
                    </div>

                    <div class="col-md-12 mt-3">
                        <label for="prestamo_comentario" class="form-label">Comentarios Adicionales</label>
                        <textarea id="prestamo_comentario" class="form-control" name="prestamo_comentario" rows="3"></textarea>
                    </div>
                </div>
                <input type="hidden" id="forzar_garante" name="forzar_garante" value="0">


                <div class="text-center mt-5">
                    <a onclick="guardar_prestamo()" type="submit" class="btn text-white btn-primary px-5">
                        <i class="fa fa-save me-2"></i> Registrar Préstamo
                    </a>
                </div>
            </div>
        </div>
    <?php } else { ?>
        <div class="alert alert-danger text-center" role="alert">
            <h4 class="alert-heading">¡Caja Cerrada!</h4>
            <p>Para registrar un nuevo préstamo, primero debes abrir la caja.</p>
            <hr>
        </div>
    <?php } ?>
</div>

<style>
    .select2-container .select2-selection--single {
        height: 38px !important;
        border: 1px solid #ced4da !important;
        border-radius: 0.375rem !important;
        background-color: #fff !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px !important;
        padding-left: 0.75rem !important;
        color: #495057 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        right: 8px !important;
    }
    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #86b7fe !important;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25) !important;
        outline: 0 !important;
    }
    /* Animación para el pulso de actualización */
    @keyframes efectoActualizacion {
        0% {
            background-color: #d1e7dd !important; /* Verde claro tipo Bootstrap */
            box-shadow: 0 0 0 0.25rem rgba(25, 135, 84, 0.5) !important;
            transform: scale(1.02);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(25, 135, 84, 0) !important;
            transform: scale(1);
        }
    }

    .animacion-cambio {
        animation: efectoActualizacion 0.5s ease-out !important;
    }

    /* Campo de cuotas bloqueado por la modalidad (Semanal / Mensual) */
    .cuotas-bloqueadas {
        cursor: not-allowed;
        font-weight: 700;
        color: #566a7f !important;
    }

    <style>
     .input-texto-plano {
         border: none !important;
         background: transparent !important;
         outline: none !important;
         box-shadow: none !important;
         width: 100px; /* Ajusta el ancho para que quepa la fecha */
         color: #566a7f !important; /* Mismo color que el texto del <small> */
         font-size: 0.75rem;
         padding: 0 !important;
         margin: 0 !important;
         display: inline-block;
         vertical-align: baseline;
         cursor: default;
     }
</style>

</style>

<script src="<?php echo _SERVER_ . _JS_;?>domain.js?v=<?= filemtime(_JS_ . 'domain.js') ?>"></script>
<script src="<?php echo _SERVER_ . _JS_;?>origen_dinero.js?v=<?= filemtime(_JS_ . 'origen_dinero.js') ?>"></script>
<script src="<?php echo _SERVER_ . _JS_;?>prestamos.js?v=<?= filemtime(_JS_ . 'prestamos.js') ?>"></script>
