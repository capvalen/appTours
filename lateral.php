<?php
if(!isset($_COOKIE['ckUsuario'])){ header("Location: index.html");die(); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Panel de paguetes - Grupo Euro-Andino</title>
	<link rel="icon" type="image/png" href="https://grupoeuroandino.com/wp-content/uploads/2023/07/cropped-Grupo-Euro-Andino-favicon.png">

	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
	<link rel="stylesheet" href="icofont/icofont.min.css">
	<link rel="stylesheet" href="css/bootstrap-datepicker.min.css">
	<link rel="stylesheet" href="css/quill.bubble.css">
	<link rel="stylesheet" href="css/quill.snow.css">
</head>
<body>
	<style>
		.bg-success {background-color: #00b749!important;}
		.toast-container{z-index: 1046;}
		tr{cursor: pointer;}
		p{margin-bottom: 0;}
		#btnToggleTextoDescuento .icono-acordeon{transition: transform .2s ease;}
		#btnToggleTextoDescuento[aria-expanded="true"] .icono-acordeon{transform: rotate(180deg);}
		#app.container-fluid{max-width:1600px;margin-left:auto;margin-right:auto;padding-left:clamp(1rem,2.5vw,2.5rem);padding-right:clamp(1rem,2.5vw,2.5rem);}
	</style>
	<?php include "nav.php";?>

	<div class="container-fluid" id="app">

		<h2 class="mt-2">Configuraciones</h2>

		<ul class="nav nav-tabs" id="myTab" role="tablist">
			<li class="nav-item" role="presentation">
				<button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#lateral" type="button" role="tab" aria-controls="lateral" aria-selected="true">Panel lateral</button>
			</li>
			<li class="nav-item" role="presentation">
				<button class="nav-link" id="actividades-tab" data-bs-toggle="tab" data-bs-target="#actividades" type="button" role="tab" aria-controls="actividades" aria-selected="false">Actividades</button>
			</li>
			<li class="nav-item" role="presentation">
				<button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#categorias" type="button" role="tab" aria-controls="categorias" aria-selected="false">Categorías</button>
			</li>
			<li class="nav-item" role="presentation">
				<button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#hospedajes" type="button" role="tab" aria-controls="hospedajes" aria-selected="false">Alojamientos</button>
			</li>
			<li class="nav-item" role="presentation">
				<button class="nav-link" id="sitemap-tab" data-bs-toggle="tab" data-bs-target="#sitemap" type="button" role="tab" aria-controls="sitemap" aria-selected="false">Sitemap Google</button>
			</li>			
			<li class="nav-item" role="presentation">
				<button class="nav-link" id="promos-tab" data-bs-toggle="tab" data-bs-target="#promos" type="button" role="tab" aria-controls="promos" aria-selected="false">Promociones</button>
			</li>			
			<li class="nav-item" role="presentation">
				<button class="nav-link" id="cupones-tab" data-bs-toggle="tab" data-bs-target="#cupones" type="button" role="tab" aria-controls="cupones" aria-selected="false">Cupones</button>
			</li>
		</ul>
		<div class="tab-content" id="myTabContent">
			<div class="tab-pane fade" id="cupones" role="tabpanel" aria-labelledby="cupones-tab">
				<div class="container-fluid py-4 px-4">
					<div class="row g-4">
						<div class="col-lg-4 col-md-5">
							<div class="card h-100">
								<div class="card-body p-4">
									<form id="cuponForm" onsubmit="return guardarCupon(event)" novalidate>
										<div class="mb-3">
											<label for="codigoCupon" class="form-label"><i class="icofont-ticket me-1"></i>Código</label>
											<input type="text" class="form-control text-uppercase" id="codigoCupon" placeholder="Ej. AÑONUEVO27" maxlength="50" autocomplete="off" spellcheck="false" oninput="this.value=this.value.replace(/\s+/g,'')" required>
											<div class="form-text">Se usará como clave de desbloqueo en el carrito.</div>
											<div class="invalid-feedback">Ingresa un código válido.</div>
										</div>
										<div class="mb-3">
											<label for="nombreCupon" class="form-label"><i class="icofont-tag me-1"></i>Nombre</label>
											<input type="text" class="form-control" id="nombreCupon" placeholder="Ej. Año Nuevo 2027" maxlength="100" required>
											<div class="invalid-feedback">Ingresa un nombre válido.</div>
										</div>
										<div class="mb-3">
											<label for="tipoCupon" class="form-label"><i class="icofont-list me-1"></i>Tipo de cupón</label>
											<select class="form-select" id="tipoCupon" required>
												<option value="" selected disabled>Selecciona el tipo...</option>
												<option value="bienvenida">Bienvenido</option>
												<option value="asignado">Cliente específico</option>
												<option value="cumpleanos">Cumpleaños</option>
												<option value="evento">Evento</option>
												<option value="fidelidad">Fidelidad</option>
											</select>
											<div class="invalid-feedback">Selecciona un tipo de cupón.</div>
										</div>
										<div class="row g-2 mb-3">
											<div class="col-7">
												<label for="tipoDescuentoCupon" class="form-label"><i class="icofont-cash-coin me-1"></i>Descuento</label>
												<select class="form-select" id="tipoDescuentoCupon" required>
													<option value="porcentaje">Porcentaje (%)</option>
													<option value="monto">Monto fijo (S/)</option>
												</select>
											</div>
											<div class="col-5">
												<label for="valorCupon" class="form-label">Valor</label>
												<div class="input-group">
													<input type="number" class="form-control" id="valorCupon" min="0" step="0.01" placeholder="0.00" required>
													<span class="input-group-text" id="simboloCupon">%</span>
												</div>
											</div>
										</div>
										<div id="grupoFechasCupon" class="d-none">
											<div class="row g-2 mb-2">
												<div class="col-6">
													<label for="inicioCupon" class="form-label">Fecha de inicio</label>
													<input type="date" class="form-control" id="inicioCupon">
												</div>
												<div class="col-6">
													<label for="finCupon" class="form-label">Fecha de fin</label>
													<input type="date" class="form-control" id="finCupon">
												</div>
											</div>
										</div>
										<div id="grupoCumpleCupon" class="d-none">
											<div class="row g-2 mb-2">
												<div class="col-6">
													<label for="diasAntesCupon" class="form-label">Días antes</label>
													<input type="number" class="form-control" id="diasAntesCupon" value="15" min="0" max="365">
												</div>
												<div class="col-6">
													<label for="diasDespuesCupon" class="form-label">Días después</label>
													<input type="number" class="form-control" id="diasDespuesCupon" value="15" min="0" max="365">
												</div>
											</div>
										</div>
										<div id="grupoAsignadoCupon" class="d-none">
											<div class="alert alert-info py-2 px-3 small mb-2">
												<i class="icofont-info-circle me-1"></i>Opcional: anexar el cupón a un cliente por correo o DNI. Se enviará un correo con el código.
											</div>
											<div class="mb-2">
												<label for="correoAsignadoCupon" class="form-label">Correo del cliente</label>
												<input type="email" class="form-control" id="correoAsignadoCupon" placeholder="cliente@correo.com">
											</div>
											<div class="mb-2">
												<label for="dniAsignadoCupon" class="form-label">DNI del cliente</label>
												<input type="text" class="form-control" id="dniAsignadoCupon" placeholder="12345678" maxlength="20">
											</div>
										</div>
										<div id="grupoFidelidadCupon" class="d-none">
											<div class="mb-3">
												<label for="minComprasCupon" class="form-label"><i class="icofont-list me-1"></i>Mínimo de compras</label>
												<input type="number" class="form-control" id="minComprasCupon" min="1" step="1" placeholder="5">
												<div class="form-text">Ej. 5: el cupón se aplica en la 5.ª compra confirmada del cliente.</div>
												<div class="invalid-feedback">Ingresa un número de compras mayor a 0.</div>
											</div>
										</div>
										<div class="d-grid gap-2">
											<button type="submit" class="btn btn-primary" id="btnGuardarCupon">
												<i class="icofont-plus me-1"></i><span id="btnGuardarCuponTexto">Agregar Cupón</span>
											</button>
											<button type="button" class="btn btn-outline-secondary d-none" id="btnCancelarEdicionCupon" onclick="cancelarEdicionCupon()">
												<i class="icofont-close me-1"></i>Cancelar edición
											</button>
										</div>
									</form>
								</div>
							</div>
						</div>
						<div class="col-lg-8 col-md-7">
							<div class="table-container h-100">
								<div class="card-header d-flex justify-content-between align-items-center">
									<span><i class="bi bi-ticket-perforated me-2"></i>Cupones Registrados</span>
									<span class="badge bg-white text-primary" id="contadorCupones">0 registros</span>
								</div>
								<div class="table-responsive">
									<table class="table table-hover mb-0" id="tablaCupones">
										<thead>
											<tr>
												<th>N°</th>
												<th style="min-width:160px;">Código / Nombre</th>
												<th>Tipo</th>
												<th>Descuento</th>
												<th style="min-width:150px;">Vigencia</th>
												<th>Activo</th>
												<th class="text-center">Asignados</th>
												<th class="text-center">Acciones</th>
											</tr>
										</thead>
										<tbody id="tbodyCupones"></tbody>
									</table>
								</div>
							</div>
						</div>
					</div>
					<div class="row g-4 mt-3 d-none">
						<div class="col-12">
							<div class="card">
								<div class="card-header d-flex align-items-center gap-2">
									<i class="bi bi-lightbulb"></i><span>Ideas para otros tipos de cupones</span>
								</div>
								<div class="card-body">
									<div class="row g-2">
										
										<div class="col-md-4">
											<div class="border rounded p-2 h-100"><strong>Referidos</strong><div class="small text-muted">Cupón para quien invita y/o para el amigo.</div></div>
										</div>
										<div class="col-md-4">
											<div class="border rounded p-2 h-100"><strong>Grupo / familia</strong><div class="small text-muted">Por N viajeros o compra mínima.</div></div>
										</div>
										<div class="col-md-4">
											<div class="border rounded p-2 h-100"><strong>Recuperación de carrito abandonado</strong><div class="small text-muted">Para clientes que iniciaron una reserva y no pagaron.</div></div>
										</div>
										<div class="col-md-4">
											<div class="border rounded p-2 h-100"><strong>Reseña / encuesta post-viaje</strong><div class="small text-muted">Recompensa por calificar el servicio.</div></div>
										</div>
										<div class="col-md-4">
											<div class="border rounded p-2 h-100"><strong>Aniversario de primera compra</strong><div class="small text-muted">Incentivo de recompra.</div></div>
										</div>
										<div class="col-md-4">
											<div class="border rounded p-2 h-100"><strong>VIP / cliente frecuente</strong><div class="small text-muted">Por monto acumulado de compras.</div></div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="modal fade" id="modalAsignarCupon" tabindex="-1" aria-labelledby="modalAsignarCuponTitulo" aria-hidden="true">
					<div class="modal-dialog modal-dialog-centered">
						<div class="modal-content">
							<form id="formAsignarCupon" onsubmit="return asignarCupon(event)">
								<div class="modal-header">
									<h5 class="modal-title" id="modalAsignarCuponTitulo">Asignar cupón a cliente</h5>
									<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
								</div>
								<div class="modal-body">
									<input type="hidden" id="cuponIdAsignar">
									<div class="mb-3">
										<label for="nombreCuponAsignar" class="form-label fw-semibold">Cupón a aplicar:</label>
										<input type="text" class="form-control bg-light" id="nombreCuponAsignar" readonly tabindex="-1">
									</div>
									<div class="mb-3">
										<label for="codigoCuponAsignar" class="form-label fw-semibold">Código de Cupón:</label>
										<input type="text" class="form-control bg-light text-uppercase fw-bold" id="codigoCuponAsignar" readonly tabindex="-1">
									</div>
									<div class="alert alert-info py-2 px-3 small mb-3">
										<i class="icofont-info-circle me-1"></i>Asigne un cupón con su correo o su DNI del Cliente.
									</div>
									<div class="mb-3">
										<label for="correoModalAsignar" class="form-label">Correo del cliente</label>
										<input type="email" class="form-control" id="correoModalAsignar" placeholder="cliente@correo.com">
									</div>
									<div class="mb-3">
										<label for="dniModalAsignar" class="form-label">DNI del cliente</label>
										<input type="text" class="form-control" id="dniModalAsignar" maxlength="20" placeholder="12345678">
									</div>
									<div id="asignadosListaCupon" class="small mb-2"></div>
								</div>
								<div class="modal-footer">
									<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
									<button type="submit" class="btn btn-primary"><i class="icofont-check-circled me-1"></i>Asignar y notificar</button>
								</div>
							</form>
						</div>
					</div>
				</div>
			</div>
			<div class="tab-pane fade show active p-3" id="lateral" role="tabpanel" aria-labelledby="lateral-tab">
				<div class="row ">
					<div class="col-6">
						<div class="card">
							<div class="card-body">
								<h5>Valores de comisiones</h5>
									<label for="">Precio actual del dolar (S/)</label>
									<input type="number" value="4.5" class="form-control" id="txtDolar">
									<label for="">Porcentaje de comisión (%)</label>
									<input type="number" value="4.5" class="form-control" id="txtComision">
									<button class="btn btn-outline-primary mt-2" onclick="actualizarComisiones()"><i class="icofont-refresh"></i> Actualizar campos</button>
							</div>
						</div>

						<div class="card my-3">
							<div class="card-body">
								<h5>Sección inferior de cada tour/paquete</h5>
								<button class="btn btn-outline-primary my-3" onclick="actualizarBajo()"><i class="icofont-refresh"></i> Actualizar sección inferior</button>
								<div id="editorBajo"></div>
							</div>
						</div>
					</div>
					<div class="col-6">
						<div class="card">
							<div class="card-body">
								<h5>Panel lateral de la web</h5>
								<button class="btn btn-outline-primary my-3" onclick="actualizarPanel()"><i class="icofont-refresh"></i> Actualizar lateral</button>
								<div id="editor"> </div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div class="tab-pane fade" id="actividades" role="tabpanel" aria-labelledby="actividades-tab">
				<div class="container">
					<button class="btn btn-outline-primary mt-2" @click="crearActividad"><i class="icofont-diamond"></i> Nueva actividad</button>
					<table class="table table-hover">
						<thead>
							<tr>
								<th>N°</th>
								<th>Actividad</th>
								<th>@</th>
							</tr>
						</thead>
						<tbody>
							<tr v-for="(actividad, indice) in actividades" :key="actividad.id">
								<td>{{indice+1}}</td>
								<td>{{actividad.concepto}}</td>
								<td><button type="button" class="btn btn-sm btn-outline-success mx-1" @click="editarActividad(indice)"><i class="icofont-edit"></i></button>
								<button type="button" class="btn btn-sm btn-outline-danger mx-1" @click="eliminarActividad(indice)"><i class="icofont-ui-delete"></i></button></td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>

			<div class="tab-pane fade" id="categorias" role="tabpanel" aria-labelledby="categorias-tab">
			<div class="container">
				<button class="btn btn-outline-primary mt-2" @click="crearCategoria"><i class="icofont-diamond"></i> Nueva categoría</button>
					<table class="table table-hover">
						<thead>
							<tr>
								<th>N°</th>
								<th>Categoría</th>
								<th>@</th>
							</tr>
						</thead>
						<tbody>
							<tr v-for="(categoria, indice) in categorias" :key="categoria.id">
								<td>{{indice+1}}</td>
								<td>{{categoria.concepto}}</td>
								<td><button type="button" class="btn btn-sm btn-outline-success mx-1" @click="editarCategoria(indice)"><i class="icofont-edit"></i></button>
								<button type="button" class="btn btn-sm btn-outline-danger mx-1" @click="eliminarCategoria(indice)"><i class="icofont-ui-delete"></i></button></td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>

			<div class="tab-pane" id="hospedajes" role="tabpanel" aria-labelledby="hospedajes-tab">
				<button class="btn btn-outline-primary mt-2" @click="crearHospedaje"><i class="icofont-diamond"></i> Nuevo alojamiento</button>
				<table class="table table-hover">
						<thead>
							<tr>
								<th>N°</th>
								<th>Hospedaje</th>
								<th>@</th>
							</tr>
						</thead>
						<tbody>
							<tr v-for="(hospedaje, indice) in hospedajes" :key="hospedaje.id">
								<td>{{indice+1}}</td>
								<td>{{hospedaje.alojamiento}}</td>
								<td>
								<button type="button" class="btn btn-sm btn-outline-danger mx-1" @click="eliminarHospedaje(indice)"><i class="icofont-ui-delete"></i></button></td>
							</tr>
						</tbody>
					</table>
			</div>

			<div class="tab-pane fade" id="sitemap" role="tabpanel" aria-labelledby="sitemap-tab">
				<p>Para actualizar el sitemap de productos personalizados, haga click en el botón de abajo:</p>
				<button class="btn btn-outline-primary" @click="enviarSitemap()">Enviar Sitemap XML</button>
			</div>
			<div class="tab-pane fade" id="promos" role="tabpanel" aria-labelledby="promos-tab">
				<div class="container-fluid py-4 px-4">
				<!-- Fila: texto general de descuentos -->
				<div class="row g-4 mb-1">
					<div class="col-12">
						<div class="card">
							<button class="btn w-100 d-flex justify-content-between align-items-center p-3 border-0 bg-white" type="button" id="btnToggleTextoDescuento" data-bs-toggle="collapse" data-bs-target="#panelTextoDescuento" aria-expanded="false" aria-controls="panelTextoDescuento">
								<span class="fw-semibold">
									<i class="icofont-file-text me-1"></i>Términos y condiciones de la promoción
								</span>
								<i class="icofont-rounded-down icono-acordeon"></i>
							</button>
							<div class="collapse" id="panelTextoDescuento">
								<div class="card-body p-4 pt-0">
									<div class="alert alert-info py-2 px-3 mb-2">
										<small><i class="icofont-info-circle me-1"></i>Use las variables <code>{fecha_inicio}</code> y <code>{fecha_fin}</code> para asignar las fechas automáticamente.</small>
									</div>
									<textarea class="form-control" id="textoDescuento" rows="3" placeholder="Texto que se mostrará en los descuentos..."></textarea>
									<div class="d-flex align-items-center gap-2 mt-2 d-none" id="accionesTextoDescuento">
										<button class="btn btn-success" type="button" id="btnGuardarTextoDescuento" title="Guardar cambios" onclick="guardarTextoDescuento()">
											<i class="icofont-check-circled"></i>
										</button>
										<button class="btn btn-danger" type="button" id="btnDescartarTextoDescuento" title="Descartar cambios" onclick="cancelarTextoDescuento()">
											<i class="icofont-close-circled"></i>
										</button>
									</div>
									<small id="msgTextoDescuento" class="d-block mt-1"></small>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="row g-4">
					<!-- Columna 1: Formulario -->
					<div class="col-lg-4 col-md-5">
						<div class="card h-100">
							<!-- <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Descuento</div> -->
							<div class="card-body p-4">
								<form id="descuentoForm" onsubmit="return agregarDescuento(event)" novalidate>
									<!-- Nombre del descuento -->
									<div class="mb-3">
										<label for="nombreDescuento" class="form-label">
											<i class="bi bi-tag me-1"></i>Descuento
										</label>
										<input type="text" class="form-control" id="nombreDescuento" placeholder="Semana Santa 2026" required>
										<div class="invalid-feedback">Por favor ingresa un nombre válido.</div>
									</div>

									<!-- Tipo de descuento -->
									<div class="mb-3">
										<label for="tipoDescuento" class="form-label">
											<i class="bi bi-list-check me-1"></i>Tipo de Descuento
										</label>
										<select class="form-select" id="tipoDescuento" required>
											<option value="" selected disabled>Selecciona el tipo...</option>
											<option value="combo">Promoción</option>
											<option value="porcentaje">Porcentaje (%)</option>
											<option value="monto">Monto Fijo (S/)</option>
											<option value="umbral_monto">Umbral de compra - Monto fijo (S/)</option>
											<option value="umbral_porcentaje">Umbral de compra - Porcentaje (%)</option>
										</select>
										<div class="invalid-feedback">Por favor selecciona un tipo.</div>
									</div>

									<!-- Valor del descuento -->
									<div class="mb-3" id="grupoValor">
										<label for="valorDescuento" class="form-label">
											<i class="bi bi-cash-coin me-1"></i>Valor del Descuento
										</label>
										<div class="input-group">
												<input type="number" class="form-control valor-input" id="valorDescuento" placeholder="0.00" min="0" step="1" required>
												<span class="input-group-text" id="simboloTipo">%</span>
										</div>
										<div class="invalid-feedback">Por favor ingresa un valor válido mayor a 0.</div>
									</div>

									<!-- Umbral de compra (monto mínimo + valor del descuento) -->
									<div class="d-none" id="grupoUmbral">
										<div class="mb-3">
											<label for="umbralMinimo" class="form-label">
												<i class="bi bi-cart-check me-1"></i>Monto mínimo de compra
											</label>
											<div class="input-group">
												<span class="input-group-text">S/</span>
												<input type="number" class="form-control" id="umbralMinimo" placeholder="1000" min="0" step="0.01">
											</div>
											<div class="invalid-feedback">Por favor ingresa el monto mínimo de compra.</div>
										</div>
										<div class="mb-3">
											<label for="umbralDescuento" class="form-label">
												<i class="bi bi-tags me-1"></i>Descuento aplicado
											</label>
											<div class="input-group">
												<input type="number" class="form-control" id="umbralDescuento" placeholder="100" min="0" step="0.01">
												<span class="input-group-text" id="simboloUmbral">S/</span>
											</div>
											<div class="invalid-feedback">Por favor ingresa el valor del descuento.</div>
										</div>
									</div>

									<!-- Fecha de inicio -->
									<div class="mb-3">
										<label for="fechaInicio" class="form-label">
											<i class="bi bi-calendar-event me-1"></i>Fecha de Inicio
										</label>
										<input type="date" class="form-control" id="fechaInicio" required>
										<div class="invalid-feedback">Por favor selecciona una fecha de inicio.</div>
									</div>

									<!-- Fecha de fin -->
									<div class="mb-3">
										<label for="fechaFin" class="form-label">
											<i class="bi bi-calendar-check me-1"></i>Fecha de Fin
										</label>
										<input type="date" class="form-control" id="fechaFin" required>
										<div class="invalid-feedback">La fecha de fin debe ser posterior a la de inicio.</div>
									</div>

									<!-- Alcance del descuento -->
									<div class="mb-3">
										<label for="alcanceDescuento" class="form-label">
											<i class="bi bi-geo-alt me-1"></i>Alcance
										</label>
										<select class="form-select" id="alcanceDescuento" required>
												<option value="individual" selected>Producto específico</option>
												<option value="pais">País (Perú)</option>
												<option value="departamento">Departamento</option>
												<option value="ciudad">Ciudad</option>
												<option value="half_day">Half day</option>
												<option value="tours">Tours</option>
												<option value="paquetes">Paquetes Turísticos</option>
												<option value="viaje_de_promocion">Viajes de promoción</option>
										</select>
										<div class="invalid-feedback">Selecciona un alcance.</div>
									</div>

									<!-- País (se muestra cuando alcance = 'pais') -->
									<div class="mb-3 d-none" id="grupoPais">
										<label class="form-label">País</label>
										<input type="text" class="form-control" value="Perú" disabled>
										<input type="hidden" id="paisDescuento" value="140">
									</div>

									<!-- Departamento (se muestra cuando alcance = 'departamento') -->
									<div class="mb-3 d-none" id="grupoDepartamento">
										<label for="departamentoDescuento" class="form-label">Departamento</label>
										<select class="form-select" id="departamentoDescuento">
											<option value="">Seleccione...</option>
											<option value="0">Amazonas</option>
											<option value="1">Ancash</option>
											<option value="2">Apurimac</option>
											<option value="3">Arequipa</option>
											<option value="4">Ayacucho</option>
											<option value="5">Cajamarca</option>
											<option value="6">Cusco</option>
											<option value="7">Callao</option>
											<option value="8">Huancavelica</option>
											<option value="9">Huánuco</option>
											<option value="10">Ica</option>
											<option value="11">Junín</option>
											<option value="12">La Libertad</option>
											<option value="13">Lambayeque</option>
											<option value="14">Lima</option>
											<option value="15">Loreto</option>
											<option value="16">Madre de Dios</option>
											<option value="17">Moquegua</option>
											<option value="18">Pasco</option>
											<option value="19">Piura</option>
											<option value="20">Puno</option>
											<option value="21">San Martín</option>
											<option value="22">Tacna</option>
											<option value="23">Tumbes</option>
											<option value="24">Ucayali</option>
										</select>
									</div>

									<!-- Ciudad (se muestra cuando alcance = 'ciudad') -->
									<div class="mb-3 d-none" id="grupoCiudad">
										<label for="ciudadDescuento" class="form-label">Ciudad</label>
										<input type="text" class="form-control" id="ciudadDescuento" placeholder="Huancayo">
									</div>

									<!-- Botón submit -->

									<div class="d-grid gap-2">
										<button type="submit" class="btn btn-primary" id="btnGuardarDescuento">
											<i class="bi bi-plus-lg me-2"></i><span id="btnGuardarTexto">Agregar Descuento</span>
										</button>
										<button type="button" class="btn btn-outline-secondary d-none" id="btnCancelarEdicion" onclick="cancelarEdicion()">
											<i class="bi bi-x-lg me-2"></i>Cancelar edición
										</button>
									</div>
								</form>
							</div>
						</div>
					</div>

					<!-- Columna 2: Tabla -->
					<div class="col-lg-8 col-md-7">
						<div class="table-container h-100">
							<div class="card-header d-flex justify-content-between align-items-center">
								<span><i class="bi bi-table me-2"></i>Descuentos Registrados</span>
								<span class="badge bg-white text-primary" id="contadorDescuentos">0 registros</span>
							</div>
							<div class="table-responsive">
								<table class="table table-hover mb-0" id="tablaDescuentos">
									<thead>
										<tr>
											<th>Imagen</th>
											<th style="min-width: 190px;">Nombre</th>
											<th>Visible</th>
											<th>Alcance</th>
											<th>Tipo</th>
											<th style="min-width: 120px;">Valor</th>
											<th>Inicio</th>
											<th>Fin</th>
											<th class="text-center">Acciones</th>
											</tr>
										</thead>
										<tbody id="tbodyDescuentos">
											<tr id="emptyRow">
												<td colspan="9" class="empty-state">
												<i class="bi bi-inbox"></i>
												<p class="mb-0">No hay descuentos registrados</p>
												<small>Agrega uno desde el formulario</small>
											</td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>


		
	</div>

	<script src="https://unpkg.com/vue@3"></script>

	
	<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.10.2/dist/umd/popper.min.js" integrity="sha384-7+zCNj/IqJ95wo16oMtfsKbZ9ccEh31eOz1HGyDuCQ6wgnyJNSYdrPa03rtR1zdB" crossorigin="anonymous"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.min.js" integrity="sha384-QJHtvGhmr9XOIpI6YVutG+2QOK9T+ZnN4kzFN1RtK3zEFEIsxhlmWl5/YESvpZ13" crossorigin="anonymous"></script>
	<script src="./js/quill.min.js"></script>
	
	<script src="js/axios.min.js"></script>
	<script src="js/moment.min.js"></script>
	<script src="./configuracion.js?v=1.0"></script>
	<script>
		var quill, quillBajo, comision, dolar, descuentosData = [], editandoId = null;
		var cuponesData = [], editandoCuponId = null;
		var toolBarOptions = [
			[{ 'header': [false, 2, 3, 4, 5] }],
				//[{ 'size': ['small', false, 'large'] }],
				[{ 'align': [] }],
				['bold', 'italic','underline', 'strike'],
				['link', 'image'],
				[{ list: 'ordered' }, { list: 'bullet' }],
			];
		

		function imageHandler() {
			var range = this.quill.getSelection();
			var value = prompt('¿Cuál es la URL de la imágen?');
			if(value){
					this.quill.insertEmbed(range.index, 'image', value, Quill.sources.USER);
			}
 		}
		async function actualizarPanel(){
			let datos = new FormData();
			datos.append('panel',  quill.root.innerHTML.trim() )
			let respServ = await fetch("https://grupoeuroandino.com/app/api/actualizarPanel.php",{
				method:'POST', body: datos
			});
			if( await respServ.text() =='ok' ){
				alert('Guardado exitoso')
			}else{
				alert('Hubo un error')
			}
		}
		async function actualizarBajo(){
			let datos = new FormData();
			datos.append('contenido',  quillBajo.root.innerHTML.trim() )
			let respServ = await fetch("https://grupoeuroandino.com/app/api/actualizarInferior.php",{
				method:'POST', body: datos
			});
			if( await respServ.text() =='ok' ){
				alert('Guardado exitoso')
			}else{
				alert('Hubo un error')
			}
		}
		async function cargarPanel(){
			let respServ = await fetch("https://grupoeuroandino.com/app/api/cargarPanel.php");
			let serv = await respServ.json();
			document.getElementById('txtDolar').value = serv.dolar
			document.getElementById('txtComision').value = serv.comision
			quill.setContents([]);
			quill.clipboard.dangerouslyPasteHTML(0, serv.lateral);
			quillBajo.clipboard.dangerouslyPasteHTML(0, serv.inferior);
		}
		async function agregarDescuento(e){
		e.preventDefault();
		let form = document.getElementById('descuentoForm');
		if(!form.checkValidity()){ form.classList.add('was-validated'); return false; }

		let tipo = document.getElementById('tipoDescuento').value;
		let valor;
		if(tipo == 'umbral_monto' || tipo == 'umbral_porcentaje'){
			// El primer elemento es el mínimo de compra y el segundo el descuento
			let minimo = parseFloat(document.getElementById('umbralMinimo').value) || 0;
			let dscto = parseFloat(document.getElementById('umbralDescuento').value) || 0;
			valor = JSON.stringify([minimo, dscto]);
		} else {
			valor = document.getElementById('valorDescuento').value;
			if(tipo == 'combo' && !/^\d+x\d+$/i.test(valor)){
				alert('El valor del descuento combo debe tener el formato: (2x1, 3x2)');
				return false;
			}
		}

		let alcance = document.getElementById('alcanceDescuento').value;
		let descuento = {
			promocion: document.getElementById('nombreDescuento').value,
			tipo: tipo,
			valor: valor,
			inicio: document.getElementById('fechaInicio').value,
			fin: document.getElementById('fechaFin').value,
			alcance: alcance,
			pais_id: document.getElementById('paisDescuento').value,
			departamento: alcance === 'departamento' ? document.getElementById('departamentoDescuento').value : '',
			ciudad: alcance === 'ciudad' ? document.getElementById('ciudadDescuento').value.trim() : '',
			visible: 1
		};
		try {
			if(editandoId) descuento.id = editandoId;
			let resp = await axios.post(window.lugarApi + 'Descuentos.php', {
				pedir: editandoId ? 'actualizarPromocion' : 'crearPromocion',
				descuento: descuento
			});
			if(resp.data == 'ok'){
				alert(editandoId ? 'Descuento actualizado correctamente' : 'Descuento agregado correctamente');
				cancelarEdicion();
				listarDescuentos();
			}else{
				alert('Hubo un error al guardar');
			}
		} catch (error) {
			alert('Error de conexión');
		}
		return false;
	}
	function editarDescuento(id){
		let d = descuentosData.find(x => x.id == id);
		if(!d) return;
		editandoId = id;

		document.getElementById('nombreDescuento').value = d.promocion || '';
		document.getElementById('fechaInicio').value = d.inicio || '';
		document.getElementById('fechaFin').value = d.fin || '';

		let selTipo = document.getElementById('tipoDescuento');
		selTipo.value = d.tipo;
		selTipo.dispatchEvent(new Event('change'));

		if(d.tipo == 'umbral_monto' || d.tipo == 'umbral_porcentaje'){
			let partes = parsearUmbral(d.valor);
			document.getElementById('umbralMinimo').value = partes[0] ?? '';
			document.getElementById('umbralDescuento').value = partes[1] ?? '';
		} else {
			document.getElementById('valorDescuento').value = d.valor || '';
		}

		let selAlcance = document.getElementById('alcanceDescuento');
		selAlcance.value = d.alcance || 'individual';
		selAlcance.dispatchEvent(new Event('change'));

		document.getElementById('departamentoDescuento').value = (d.departamento === null || d.departamento === undefined) ? '' : d.departamento;
		document.getElementById('ciudadDescuento').value = d.ciudad || '';

		document.getElementById('descuentoForm').classList.remove('was-validated');
		document.getElementById('btnGuardarTexto').textContent = 'Guardar cambios';
		document.getElementById('btnCancelarEdicion').classList.remove('d-none');
		document.getElementById('nombreDescuento').focus();
		window.scrollTo({ top: 0, behavior: 'smooth' });
	}
	function cancelarEdicion(){
		editandoId = null;
		let form = document.getElementById('descuentoForm');
		form.reset();
		form.classList.remove('was-validated');
		document.getElementById('tipoDescuento').dispatchEvent(new Event('change'));
		document.getElementById('alcanceDescuento').dispatchEvent(new Event('change'));
		document.getElementById('btnGuardarTexto').textContent = 'Agregar Descuento';
		document.getElementById('btnCancelarEdicion').classList.add('d-none');
	}
	var textoDescuentoOriginal = '';
	function hayCambiosTextoDescuento(){
		let area = document.getElementById('textoDescuento');
		return area ? area.value !== textoDescuentoOriginal : false;
	}
	function actualizarBotonTextoDescuento(){
		let cont = document.getElementById('accionesTextoDescuento');
		if(cont) cont.classList.toggle('d-none', !hayCambiosTextoDescuento());
	}
	function estadoTextoDescuento(msg, clase){
		let span = document.getElementById('msgTextoDescuento');
		if(!span) return;
		span.textContent = msg;
		span.className = 'd-block mt-1 ' + (clase || '');
	}
	async function cargarTextoDescuento(){
		try {
			let resp = await axios.post(window.lugarApi + 'TextoDescuento.php', { pedir: 'obtener' });
			textoDescuentoOriginal = resp.data || '';
			document.getElementById('textoDescuento').value = textoDescuentoOriginal;
			actualizarBotonTextoDescuento();
		} catch (error) {
			estadoTextoDescuento('No se pudo cargar el texto', 'text-danger');
		}
	}
	async function guardarTextoDescuento(){
		if(!hayCambiosTextoDescuento()) return;
		let valor = document.getElementById('textoDescuento').value;
		try {
			let resp = await axios.post(window.lugarApi + 'TextoDescuento.php', { pedir: 'actualizar', contenido: valor });
			if(resp.data == 'ok'){
				textoDescuentoOriginal = valor;
				actualizarBotonTextoDescuento();
				estadoTextoDescuento('Cambios guardados', 'text-success');
			}else{
				estadoTextoDescuento('Hubo un error al guardar', 'text-danger');
			}
		} catch (error) {
			estadoTextoDescuento('Error de conexión', 'text-danger');
		}
	}
	function cancelarTextoDescuento(){
		document.getElementById('textoDescuento').value = textoDescuentoOriginal;
		actualizarBotonTextoDescuento();
		estadoTextoDescuento('', '');
	}
	function nombreDepartamento(id){
		let opciones = document.getElementById('departamentoDescuento').options;
		let opcion = Array.from(opciones).find(opcion => opcion.value === String(id));
		return opcion ? opcion.textContent : id;
	}
	function parsearUmbral(valor){
		try {
			let partes = JSON.parse(valor);
			return Array.isArray(partes) ? partes : [];
		} catch (error) {
			return [];
		}
	}
	function alcanceEtiqueta(alcance){
		if(alcance === 'viaje_de_promocion') return 'Viajes de promoción';
		if(alcance === 'half_day') return 'Half day';
		return alcance || 'Paquete turístico';
	}
	function tipoDescuentoEtiqueta(p){
		if(p.tipo == 'combo') return 'Promoción';
		if(p.tipo == 'porcentaje' || p.tipo == 'umbral_porcentaje') return '%';
		return 'S/';
	}
	function valorDescuentoEtiqueta(p){
		if(p.tipo == 'umbral_monto' || p.tipo == 'umbral_porcentaje'){
			let partes = parsearUmbral(p.valor);
			let sufijo = p.tipo == 'umbral_porcentaje' ? '%' : '';
			let prefijo = p.tipo == 'umbral_porcentaje' ? '' : 'S/ ';
			return `Mín. S/ ${partes[0] ?? ''} <i class="icofont-arrow-right"></i> ${prefijo}${partes[1] ?? ''}${sufijo}`;
		}
		return `${p.valor}${p.tipo == 'porcentaje' ? '%' : ''}`;
	}
	async function listarDescuentos(){
		try {
			let resp = await axios.post(window.lugarApi + 'Descuentos.php', {
				pedir: 'listarPromociones'
			});
			let tbody = document.getElementById('tbodyDescuentos');
			let contador = document.getElementById('contadorDescuentos');
			descuentosData = resp.data;
			if(resp.data.length > 0){
				tbody.innerHTML = resp.data.map(p => /*html*/
					`<tr>
						<td><img src="${p.imagen || './images/discount.png'}" width="35" height="auto" class="rounded"></td>
						<td>${p.promocion}</td>
						<td>
							<div class="form-check form-switch d-flex align-items-center gap-2 mb-0">
								<input class="form-check-input mt-0" type="checkbox" role="switch" id="visible_${p.id}" ${Number(p.visible) === 1 ? 'checked' : ''} onchange="cambiarVisible(${p.id}, this)">
								<label class="estado-visible mb-0" for="visible_${p.id}">${Number(p.visible) === 1 ? 'Sí' : 'No'}</label>
							</div>
						</td>
						<td class="text-capitalize">
							${alcanceEtiqueta(p.alcance)}
							${p.alcance === 'ciudad' && p.ciudad ? `<small class="d-block text-muted">${p.ciudad}</small>` : ''}
							${p.alcance === 'departamento' && p.departamento !== null && p.departamento !== '' ? `<small class="d-block text-muted">${nombreDepartamento(p.departamento)}</small>` : ''}
						</td>
						<td>${tipoDescuentoEtiqueta(p)}</td>
						<td>${valorDescuentoEtiqueta(p)}</td>
						<td>${fechaLatam(p.inicio)}</td>
						<td>${fechaLatam(p.fin)}</td>
						<td class="text-center text-nowrap">
							<button class="btn btn-sm btn-outline-primary" title="Editar descuento" onclick="editarDescuento(${p.id})"><i class="icofont-edit"></i></button>
							<button class="btn btn-sm btn-outline-success" title="Adjuntar imágen" onclick="adjuntarFoto(${p.id})" ><i class="icofont-cloud-upload"></i></button>
							<button class="btn btn-sm btn-outline-danger" title="Eliminar descuento" onclick="borrarDescuento(${p.id})"><i class="icofont-ui-delete"></i></button>
						</td>
					</tr>`
				).join('');
				contador.textContent = resp.data.length + ' registros';
			}else{
				tbody.innerHTML = '<tr id="emptyRow"><td colspan="9" class="empty-state"><i class="bi bi-inbox"></i><p class="mb-0">No hay descuentos registrados</p><small>Agrega uno desde el formulario</small></td></tr>';
				contador.textContent = '0 registros';
			}
		} catch (error) {
			console.error(error);
		}
	}
	async function cambiarVisible(id, el){
		let visible = el.checked ? 1 : 0;
		try {
			let resp = await axios.post(window.lugarApi + 'Descuentos.php', {
				pedir: 'cambiarVisible', id: id, visible: visible
			});
			if(resp.data == 'ok'){
				let d = descuentosData.find(x => x.id == id);
				if(d) d.visible = visible;
				let label = el.parentElement.querySelector('.estado-visible');
				if(label) label.textContent = visible === 1 ? 'Sí' : 'No';
			}else{
				el.checked = !el.checked;
				alert('Hubo un error al actualizar la visibilidad');
			}
		} catch (error) {
			el.checked = !el.checked;
			alert('Error de conexión');
		}
	}
	async function adjuntarFoto(id){
		let url = prompt('¿Cuál es la URL de la imagen?');
		if(url){
			try {
				let resp = await axios.post(window.lugarApi + 'Descuentos.php', {
					pedir: 'adjuntarFoto', id: id, url: url
				});
				if(resp.data == 'ok') listarDescuentos();
			} catch (error) {
				alert('Error de conexión');
			}
		}
	}
	async function borrarDescuento(id){
		if(confirm('¿Desea borrar este descuento?')){
			try {
				let resp = await axios.post(window.lugarApi + 'Descuentos.php', {
					pedir: 'borrarPromocion', id: id
				});
				if(resp.data == 'ok') listarDescuentos();
			} catch (error) {
				alert('Error de conexión');
			}
		}
	}
	
	document.addEventListener('DOMContentLoaded', function(){
		document.getElementById('tipoDescuento').addEventListener('change', function(){
			let tipo = this.value;
			let valorInput = document.getElementById('valorDescuento');
			let simbolo = document.getElementById('simboloTipo');
			let esUmbral = tipo == 'umbral_monto' || tipo == 'umbral_porcentaje';

			document.getElementById('grupoValor').classList.toggle('d-none', esUmbral);
			document.getElementById('grupoUmbral').classList.toggle('d-none', !esUmbral);
			valorInput.disabled = esUmbral;
			document.getElementById('umbralMinimo').required = esUmbral;
			document.getElementById('umbralDescuento').required = esUmbral;

			if(esUmbral){
				document.getElementById('simboloUmbral').textContent = tipo == 'umbral_porcentaje' ? '%' : 'S/';
			}else if(tipo == 'combo'){
				valorInput.type = 'text';
				valorInput.placeholder = '2x1';
				valorInput.removeAttribute('min');
				valorInput.removeAttribute('step');
				simbolo.style.display = 'none';
			} else {
				valorInput.type = 'number';
				valorInput.placeholder = '0.00';
				valorInput.min = 0;
				valorInput.step = '0.01';
				simbolo.style.display = '';
				simbolo.textContent = tipo == 'porcentaje' ? '%' : 'S/';
			}
		});
		document.getElementById('alcanceDescuento').addEventListener('change', function(){
			document.getElementById('grupoPais').classList.add('d-none');
			document.getElementById('grupoDepartamento').classList.add('d-none');
			document.getElementById('grupoCiudad').classList.add('d-none');
			if(this.value === 'pais') document.getElementById('grupoPais').classList.remove('d-none');
			else if(this.value === 'departamento') document.getElementById('grupoDepartamento').classList.remove('d-none');
			else if(this.value === 'ciudad') document.getElementById('grupoCiudad').classList.remove('d-none');
		});
		document.getElementById('textoDescuento').addEventListener('input', function(){
			actualizarBotonTextoDescuento();
			estadoTextoDescuento('', '');
		});
		listarDescuentos();
		cargarTextoDescuento();
	});
	function fechaLatam(fecha){
		return( moment(fecha, 'YYYY-MM-DD').format('DD/MM/YYYY') )
	}
	function escCupon(valor){
		return String(valor === null || valor === undefined ? '' : valor).replace(/[&<>"']/g, function(c){
			return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
		});
	}
	function tipoCuponEtiqueta(tipo){
		if(tipo === 'cumpleanos') return 'Cumpleaños';
		if(tipo === 'evento') return 'Evento';
		if(tipo === 'asignado') return 'Cliente específico';
		if(tipo === 'bienvenida') return 'Bienvenido';
		if(tipo === 'fidelidad') return 'Fidelidad';
		return tipo || '';
	}
	function descuentoCuponEtiqueta(c){
		let valor = parseFloat(c.valor_descuento) || 0;
		return c.tipo_descuento === 'porcentaje' ? (valor + '%') : ('S/ ' + valor.toFixed(2));
	}
	function vigenciaCuponTexto(c){
		if(c.tipo === 'cumpleanos') return '±' + (c.dias_antes ?? 15) + '/' + (c.dias_despues ?? 15) + ' días del cumpleaños';
		if(c.tipo === 'bienvenida') return 'Ilimitado';
		if(c.tipo === 'fidelidad') return 'Compra #' + (Number(c.min_compras) || 0);
		if(c.inicio && c.fin) return fechaLatam(c.inicio) + ' - ' + fechaLatam(c.fin);
		if(c.inicio) return 'Desde ' + fechaLatam(c.inicio);
		if(c.fin) return 'Hasta ' + fechaLatam(c.fin);
		return 'Sin fecha límite';
	}
	async function listarCupones(){
		try {
			let resp = await axios.post(window.lugarApi + 'Cupones.php', { pedir: 'listar' });
			let data = Array.isArray(resp.data) ? resp.data : [];
			cuponesData = data;
			let tbody = document.getElementById('tbodyCupones');
			let contador = document.getElementById('contadorCupones');
			if(!tbody) return;
			if(data.length > 0){
				tbody.innerHTML = data.map((c, i) => {
					let asignados = Array.isArray(c.asignados) ? c.asignados : [];
					let asignadosHtml = asignados.length;
					return `<tr>
						<td>${i+1}</td>
						<td><strong>${escCupon(c.codigo)}</strong><small class="d-block text-muted">${escCupon(c.nombre)}</small></td>
						<td>${tipoCuponEtiqueta(c.tipo)}</td>
						<td>${descuentoCuponEtiqueta(c)}</td>
						<td class="small">${escCupon(vigenciaCuponTexto(c))}</td>
						<td>
							<div class="form-check form-switch d-flex align-items-center gap-2 mb-0">
								<input class="form-check-input mt-0" type="checkbox" role="switch" id="activoCupon_${Number(c.id)}" ${Number(c.activo) === 1 ? 'checked' : ''} onchange="cambiarActivoCupon(${Number(c.id)}, this)">
								<label class="estado-visible mb-0" for="activoCupon_${Number(c.id)}">${Number(c.activo) === 1 ? 'Sí' : 'No'}</label>
							</div>
						</td>
						<td class="text-center">${asignadosHtml}</td>
						<td class="text-center text-nowrap">
							<button class="btn btn-sm btn-outline-primary" title="Editar cupón" onclick="editarCupon(${Number(c.id)})"><i class="icofont-edit"></i></button>
							<button class="btn btn-sm btn-outline-success" title="Asignar cliente" onclick="abrirAsignarCupon(${Number(c.id)})"><i class="icofont-user"></i></button>
							<button class="btn btn-sm btn-outline-danger" title="Eliminar cupón" onclick="borrarCupon(${Number(c.id)})"><i class="icofont-ui-delete"></i></button>
						</td>
					</tr>`;
				}).join('');
				contador.textContent = data.length + ' registros';
			} else {
				tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No hay cupones registrados</td></tr>';
				contador.textContent = '0 registros';
			}
		} catch (error) {
			console.error(error);
		}
	}
	function actualizarCamposCupon(){
		let tipoSel = document.getElementById('tipoCupon');
		let fechas = document.getElementById('grupoFechasCupon');
		let cumple = document.getElementById('grupoCumpleCupon');
		let asig = document.getElementById('grupoAsignadoCupon');
		let fidel = document.getElementById('grupoFidelidadCupon');
		if(!tipoSel || !fechas || !cumple || !asig) return;
		let tipo = tipoSel.value;
		fechas.classList.add('d-none');
		cumple.classList.add('d-none');
		asig.classList.add('d-none');
		if(fidel) fidel.classList.add('d-none');
		let inicioReq = false, finReq = false;
		if(tipo === 'evento'){
			fechas.classList.remove('d-none');
			inicioReq = true;
			finReq = true;
		} else if(tipo === 'cumpleanos'){
			cumple.classList.remove('d-none');
		} else if(tipo === 'asignado'){
			fechas.classList.remove('d-none');
			asig.classList.remove('d-none');
		} else if(tipo === 'fidelidad'){
			if(fidel) fidel.classList.remove('d-none');
		}
		document.getElementById('inicioCupon').required = inicioReq;
		document.getElementById('finCupon').required = finReq;
		let minInput = document.getElementById('minComprasCupon');
		if(minInput) minInput.required = (tipo === 'fidelidad');
	}
	async function guardarCupon(e){
		e.preventDefault();
		let form = document.getElementById('cuponForm');
		if(!form.checkValidity()){
			let invalido = form.querySelector(':invalid');
			let etiqueta = (invalido && invalido.id) ? form.querySelector('label[for="' + invalido.id + '"]') : null;
			let campo = etiqueta ? etiqueta.textContent.trim() : '';
			alert(campo ? 'Revisa el campo: ' + campo : 'Revisa los campos obligatorios del cupón.');
			return false;
		}
		let tipo = document.getElementById('tipoCupon').value;
		let inicio = document.getElementById('inicioCupon').value || '';
		let fin = document.getElementById('finCupon').value || '';
		let cupon = {
			codigo: document.getElementById('codigoCupon').value.replace(/\s+/g, '').toUpperCase(),
			nombre: document.getElementById('nombreCupon').value.trim(),
			tipo: tipo,
			tipo_descuento: document.getElementById('tipoDescuentoCupon').value,
			valor_descuento: document.getElementById('valorCupon').value,
			inicio: null,
			fin: null,
			dias_antes: document.getElementById('diasAntesCupon').value,
			dias_despues: document.getElementById('diasDespuesCupon').value,
			min_compras: 0,
			correo: '',
			dni: ''
		};
		if(tipo === 'evento'){
			if(!inicio || !fin){ alert('Debes indicar fecha de inicio y fin para un cupón de evento.'); return false; }
			if(fin < inicio){ alert('La fecha de fin debe ser posterior a la de inicio.'); return false; }
			cupon.inicio = inicio;
			cupon.fin = fin;
		} else if(tipo === 'asignado'){
			if(inicio || fin){
				if(inicio && fin && fin < inicio){ alert('La fecha de fin debe ser posterior a la de inicio.'); return false; }
				cupon.inicio = inicio || null;
				cupon.fin = fin || null;
			}
			cupon.correo = document.getElementById('correoAsignadoCupon').value.trim();
			cupon.dni = document.getElementById('dniAsignadoCupon').value.trim();
		} else if(tipo === 'fidelidad'){
			let minCompras = parseInt(document.getElementById('minComprasCupon').value, 10);
			if(!minCompras || minCompras < 1){ alert('Ingresa el mínimo de compras para el cupón de fidelidad.'); return false; }
			cupon.min_compras = minCompras;
		}
		if(editandoCuponId) cupon.id = editandoCuponId;
		try {
			let resp = await axios.post(window.lugarApi + 'Cupones.php', {
				pedir: editandoCuponId ? 'actualizar' : 'crear',
				cupon: cupon
			});
			if(resp.data && resp.data.ok){
				alert(resp.data.mensaje || (editandoCuponId ? 'Cupón actualizado correctamente' : 'Cupón agregado correctamente'));
				cancelarEdicionCupon();
				listarCupones();
			} else {
				alert((resp.data && resp.data.error) || 'Hubo un error al guardar el cupón');
			}
		} catch (error) {
			let msg = error && error.response && error.response.data && error.response.data.error;
			alert(msg || 'Error de conexión');
		}
		return false;
	}
	function editarCupon(id){
		let c = cuponesData.find(x => Number(x.id) === Number(id));
		if(!c) return;
		editandoCuponId = id;
		document.getElementById('codigoCupon').value = c.codigo || '';
		document.getElementById('nombreCupon').value = c.nombre || '';
		let tipoSel = document.getElementById('tipoCupon');
		tipoSel.value = c.tipo || 'evento';
		tipoSel.dispatchEvent(new Event('change'));
		let tdSel = document.getElementById('tipoDescuentoCupon');
		tdSel.value = c.tipo_descuento || 'porcentaje';
		tdSel.dispatchEvent(new Event('change'));
		document.getElementById('valorCupon').value = c.valor_descuento ?? '';
		document.getElementById('inicioCupon').value = (c.tipo === 'bienvenida' || c.tipo === 'fidelidad') ? '' : (c.inicio || '');
		document.getElementById('finCupon').value = (c.tipo === 'bienvenida' || c.tipo === 'fidelidad') ? '' : (c.fin || '');
		document.getElementById('diasAntesCupon').value = c.dias_antes ?? 15;
		document.getElementById('diasDespuesCupon').value = c.dias_despues ?? 15;
		document.getElementById('minComprasCupon').value = (c.tipo === 'fidelidad' && Number(c.min_compras) >= 1) ? c.min_compras : '';
		document.getElementById('correoAsignadoCupon').value = '';
		document.getElementById('dniAsignadoCupon').value = '';
		document.getElementById('cuponForm').classList.remove('was-validated');
		document.getElementById('btnGuardarCuponTexto').textContent = 'Guardar cambios';
		document.getElementById('btnCancelarEdicionCupon').classList.remove('d-none');
		document.getElementById('codigoCupon').focus();
		window.scrollTo({ top: 0, behavior: 'smooth' });
	}
	function cancelarEdicionCupon(){
		editandoCuponId = null;
		let form = document.getElementById('cuponForm');
		if(!form) return;
		form.reset();
		form.classList.remove('was-validated');
		document.getElementById('tipoCupon').dispatchEvent(new Event('change'));
		document.getElementById('tipoDescuentoCupon').dispatchEvent(new Event('change'));
		document.getElementById('btnGuardarCuponTexto').textContent = 'Agregar Cupón';
		document.getElementById('btnCancelarEdicionCupon').classList.add('d-none');
	}
	async function borrarCupon(id){
		if(!confirm('¿Desea eliminar este cupón?')) return;
		try {
			let resp = await axios.post(window.lugarApi + 'Cupones.php', { pedir: 'borrar', id: id });
			if(resp.data && resp.data.ok){
				listarCupones();
			} else {
				alert((resp.data && resp.data.error) || 'No se pudo eliminar el cupón');
			}
		} catch (error) {
			let msg = error && error.response && error.response.data && error.response.data.error;
			alert(msg || 'Error de conexión');
		}
	}
	async function cambiarActivoCupon(id, el){
		let activo = el.checked ? 1 : 0;
		try {
			let resp = await axios.post(window.lugarApi + 'Cupones.php', { pedir: 'cambiarActivo', id: id, activo: activo });
			if(resp.data && resp.data.ok){
				let c = cuponesData.find(x => Number(x.id) === Number(id));
				if(c) c.activo = activo;
				let label = el.parentElement.querySelector('.estado-visible');
				if(label) label.textContent = activo === 1 ? 'Sí' : 'No';
			} else {
				el.checked = !el.checked;
				alert('Hubo un error al actualizar el cupón');
			}
		} catch (error) {
			el.checked = !el.checked;
			alert('Error de conexión');
		}
	}
	async function cargarAsignadosCupon(cuponId){
		let cont = document.getElementById('asignadosListaCupon');
		if(!cont) return;
		cont.innerHTML = '<span class="text-muted">Cargando asignaciones...</span>';
		try {
			let resp = await axios.post(window.lugarApi + 'Cupones.php', { pedir: 'listarAsignados', cupon_id: cuponId });
			let arr = Array.isArray(resp.data) ? resp.data : [];
			if(arr.length === 0){
				cont.innerHTML = '<p class="text-muted mb-0">Sin clientes asignados.</p>';
				return;
			}
			cont.innerHTML = '<p class="fw-semibold mb-1">Clientes asignados:</p><ul class="list-unstyled mb-0">' + arr.map(a => `<li class="d-flex justify-content-between align-items-center gap-2 mb-1"><span>${escCupon(a.correo || '')}${a.dni ? ' / DNI ' + escCupon(a.dni) : ''}</span><button type="button" class="btn btn-sm btn-outline-danger" onclick="quitarAsignacionCupon(${Number(a.id)}, ${Number(cuponId)})"><i class="icofont-ui-delete"></i></button></li>`).join('') + '</ul>';
		} catch (error) {
			cont.innerHTML = '<span class="text-danger">No se pudieron cargar las asignaciones.</span>';
		}
	}
	function abrirAsignarCupon(id){
		let c = cuponesData.find(x => Number(x.id) === Number(id));
		if(!c) return;
		document.getElementById('cuponIdAsignar').value = id;
		document.getElementById('nombreCuponAsignar').value = c.nombre || '';
		document.getElementById('codigoCuponAsignar').value = c.codigo || '';
		document.getElementById('correoModalAsignar').value = '';
		document.getElementById('dniModalAsignar').value = '';
		cargarAsignadosCupon(id);
		let el = document.getElementById('modalAsignarCupon');
		if(!window.instanciaModalAsignarCupon) window.instanciaModalAsignarCupon = new bootstrap.Modal(el);
		window.instanciaModalAsignarCupon.show();
	}
	async function asignarCupon(e){
		e.preventDefault();
		let cuponId = parseInt(document.getElementById('cuponIdAsignar').value);
		let correo = document.getElementById('correoModalAsignar').value.trim();
		let dni = document.getElementById('dniModalAsignar').value.trim();
		if(!correo && !dni){
			alert('Ingresa el correo o DNI del cliente.');
			return false;
		}
		try {
			let resp = await axios.post(window.lugarApi + 'Cupones.php', {
				pedir: 'asignar', cupon_id: cuponId, correo: correo, dni: dni
			});
			if(resp.data && resp.data.ok){
				alert(resp.data.mensaje || 'Cupón asignado correctamente.');
				document.getElementById('correoModalAsignar').value = '';
				document.getElementById('dniModalAsignar').value = '';
				cargarAsignadosCupon(cuponId);
				listarCupones();
			} else {
				alert((resp.data && resp.data.error) || 'No se pudo asignar el cupón.');
			}
		} catch (error) {
			let msg = error && error.response && error.response.data && error.response.data.error;
			alert(msg || 'Error de conexión');
		}
		return false;
	}
	async function quitarAsignacionCupon(id, cuponId){
		if(!confirm('¿Quitar esta asignación de cupón?')) return;
		try {
			let resp = await axios.post(window.lugarApi + 'Cupones.php', { pedir: 'quitarAsignacion', id: id });
			if(resp.data && resp.data.ok){
				if(cuponId) cargarAsignadosCupon(cuponId);
				listarCupones();
			} else {
				alert((resp.data && resp.data.error) || 'No se pudo quitar la asignación.');
			}
		} catch (error) {
			let msg = error && error.response && error.response.data && error.response.data.error;
			alert(msg || 'Error de conexión');
		}
	}
	document.addEventListener('DOMContentLoaded', function(){
		let tipoSel = document.getElementById('tipoCupon');
		let tdSel = document.getElementById('tipoDescuentoCupon');
		if(tipoSel){
			tipoSel.addEventListener('change', actualizarCamposCupon);
			actualizarCamposCupon();
		}
		if(tdSel){
			tdSel.addEventListener('change', function(){
				document.getElementById('simboloCupon').textContent = this.value === 'porcentaje' ? '%' : 'S/';
			});
			tdSel.dispatchEvent(new Event('change'));
		}
		listarCupones();
	});
	async function actualizarComisiones(){
			console.log('camp')
			let datos = new FormData();
			datos.append('dolar', document.getElementById('txtDolar').value )
			datos.append('comision', document.getElementById('txtComision').value )
			let serv = await fetch('https://grupoeuroandino.com/app/api/actualizarComisiones.php',{
				method:'POST', body: datos
			})
			if( await serv.text() == 'ok'){
				alert('Guardado exitoso')
			}else{
				alert('Hubo un error')
			}
		}

		
	const { createApp } = Vue

	const app = createApp({
		data() {
			return {
				servidor: window.lugarApi, actividades:[], categorias:[],
				nTexto:'', hospedajes:[], idGeneral:-1
			}
		},
		mounted(){
			quill = new Quill('#editor', {
				modules: { 
					toolbar: {
						container : toolBarOptions,
						handlers:{
							image: imageHandler
						}
					}
				},
				theme: 'snow'
			});
			quillBajo = new Quill('#editorBajo', {
				modules: { 
					toolbar: {
						container : toolBarOptions,
						handlers:{
							image: imageHandler
						}
					}
				},
				theme: 'snow'
			});
			cargarPanel();
			this.pedirComplementos();
		},
		methods:{
			async pedirComplementos(){
				let respServ =await fetch(this.servidor +'pedirComplementos.php');
				let temporal = await respServ.json();
				this.actividades = temporal[0];
				this.categorias = temporal[1];
				axios.post(this.servidor + 'Alojamientos.php',{
					pedir: 'listar'
				})
				.then(serv=> this.hospedajes = serv.data )
			},
			async editarActividad(queId){
				if(this.nTexto = prompt('¿Cuál es el nuevo nombre?', this.actividades[queId].concepto )){
					let datos = new FormData();
					datos.append('id', this.actividades[queId].id)
					datos.append('nombre', this.nTexto)
					datos.append('comando', 'update')
					let respServ =await fetch(this.servidor +'editarActividad.php',{
						method:'POST', body: datos
					});
					if( await respServ.text() == 'ok'){
						this.actividades[queId].concepto = this.nTexto;
					}
				}
			},
			async eliminarActividad(queId){
				if(confirm('¿Desea borrar la actividad ' + this.actividades[queId].concepto +'?' )){
					let datos = new FormData();
					datos.append('id', this.actividades[queId].id)
					datos.append('comando', 'delete')
					let respServ =await fetch(this.servidor +'editarActividad.php',{
						method:'POST', body: datos
					});
					if( await respServ.text() == 'ok'){
						this.actividades.splice(queId, 1)
					}
				}
			},
			async eliminarHospedaje(queId){
				if(confirm('¿Desea borrar el hospedaje ' + this.hospedajes[queId].alojamiento +'?' )){
					axios.post(this.servidor +'Alojamientos.php', {
						pedir: 'borrar',
						id: this.hospedajes[queId].id
					})
					.then(respServ=>{
						if(respServ.data=='ok')
							this.hospedajes.splice(queId, 1)
					})
				}
			},
			async editarCategoria(queId){
				if(this.nTexto = prompt('¿Cuál es el nuevo nombre?', this.categorias[queId].concepto )){
					let datos = new FormData();
					datos.append('id', this.categorias[queId].id)
					datos.append('nombre', this.nTexto)
					datos.append('comando', 'update')
					let respServ =await fetch(this.servidor +'editarCategoria.php',{
						method:'POST', body: datos
					});
					if( await respServ.text() == 'ok'){
						this.categorias[queId].concepto = this.nTexto;
					}
				}
			},
			async eliminarCategoria(queId){
				if(confirm('¿Desea borrar la categoría ' + this.categorias[queId].concepto +'?' )){
					let datos = new FormData();
					datos.append('id', this.categorias[queId].id)
					datos.append('comando', 'delete')
					let respServ =await fetch(this.servidor +'editarCategoria.php',{
						method:'POST', body: datos
					});
					if( await respServ.text() == 'ok'){
						this.categorias.splice(queId, 1)
					}
				}
			},
			async crearActividad(){
				if(this.nTexto = prompt('Ingrese el nombre de la nueva actividad' )){
					if(this.nTexto!='' && this.nTexto!=null){
						let datos = new FormData();
						datos.append('nombre', this.nTexto)
						datos.append('comando', 'add')
						let respServ =await fetch(this.servidor +'editarActividad.php',{
							method:'POST', body: datos
						});
						//console.log(await respServ.text())
						let valorN = await respServ.text()
						if( parseInt(valorN) >0){
							this.actividades.push({id: valorN, concepto: this.nTexto, activo: 1});
						}
					}
				}
			},
			async crearCategoria(){
				if(this.nTexto = prompt('Ingrese el nombre de la nueva categoria' )){
					if(this.nTexto!='' && this.nTexto!=null){
						let datos = new FormData();
						datos.append('nombre', this.nTexto)
						datos.append('comando', 'add')
						let respServ =await fetch(this.servidor +'editarCategoria.php',{
							method:'POST', body: datos
						});
						//console.log(await respServ.text())
						let valorN = await respServ.text()
						if( parseInt(valorN) >0){
							this.categorias.push({id: valorN, concepto: this.nTexto, activo: 1});
						}
					}
				}
			},
			async enviarSitemap(){
				fetch(this.servidor+'enviarSitemap.php')
				.then(serv => serv.text())
				.then(resp => alert(resp) )
			},
			crearHospedaje(){
				if(alo=prompt('Ingrese un nombre para el nuevo alojamiento')){
					axios.post(this.servidor+'Alojamientos.php',{
						pedir: 'crear', alojamiento: alo
					}).then(resp=> this.pedirComplementos())
				}
			},
			
		}
	}).mount('#app')
	window.vueApp = app;
	
	
</script>
</body>
</html>