<?php

/**
 * dashboard.php  ->  Panel de usuario (por ahora solo bienvenida)
 */
require_once __DIR__ . '/php/conexion.php';
require_once __DIR__ . '/php/cifrado.php';

// Proteger: si no hay sesión, al login
if (empty($_SESSION['cuenta_id'])) {
	header('Location: login.php');
	exit;
}

// Si entró con Google y aún no completa sus datos, primero su perfil
if (!empty($_SESSION['perfil_incompleto'])) {
	header('Location: completar_perfil.php');
	exit;
}

$nombres   = $_SESSION['cuenta_nombres']   ?? '';
$apellidos = $_SESSION['cuenta_apellidos'] ?? '';
$correo    = $_SESSION['cuenta_correo']    ?? '';
$dni = '';
$fechaNacimiento = '';
$paisNacionalidad = '';
$proveedor = 'local';

try {
	$stmtCuenta = $db->prepare('SELECT nombres, apellidos, correo, dni, fecha_nacimiento, pais_nacionalidad, proveedor FROM cuentas WHERE id = :id LIMIT 1');
	$stmtCuenta->execute([':id' => (int) $_SESSION['cuenta_id']]);
	$cuentaActual = $stmtCuenta->fetch(PDO::FETCH_ASSOC);
	if ($cuentaActual) {
		$nombres          = $cuentaActual['nombres'] ?? '';
		$apellidos        = $cuentaActual['apellidos'] ?? '';
		$correo           = $cuentaActual['correo'] ?? $correo;
		$dni              = $cuentaActual['dni'] ?? '';
		$fechaNacimiento  = $cuentaActual['fecha_nacimiento'] ?? '';
		$paisNacionalidad = $cuentaActual['pais_nacionalidad'] ?? '';
		$proveedor        = $cuentaActual['proveedor'] ?? 'local';
	}
} catch (PDOException $e) {
	// Se mantienen los datos de la sesión
}

$primerNombre = preg_split('/\s+/u', trim($nombres))[0] ?? '';

$dniBloqueado = trim($dni) !== '' && mb_strlen(trim($dni)) > 8;

$datosOk          = $_SESSION['datos_personales_ok'] ?? null;
$datosError       = $_SESSION['datos_personales_error'] ?? null;
$datosOld         = $_SESSION['datos_personales_old'] ?? null;
$modoEdicionDatos = !empty($_SESSION['datos_personales_editar']) || $datosError !== null;
unset(
	$_SESSION['datos_personales_ok'],
	$_SESSION['datos_personales_error'],
	$_SESSION['datos_personales_old'],
	$_SESSION['datos_personales_editar']
);
$abrirDatos = $datosOk !== null || $modoEdicionDatos;

$formNombres          = $datosOld['nombres'] ?? $nombres;
$formApellidos        = $datosOld['apellidos'] ?? $apellidos;
$formDni              = $dniBloqueado ? $dni : ($datosOld['dni'] ?? $dni);
$formFechaNacimiento  = $datosOld['fecha_nacimiento'] ?? $fechaNacimiento;
$formPaisNacionalidad = $datosOld['pais_nacionalidad'] ?? $paisNacionalidad;

$dniMostrar      = trim($dni) !== '' ? $dni : '—';
$fechaNacMostrar = ($fechaNacimiento !== '' && strtotime($fechaNacimiento)) ? date('d/m/Y', strtotime($fechaNacimiento)) : '—';
$paisNacMostrar  = trim($paisNacionalidad) !== '' ? $paisNacionalidad : '—';

// Compras del usuario: el correo se cifra con salt y verPedidos.php lo
// descifra para buscar por el campo `correo`. Todo se resuelve en PHP,
// sin AJAX ni fetch.
$correoCifrado = cifrarCorreo($correo);
define('PANEL_INCLUYE_VERPEDIDOS', true);
require __DIR__ . '/php/verPedidos.php';

// Resumen de compras (para el contador bajo el título)
$totalPedidos = count($pedidos);
$pagadas      = 0;
foreach ($pedidos as $p) {
	if ((int) ($p['idEstado'] ?? 0) === 2) {
		$pagadas++;
	}
}
$sinPagar = $totalPedidos - $pagadas;

// Cupones disponibles para el cliente
$cuponesCliente = [];
$errorCupones = null;
$rutaFuncionesCupones = null;
foreach ([__DIR__ . '/../api/funcionesCupones.php', __DIR__ . '/api/funcionesCupones.php'] as $ruta) {
	if (is_file($ruta)) {
		$rutaFuncionesCupones = $ruta;
		break;
	}
}
if ($rutaFuncionesCupones !== null) {
	require_once $rutaFuncionesCupones;
	try {
		$cuponesCliente = cuponesParaDashboard($db, [
			'id' => (int) ($_SESSION['cuenta_id'] ?? 0),
			'correo' => $correo,
			'dni' => $dni,
			'fecha_nacimiento' => $fechaNacimiento,
			'nombres' => $nombres,
			'apellidos' => $apellidos,
		]);
	} catch (Throwable $e) {
		$errorCupones = 'No se pudieron cargar tus cupones.';
	}
} else {
	$errorCupones = 'No se encontró el módulo de cupones.';
}
$hayRequiereDatos = false;
foreach ($cuponesCliente as $cc) {
	if (($cc['estado'] ?? '') === 'requiere_datos') {
		$hayRequiereDatos = true;
		break;
	}
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Mi panel - Grupo Euro Andino</title>
	<link rel="icon" href="https://grupoeuroandino.com/wp-content/uploads/2023/07/cropped-Grupo-Euro-Andino-favicon-32x32.png" sizes="32x32" />
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="assets/css/estilos.css?v=7">
</head>

<body class="fondo-auth">
	<!-- Barra superior -->
	<nav class="navbar bg-white border-bottom">
		<div class="container">
			<span class="navbar-brand fw-bold mb-0 d-flex align-items-center gap-2 text-capitalize">
				<img src="https://grupoeuroandino.com/wp-content/uploads/2020/09/Grupo-Euro-Andino.png"
					alt="Grupo Euro Andino" class="logo-navbar">
				Hola, <?= htmlspecialchars($primerNombre) ?> <span class="mano-saludo" aria-hidden="true">👋</span>
			</span>
			<a href="php/cerrar_sesion.php" class="btn btn-primary btn-sm">
				<i class="bi bi-box-arrow-right me-1"></i> Cerrar sesión
			</a>
		</div>
	</nav>

	<div class="container py-5">
		<div class="card card-auth w-100 mx-auto">
			<div class="card-body p-4 p-md-5">
				<p class="text-muted mb-0 text-end">
					<i class="bi bi-person-circle me-1"></i>Has iniciado sesión con <strong><?= htmlspecialchars($correo) ?></strong>.
				</p>

				<div class="panel-acordeon" id="acordeonPanel">
					<!-- Mis Reservas -->
					<div class="card panel-card mb-3">
						<div class="card-header p-0 border-0">
							<button class="btn panel-toggle w-100 d-flex align-items-center justify-content-between p-3" type="button"
								data-bs-toggle="collapse" data-bs-target="#collapseReservas"
								aria-expanded="false" aria-controls="collapseReservas">
								<span class="d-flex align-items-center gap-3">
									<span class="icono-auth"><i class="bi bi-bag-check"></i></span>
									<span class="h5 fw-bold mb-0">Mis Reservas</span>
								</span>
								<i class="bi bi-chevron-down toggle-icon"></i>
							</button>
						</div>
						<div id="collapseReservas" class="collapse" data-bs-parent="#acordeonPanel">
							<div class="card-body pt-0">

				<?php if ($errorPedidos === null && !empty($pedidos)): ?>
					<div class="d-flex align-items-center justify-content-end gap-2 mb-3">
						<i class="bi bi-funnel text-primary" aria-hidden="true"></i>
						<div class="btn-group btn-group-sm" role="group" aria-label="Filtrar reservas por estado">
							<button type="button" class="btn btn-outline-primary filtro-reservas active" data-filtro="todas" aria-pressed="true">Todas</button>
							<button type="button" class="btn btn-outline-primary filtro-reservas" data-filtro="pagada" aria-pressed="false">Pagadas</button>
							<button type="button" class="btn btn-outline-primary filtro-reservas" data-filtro="sin_pagar" aria-pressed="false">Sin pagar</button>
						</div>
					</div>
				<?php endif; ?>

				<?php if ($errorPedidos === null && $totalPedidos > 0): ?>
					<p class="text-muted mb-3">
						Tienes <strong><?= $totalPedidos ?></strong> <?= $totalPedidos === 1 ? 'pedido' : 'pedidos' ?>.
						<strong><?= $pagadas ?></strong> <?= $pagadas === 1 ? 'pagada' : 'pagadas' ?>,
						<strong><?= $sinPagar ?></strong> sin pagar.
					</p>
				<?php endif; ?>

				<?php if ($errorPedidos !== null): ?>
					<div class="alert alert-danger d-flex align-items-center gap-2 py-2 mb-0" role="alert">
						<i class="bi bi-exclamation-triangle-fill"></i>
						<div><?= htmlspecialchars($errorPedidos) ?></div>
					</div>
				<?php elseif (empty($pedidos)): ?>
					<p class="text-muted mb-0">
						Todavía no tienes compras registradas con
						<strong><?= htmlspecialchars($correo) ?></strong>.
					</p>
				<?php else: ?>
					<div class="table-responsive">
						<table class="table table-hover align-middle tabla-compras mb-0" id="tablaReservas">
							<thead class="table-light">
								<tr>
									<th>N°</th>
									<th>Tour / Paquete</th>
									<th>Fecha</th>
									<th class="text-center">Adultos</th>
									<th class="text-center">Niños</th>
									<th class="text-end">Total</th>
									<th>Estado</th>
									<th class="text-center">Detalles</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($pedidos as $i => $pedido): ?>
									<?php
									$fecha     = $pedido['fecha'] ?? '';
									$fechaTxt  = $fecha ? date('d/m/Y', strtotime($fecha)) : '—';
									$titulo    = $pedido['titulo'] ?? '—';
									$url       = $pedido['url'] ?? '';
									$estaPagada = (int) ($pedido['idEstado'] ?? 0) === 2;

									// Datos que se muestran en el modal de detalle
									// Comprobante: 1 = Factura, 3 = Boleta, otro = Ticket
									$tipoComp  = (int) ($pedido['tipoComprobante'] ?? 0);
									$compTexto = $tipoComp === 1 ? 'Factura' : ($tipoComp === 3 ? 'Boleta' : 'Ticket');

									// Documento: 1 = DNI, 2 = Pasaporte, 3 = Carnet de extranjería
									$tipoDoc   = (int) ($pedido['tipoDocumento'] ?? 0);
									$docTexto  = $tipoDoc === 1 ? 'DNI' : ($tipoDoc === 2 ? 'Pasaporte' : ($tipoDoc === 3 ? 'Carnet de extranjería' : ''));

									// Nacionalidad: 140 = Peruano, otro = Extranjero
									$nacionalidadTexto = (int) ($pedido['nacionalidad'] ?? 0) === 140 ? 'Peruano' : 'Extranjero';
									$detalle = [
										'titulo'           => $titulo,
										'estado'           => $estaPagada ? 'Pagada' : 'Sin pagar',
										'fecha'            => $fecha !== '' ? $fechaTxt : '',
										'inicio'           => !empty($pedido['separado']) ? date('d/m/Y', strtotime($pedido['separado'])) : '',
										'nacionalidad'     => $nacionalidadTexto,
										'documento'        => trim($docTexto . ' ' . ($pedido['dni'] ?? '')),
										'nombre'           => trim(($pedido['nombre'] ?? '') . ' ' . ($pedido['apellido'] ?? '')),
										'correo'           => $pedido['correo'] ?? '',
										'celular'          => $pedido['celular'] ?? '',
										'ciudad'           => $pedido['ciudad'] ?? '',
										'direccion'        => $pedido['direccion'] ?? '',
										'adultos'          => (int) ($pedido['adultos'] ?? 0),
										'menores'          => (int) ($pedido['menores'] ?? 0),
										'precAdulto'       => number_format((float) ($pedido['precAdulto'] ?? 0), 2),
										'precMenor'        => number_format((float) ($pedido['precMenor'] ?? 0), 2),
										'total'            => number_format((float) ($pedido['total'] ?? 0), 2),
										'moneda'           => $pedido['moneda'] ?? 'PEN',
										'descuento'        => (float) ($pedido['descuento'] ?? 0),
										'tipoDescuento'    => $pedido['tipo_descuento'] ?? '',
										'comprobante'      => $compTexto,
										'ruc'              => $pedido['nRuc'] ?? '',
										'razon'            => $pedido['nRazon'] ?? '',
										'direccionFiscal'  => $pedido['nDireccion'] ?? '',
									];
									?>
									<tr data-estado="<?= $estaPagada ? 'pagada' : 'sin_pagar' ?>">
										<td><?= $i + 1 ?></td>
										<td class="text-capitalize">
											<?php if ($url !== ''): ?>
												<a class="text-decoration-none"
													href="https://grupoeuroandino.com/tours/<?= htmlspecialchars($url) ?>"
													target="_blank" rel="noopener">
													<?= htmlspecialchars(mb_strtolower($titulo)) ?>
													<i class="bi bi-box-arrow-up-right ms-1"></i>
												</a>
											<?php else: ?>
												<?= htmlspecialchars($titulo) ?>
											<?php endif; ?>
										</td>
										<td><?= htmlspecialchars($fechaTxt) ?></td>
										<td class="text-center"><?= (int) ($pedido['adultos'] ?? 0) ?></td>
										<td class="text-center"><?= (int) ($pedido['menores'] ?? 0) ?></td>
										<td class="text-end">S/ <?= number_format((float) ($pedido['total'] ?? 0), 2) ?></td>
										<td>
											<?php if ($estaPagada): ?>
												<span class="badge bg-success">Pagada</span>
											<?php else: ?>
												<span class="badge bg-warning text-dark">Sin pagar</span>
											<?php endif; ?>
										</td>
										<td class="text-center">
											<button type="button"
												class="btn btn-sm btn-outline-primary btn-detalle"
												data-pedido='<?= htmlspecialchars(json_encode($detalle, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>'>
												<i class="bi bi-eye me-1"></i> Ver
											</button>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
							</div>
						</div>
					</div>

					<!-- Mis cupones -->
					<div class="card panel-card mb-3">
						<div class="card-header p-0 border-0">
							<button class="btn panel-toggle w-100 d-flex align-items-center justify-content-between p-3" type="button"
								data-bs-toggle="collapse" data-bs-target="#collapseCupones"
								aria-expanded="false" aria-controls="collapseCupones">
								<span class="d-flex align-items-center gap-3">
									<span class="icono-auth"><i class="bi bi-ticket-perforated"></i></span>
									<span class="h5 fw-bold mb-0">Mis cupones</span>
								</span>
								<i class="bi bi-chevron-down toggle-icon"></i>
							</button>
						</div>
						<div id="collapseCupones" class="collapse" data-bs-parent="#acordeonPanel">
							<div class="card-body pt-0">
								<?php if ($errorCupones !== null): ?>
									<div class="alert alert-danger d-flex align-items-center gap-2 py-2 mb-0" role="alert">
										<i class="bi bi-exclamation-triangle-fill"></i>
										<div><?= htmlspecialchars($errorCupones) ?></div>
									</div>
								<?php elseif (empty($cuponesCliente)): ?>
									<p class="text-muted mb-0">No tienes cupones disponibles por el momento.</p>
								<?php else: ?>
									<div class="row g-3">
										<?php foreach ($cuponesCliente as $cupon): ?>
											<?php
											$estadoCupon = $cupon['estado'] ?? '';
											$estados = [
												'disponible' => ['Disponible', 'bg-success'],
												'usado' => ['Usado', 'bg-secondary'],
												'proximamente' => ['Próximamente', 'bg-warning text-dark'],
												'requiere_datos' => ['Requiere datos', 'bg-info text-dark'],
											];
											$estadoInfo = $estados[$estadoCupon] ?? ['—', 'bg-light text-dark'];
											$tiposCupon = [
												'bienvenida' => 'Bienvenido',
												'cumpleanos' => 'Cumpleaños',
												'evento' => 'Evento',
												'asignado' => 'Cliente específico',
												'fidelidad' => 'Fidelidad',
											];
											$tipoCuponTexto = $tiposCupon[$cupon['tipo'] ?? ''] ?? 'Cupón';
											$valorDescuento = (float) ($cupon['valor_descuento'] ?? 0);
											$descuentoCuponTexto = (($cupon['tipo_descuento'] ?? '') === 'porcentaje')
												? rtrim(rtrim(number_format($valorDescuento, 2, '.', ''), '0'), '.') . '%'
												: 'S/ ' . number_format($valorDescuento, 2);
											?>
											<div class="col-12 col-md-6">
												<div class="border rounded-3 p-3 h-100 bg-light">
													<div class="d-flex justify-content-between align-items-start gap-2">
														<div>
															<span class="badge bg-secondary-subtle text-secondary-emphasis"><?= htmlspecialchars($tipoCuponTexto) ?></span>
															<h6 class="fw-bold mt-2 mb-1 text-capitalize"><?= htmlspecialchars($cupon['nombre']) ?></h6>
															<span class="badge bg-success-subtle text-success-emphasis"><?= htmlspecialchars($descuentoCuponTexto) ?></span>
														</div>
														<span class="badge <?= $estadoInfo[1] ?>"><?= htmlspecialchars($estadoInfo[0]) ?></span>
													</div>
													<div class="mt-2 d-flex align-items-center gap-2 flex-wrap">
														<code class="px-2 py-1 rounded bg-white border text-uppercase"><?= htmlspecialchars($cupon['codigo']) ?></code>
														<?php if ($estadoCupon !== 'requiere_datos'): ?>
															<button type="button" class="btn btn-sm btn-outline-secondary btn-copiar-cupon" data-codigo="<?= htmlspecialchars($cupon['codigo'], ENT_QUOTES, 'UTF-8') ?>">
																<i class="bi bi-clipboard me-1"></i><span class="texto-copiar">Copiar código</span>
															</button>
														<?php endif; ?>
														<?php if ($estadoCupon === 'requiere_datos'): ?>
															<button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="collapse" data-bs-target="#collapseDatos">
																<i class="bi bi-pencil-square me-1"></i>Actualizar mis datos
															</button>
														<?php endif; ?>
													</div>
													<p class="small text-muted mt-2 mb-1"><?= htmlspecialchars($cupon['mensaje'] ?? '') ?></p>
												</div>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<!-- Datos personales -->
					<div class="card panel-card mb-3">
						<div class="card-header p-0 border-0">
							<button class="btn panel-toggle w-100 d-flex align-items-center justify-content-between p-3" type="button"
								data-bs-toggle="collapse" data-bs-target="#collapseDatos"
								aria-expanded="<?= $abrirDatos ? 'true' : 'false' ?>" aria-controls="collapseDatos">
								<span class="d-flex align-items-center gap-3">
									<span class="icono-auth"><i class="bi bi-person-vcard"></i></span>
									<span class="h5 fw-bold mb-0">Datos personales</span>
								</span>
								<i class="bi bi-chevron-down toggle-icon"></i>
							</button>
						</div>
						<div id="collapseDatos" class="collapse <?= $abrirDatos ? 'show' : '' ?>" data-bs-parent="#acordeonPanel">
							<div class="card-body pt-0">
								<?php if ($datosOk !== null): ?>
									<div class="alert alert-success d-flex align-items-center gap-2 py-2" role="alert">
										<i class="bi bi-check-circle-fill"></i>
										<div><?= htmlspecialchars($datosOk) ?></div>
									</div>
								<?php endif; ?>
								<?php if ($datosError !== null): ?>
									<div class="alert alert-danger d-flex align-items-center gap-2 py-2" role="alert">
										<i class="bi bi-exclamation-triangle-fill"></i>
										<div><?= htmlspecialchars($datosError) ?></div>
									</div>
								<?php endif; ?>

								<?php if ($proveedor === 'google'): ?>
									<div class="alert alert-light border d-flex align-items-center gap-2 py-2 mb-3" role="note">
										<i class="bi bi-google text-primary"></i>
										<div>Tus datos provienen de tu cuenta de Google. Para modificarlos, actualízalos directamente en tu cuenta de Google.</div>
									</div>
								<?php endif; ?>

								<div id="datosLectura" class="<?= $modoEdicionDatos ? 'd-none' : '' ?>">
									<div class="row g-3">
										<div class="col-sm-6">
											<span class="text-muted small d-block">Nombres</span>
											<span class="fw-semibold text-capitalize"><?= htmlspecialchars(trim($nombres) !== '' ? $nombres : '—') ?></span>
										</div>
										<div class="col-sm-6">
											<span class="text-muted small d-block">Apellidos</span>
											<span class="fw-semibold text-capitalize"><?= htmlspecialchars(trim($apellidos) !== '' ? $apellidos : '—') ?></span>
										</div>
										<div class="col-sm-6">
											<span class="text-muted small d-block">Correo</span>
											<span class="fw-semibold"><?= htmlspecialchars($correo) ?></span>
										</div>
										<div class="col-sm-6">
											<span class="text-muted small d-block">DNI</span>
											<span class="fw-semibold text-capitalize"><?= htmlspecialchars($dniMostrar) ?></span>
										</div>
										<div class="col-sm-6">
											<span class="text-muted small d-block">Fecha de nacimiento</span>
											<span class="fw-semibold text-capitalize"><?= htmlspecialchars($fechaNacMostrar) ?></span>
										</div>
										<div class="col-sm-6">
											<span class="text-muted small d-block">País / Nacionalidad</span>
											<span class="fw-semibold text-capitalize"><?= htmlspecialchars($paisNacMostrar) ?></span>
										</div>
									</div>
									<?php if ($proveedor === 'local'): ?>
										<div class="mt-3">
											<button type="button" class="btn btn-outline-primary btn-sm" id="btnEditarDatos">
												<i class="bi bi-pencil-square me-1"></i>Actualizar datos
											</button>
										</div>
									<?php endif; ?>
								</div>

								<?php if ($proveedor === 'local'): ?>
									<form action="php/actualizar_datos.php" method="post" id="formDatosPersonales" class="mt-1 <?= $modoEdicionDatos ? '' : 'd-none' ?>">
										<div class="row g-3">
											<div class="col-sm-6">
												<label for="datosNombres" class="form-label">Nombres</label>
												<input type="text" class="form-control text-capitalize" id="datosNombres" name="nombres" maxlength="100" required value="<?= htmlspecialchars($formNombres) ?>">
											</div>
											<div class="col-sm-6">
												<label for="datosApellidos" class="form-label">Apellidos</label>
												<input type="text" class="form-control text-capitalize" id="datosApellidos" name="apellidos" maxlength="100" required value="<?= htmlspecialchars($formApellidos) ?>">
											</div>
											<div class="col-sm-6">
												<label for="datosDni" class="form-label">DNI</label>
												<?php if ($dniBloqueado): ?>
													<input type="text" class="form-control" id="datosDni" value="<?= htmlspecialchars($dni) ?>" disabled>
													<div class="form-text">El DNI ya está registrado y no se puede modificar.</div>
												<?php else: ?>
													<input type="text" class="form-control" id="datosDni" name="dni" maxlength="20" value="<?= htmlspecialchars($formDni) ?>" placeholder="Ingresa tu DNI">
													<div class="form-text"><?= trim($dni) === '' ? 'Puedes asignar tu DNI.' : 'Puedes actualizar tu DNI.' ?></div>
												<?php endif; ?>
											</div>
											<div class="col-sm-6">
												<label for="datosFechaNacimiento" class="form-label">Fecha de nacimiento</label>
												<input type="date" class="form-control" id="datosFechaNacimiento" name="fecha_nacimiento" value="<?= htmlspecialchars($formFechaNacimiento) ?>">
											</div>
											<div class="col-sm-6">
												<label for="datosPaisNacionalidad" class="form-label">País / Nacionalidad</label>
												<input type="text" class="form-control text-capitalize" id="datosPaisNacionalidad" name="pais_nacionalidad" maxlength="100" value="<?= htmlspecialchars($formPaisNacionalidad) ?>" placeholder="Ej. Perú / Peruana">
											</div>
										</div>
										<div class="d-flex gap-2 mt-3">
											<button type="submit" class="btn btn-primary btn-sm">
												<i class="bi bi-save me-1"></i>Guardar cambios
											</button>
											<button type="button" class="btn btn-outline-secondary btn-sm" id="btnCancelarEdicionDatos">Cancelar</button>
										</div>
									</form>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<?php if ($hayRequiereDatos): ?>
					<div class="alert alert-info d-flex align-items-center gap-2 py-2 mb-0" role="alert">
						<i class="bi bi-info-circle-fill"></i>
						<div>Actualiza tus datos para acceder a cupones con descuentos.</div>
					</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>

	<!-- Modal: detalle de la compra (estilo ticket) -->
	<div class="modal fade" id="modalDetalle" tabindex="-1" aria-labelledby="modalDetalleTitulo" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="modalDetalleTitulo">Detalle de la compra</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
				</div>
				<div class="modal-body" id="modalDetalleBody"></div>
			</div>
		</div>
	</div>

	<script>
		(function() {
			localStorage.setItem('user_correo', <?= json_encode((string) ($_SESSION['cuenta_correo'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>);
			localStorage.setItem('user_id', <?= json_encode((int) ($_SESSION['cuenta_id'] ?? 0)) ?>);
		})();
	</script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
	<script>
		(function() {
			function esc(v) {
				return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function(c) {
					return {
						'&': '&amp;',
						'<': '&lt;',
						'>': '&gt;',
						'"': '&quot;',
						"'": '&#39;'
					} [c];
				});
			}

			function fila(lbl, val) {
				if (val === null || val === undefined || String(val).trim() === '') return '';
				return '<div class="ticket-fila">' +
					'<span class="lbl">' + esc(lbl) + '</span>' +
					'<span class="val">' + esc(val) + '</span>' +
					'</div>';
			}

			var modalEl = document.getElementById('modalDetalle');
			if (!modalEl) return;
			var modal = new bootstrap.Modal(modalEl);

			document.querySelectorAll('.btn-detalle').forEach(function(boton) {
				boton.addEventListener('click', function() {
					var d;
					try {
						d = JSON.parse(boton.getAttribute('data-pedido'));
					} catch (e) {
						return;
					}

					document.getElementById('modalDetalleTitulo').textContent = d.titulo || 'Detalle de la compra';

					var esPagada = d.estado === 'Pagada';
					var html = '<div class="ticket">';

					// Cabecera del ticket
					html += '<div class="ticket-top">';
					html += '<img src="https://grupoeuroandino.com/wp-content/uploads/2020/09/Grupo-Euro-Andino.png" class="ticket-logo" alt="Grupo Euro Andino">';
					html += '<div class="ticket-empresa">Grupo Euro Andino S.A.C.</div>';
					html += '<div class="ticket-titulo">' + esc(d.titulo) + '</div>';
					html += '<span class="badge ' + (esPagada ? 'bg-success' : 'bg-warning text-dark') + '">' + esc(d.estado) + '</span>';
					html += '</div>';

					// Datos del viajero
					html += '<div class="ticket-seccion">';
					html += fila('Documento', d.documento);
					html += fila('Viajero', d.nombre);
					html += fila('Correo', d.correo);
					html += fila('Celular', d.celular);
					html += fila('Nacionalidad', d.nacionalidad);
					html += fila('Ciudad', d.ciudad);
					html += fila('Dirección', d.direccion);
					html += fila('Fecha de compra', d.fecha);
					html += fila('Fecha de inicio', d.inicio);
					html += '</div>';

					html += '<div class="ticket-corte"></div>';

					// Detalle del pago
					html += '<div class="ticket-seccion">';
					html += '<h6>Detalle del pago</h6>';
					html += fila('Adultos', d.adultos);
					html += fila('Precio por adulto', 'S/ ' + d.precAdulto);

					// Solo se muestran los niños si hay al menos uno
					if (parseInt(d.menores, 10) > 0) {
						html += fila('Niños', d.menores);
						html += fila('Precio por niño', 'S/ ' + d.precMenor);
					}

					if (parseFloat(d.descuento) > 0) {
						var desc = d.tipoDescuento === 'porcentaje' ? d.descuento + '%' : 'S/ ' + d.descuento;
						html += fila('Descuento', desc);
					}
					html += '</div>';

					html += '<div class="ticket-corte"></div>';

					// Total
					html += '<div class="ticket-total">' +
						'<span class="lbl">Total</span>' +
						'<span class="val">S/ ' + esc(d.total) + '</span>' +
						'</div>';

					// Comprobante
					var comprobante = fila('Tipo', d.comprobante) +
						fila('RUC', d.ruc) +
						fila('Razón social', d.razon) +
						fila('Dirección fiscal', d.direccionFiscal);
					if (comprobante !== '') {
						html += '<div class="ticket-seccion mt-2"><h6>Comprobante</h6>' + comprobante + '</div>';
					}

					html += '<div class="ticket-pie">¡Gracias por tu compra!</div>';
					html += '</div>';

					document.getElementById('modalDetalleBody').innerHTML = html;
					modal.show();
				});
			});
		})();
	</script>
	<script>
		(function() {
			var botones = document.querySelectorAll('.filtro-reservas');
			var tabla = document.getElementById('tablaReservas');
			if (!botones.length || !tabla) return;
			var filas = Array.prototype.slice.call(tabla.querySelectorAll('tbody tr'));
			botones.forEach(function(boton) {
				boton.addEventListener('click', function() {
					var filtro = boton.getAttribute('data-filtro');
					botones.forEach(function(b) {
						var activo = b === boton;
						b.classList.toggle('active', activo);
						b.setAttribute('aria-pressed', activo ? 'true' : 'false');
					});
					filas.forEach(function(fila) {
						var estado = fila.getAttribute('data-estado');
						fila.style.display = (filtro === 'todas' || estado === filtro) ? '' : 'none';
					});
				});
			});
		})();
	</script>
	<script>
		(function() {
			var btnEditar = document.getElementById('btnEditarDatos');
			var btnCancelar = document.getElementById('btnCancelarEdicionDatos');
			var form = document.getElementById('formDatosPersonales');
			var lectura = document.getElementById('datosLectura');
			if (!form || !lectura) return;
			if (btnEditar) {
				btnEditar.addEventListener('click', function() {
					lectura.classList.add('d-none');
					form.classList.remove('d-none');
				});
			}
			if (btnCancelar) {
				btnCancelar.addEventListener('click', function() {
					form.reset();
					form.classList.add('d-none');
					lectura.classList.remove('d-none');
				});
			}
		})();
	</script>
	<script>
		(function() {
			function copiarTexto(texto) {
				if (navigator.clipboard && navigator.clipboard.writeText) {
					return navigator.clipboard.writeText(texto);
				}
				return new Promise(function(resolve, reject) {
					try {
						var ta = document.createElement('textarea');
						ta.value = texto;
						ta.style.position = 'fixed';
						ta.style.opacity = '0';
						document.body.appendChild(ta);
						ta.focus();
						ta.select();
						document.execCommand('copy');
						document.body.removeChild(ta);
						resolve();
					} catch (e) {
						reject(e);
					}
				});
			}
			document.querySelectorAll('.btn-copiar-cupon').forEach(function(btn) {
				btn.addEventListener('click', function() {
					var codigo = btn.getAttribute('data-codigo') || '';
					var span = btn.querySelector('.texto-copiar');
					copiarTexto(codigo).then(function() {
						if (span) {
							span.textContent = '¡Copiado!';
							setTimeout(function() { span.textContent = 'Copiar código'; }, 1600);
						}
						btn.classList.add('btn-success');
						btn.classList.remove('btn-outline-secondary');
						setTimeout(function() {
							btn.classList.remove('btn-success');
							btn.classList.add('btn-outline-secondary');
						}, 1600);
					}).catch(function() {
						alert('No se pudo copiar el código.');
					});
				});
			});
		})();
	</script>
</body>

</html>