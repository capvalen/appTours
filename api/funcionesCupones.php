<?php
/* Lógica centralizada de cupones.
   Todas las API y el panel de usuario deben usar estas funciones. */

require_once __DIR__ . '/funcionesDescuento.php';

function normalizarCodigoCupon($codigo){
	$codigo = trim((string)$codigo);
	return function_exists('mb_strtoupper') ? mb_strtoupper($codigo, 'UTF-8') : strtoupper($codigo);
}

function fechaLatamCupon($fecha){
	if (empty($fecha)) return '';
	$f = date_create($fecha);
	return $f ? $f->format('d/m/Y') : '';
}

/* Devuelve la respuesta del carrito como array invertido -> JSON -> base64. */
function respuestaCuponSegura(array $payload){
	$invertido = array_reverse($payload, true);
	$json = json_encode($invertido, JSON_UNESCAPED_UNICODE);
	return base64_encode($json === false ? '{}' : $json);
}

function buscarCuponPorCodigo($db, $codigo){
	$codigo = normalizarCodigoCupon($codigo);
	if ($codigo === '') return null;
	$stmt = $db->prepare("SELECT * FROM `cupones` WHERE `codigo` = ? LIMIT 1");
	$stmt->execute([$codigo]);
	$cupon = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$cupon || (int)$cupon['activo'] !== 1) return null;
	return $cupon;
}

function cuponPorId($db, $id){
	$stmt = $db->prepare("SELECT * FROM `cupones` WHERE `id` = ? LIMIT 1");
	$stmt->execute([(int)$id]);
	return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

/* Resuelve la cuenta y las posibles identidades del cliente para cruzar
   cupones asignados y usos: cuenta_id, correos y DNIs candidatos. */
function resolverIdentidadCupon($db, $userId = 0, $correo = '', $dni = '', $cuenta = null){
	$correoInput = strtolower(trim((string)$correo));
	$dniInput = trim((string)$dni);
	$cuentaRow = null;

	if (is_array($cuenta)) {
		if (!empty($cuenta['id'])) {
			$stmt = $db->prepare("SELECT id, correo, dni, fecha_nacimiento, nombres, apellidos FROM `cuentas` WHERE `id` = ? LIMIT 1");
			$stmt->execute([(int)$cuenta['id']]);
			$cuentaRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: $cuenta;
		} elseif (!empty($cuenta['correo']) || !empty($cuenta['dni'])) {
			$correoC = strtolower(trim((string)($cuenta['correo'] ?? '')));
			$dniC = trim((string)($cuenta['dni'] ?? ''));
			if ($correoC !== '') {
				$stmt = $db->prepare("SELECT id, correo, dni, fecha_nacimiento, nombres, apellidos FROM `cuentas` WHERE LOWER(correo) = ? LIMIT 1");
				$stmt->execute([$correoC]);
				$cuentaRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
			}
			if (!$cuentaRow && $dniC !== '') {
				$stmt = $db->prepare("SELECT id, correo, dni, fecha_nacimiento, nombres, apellidos FROM `cuentas` WHERE dni = ? LIMIT 1");
				$stmt->execute([$dniC]);
				$cuentaRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
			}
		}
	}

	if (!$cuentaRow && (int)$userId > 0) {
		$stmt = $db->prepare("SELECT id, correo, dni, fecha_nacimiento, nombres, apellidos FROM `cuentas` WHERE `id` = ? LIMIT 1");
		$stmt->execute([(int)$userId]);
		$cuentaRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
	}

	if (!$cuentaRow && ($correoInput !== '' || $dniInput !== '')) {
		if ($correoInput !== '') {
			$stmt = $db->prepare("SELECT id, correo, dni, fecha_nacimiento, nombres, apellidos FROM `cuentas` WHERE LOWER(correo) = ? LIMIT 1");
			$stmt->execute([$correoInput]);
			$cuentaRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
		}
		if (!$cuentaRow && $dniInput !== '') {
			$stmt = $db->prepare("SELECT id, correo, dni, fecha_nacimiento, nombres, apellidos FROM `cuentas` WHERE dni = ? LIMIT 1");
			$stmt->execute([$dniInput]);
			$cuentaRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
		}
	}

	$cuentaId = ($cuentaRow && !empty($cuentaRow['id'])) ? (int)$cuentaRow['id'] : null;
	$correoCuenta = $cuentaRow ? strtolower(trim((string)($cuentaRow['correo'] ?? ''))) : '';
	$dniCuenta = $cuentaRow ? trim((string)($cuentaRow['dni'] ?? '')) : '';
	$fechaNacimiento = $cuentaRow['fecha_nacimiento'] ?? '';
	$correoFinal = $correoInput !== '' ? $correoInput : $correoCuenta;
	$dniFinal = $dniInput !== '' ? $dniInput : $dniCuenta;

	$identidad = '';
	if ($cuentaId) $identidad = 'cuenta:' . $cuentaId;
	elseif ($correoFinal !== '') $identidad = 'correo:' . $correoFinal;
	elseif ($dniFinal !== '') $identidad = 'dni:' . $dniFinal;

	$correos = [];
	foreach ([$correoInput, $correoCuenta] as $c) {
		if ($c !== '' && !in_array($c, $correos, true)) $correos[] = $c;
	}
	$dnis = [];
	foreach ([$dniInput, $dniCuenta] as $d) {
		if ($d !== '' && !in_array($d, $dnis, true)) $dnis[] = $d;
	}

	return [
		'cuenta_id' => $cuentaId,
		'correo' => $correoFinal,
		'dni' => $dniFinal,
		'fecha_nacimiento' => $fechaNacimiento,
		'nombres' => $cuentaRow['nombres'] ?? '',
		'apellidos' => $cuentaRow['apellidos'] ?? '',
		'identidad' => $identidad,
		'correos' => $correos,
		'dnis' => $dnis,
	];
}

function cuponMatchCandidatos($ident){
	$conds = [];
	$params = [];
	if (!empty($ident['cuenta_id'])) {
		$conds[] = 'cuenta_id = ?';
		$params[] = (int)$ident['cuenta_id'];
	}
	foreach (($ident['correos'] ?? []) as $c) {
		$conds[] = 'LOWER(correo) = ?';
		$params[] = strtolower($c);
	}
	foreach (($ident['dnis'] ?? []) as $d) {
		$conds[] = 'dni = ?';
		$params[] = $d;
	}
	return [$conds, $params];
}

function usoExisteCupon($db, $cuponId, $anio, $ident){
	list($conds, $matchParams) = cuponMatchCandidatos($ident);
	if (empty($conds)) return false;
	$sql = "SELECT `id` FROM `cupones_usos` WHERE `cupon_id` = ? AND `anio` = ? AND (" . implode(' OR ', $conds) . ") LIMIT 1";
	$stmt = $db->prepare($sql);
	$stmt->execute(array_merge([(int)$cuponId, (int)$anio], $matchParams));
	return (bool)$stmt->fetchColumn();
}

function cuponAsignadoCliente($db, $cuponId, $ident){
	list($conds, $matchParams) = cuponMatchCandidatos($ident);
	if (empty($conds)) return false;
	$sql = "SELECT `id` FROM `cupones_asignados` WHERE `cupon_id` = ? AND `activo` = 1 AND (" . implode(' OR ', $conds) . ") LIMIT 1";
	$stmt = $db->prepare($sql);
	$stmt->execute(array_merge([(int)$cuponId], $matchParams));
	return (bool)$stmt->fetchColumn();
}

function clienteComprasConfirmadas($db, $ident){
	$conds = [];
	$params = [];
	foreach (($ident['correos'] ?? []) as $c) {
		$conds[] = 'LOWER(correo) = ?';
		$params[] = strtolower($c);
	}
	foreach (($ident['dnis'] ?? []) as $d) {
		$conds[] = 'dni = ?';
		$params[] = $d;
	}
	if (empty($conds)) return 0;
	$sql = "SELECT COUNT(*) FROM `pedidos` WHERE `activo` = 1 AND `idEstado` = 2 AND (" . implode(' OR ', $conds) . ")";
	$stmt = $db->prepare($sql);
	$stmt->execute($params);
	return (int)$stmt->fetchColumn();
}

function clienteTieneCompraPagada($db, $ident){
	return clienteComprasConfirmadas($db, $ident) > 0;
}

/* Evalúa la ventana de cumpleaños: días antes/después alrededor de la fecha. */
function evaluarCumpleanosCupon($cupon, $fechaNacimiento, $hoy = null){
	$res = [
		'requiere_datos' => false,
		'vigente' => false,
		'anio' => null,
		'desde' => null,
		'hasta' => null,
		'proxima_desde' => null,
		'proxima_hasta' => null,
		'mensaje' => '',
	];

	$fechaNacimiento = trim((string)$fechaNacimiento);
	if ($fechaNacimiento === '') {
		$res['requiere_datos'] = true;
		$res['mensaje'] = 'Actualiza tus datos para acceder a este cupón.';
		return $res;
	}
	$fn = DateTimeImmutable::createFromFormat('Y-m-d', $fechaNacimiento);
	if (!$fn || $fn->format('Y-m-d') !== $fechaNacimiento) {
		$res['requiere_datos'] = true;
		$res['mensaje'] = 'Actualiza tus datos para acceder a este cupón.';
		return $res;
	}

	$mes = (int)$fn->format('n');
	$dia = (int)$fn->format('j');
	$hoyStr = $hoy ?: date('Y-m-d');
	$hoyDt = new DateTimeImmutable($hoyStr);
	$anioActual = (int)$hoyDt->format('Y');

	$diasAntes = isset($cupon['dias_antes']) && $cupon['dias_antes'] !== null ? (int)$cupon['dias_antes'] : 15;
	$diasDespues = isset($cupon['dias_despues']) && $cupon['dias_despues'] !== null ? (int)$cupon['dias_despues'] : 15;

	$proximas = [];
	for ($anio = $anioActual - 1; $anio <= $anioActual + 1; $anio++) {
		if ($mes === 2 && $dia === 29 && !checkdate(2, 29, $anio)) {
			$fechaCumple = new DateTimeImmutable(sprintf('%04d-03-01', $anio));
		} else {
			$fechaCumple = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $anio, $mes, $dia));
		}
		$desde = $fechaCumple->modify('-' . $diasAntes . ' days')->format('Y-m-d');
		$hasta = $fechaCumple->modify('+' . $diasDespues . ' days')->format('Y-m-d');

		if ($hoyStr >= $desde && $hoyStr <= $hasta) {
			$res['vigente'] = true;
			$res['anio'] = $anio;
			$res['desde'] = $desde;
			$res['hasta'] = $hasta;
			$res['proxima_desde'] = $desde;
			$res['proxima_hasta'] = $hasta;
			$res['mensaje'] = 'Disponible del ' . fechaLatamCupon($desde) . ' al ' . fechaLatamCupon($hasta) . '.';
			return $res;
		}
		if ($desde > $hoyStr) {
			$proximas[] = ['desde' => $desde, 'hasta' => $hasta, 'anio' => $anio];
		}
	}

	if (!empty($proximas)) {
		usort($proximas, function($a, $b){
			return strcmp($a['desde'], $b['desde']);
		});
		$prox = $proximas[0];
		$res['anio'] = $prox['anio'];
		$res['proxima_desde'] = $prox['desde'];
		$res['proxima_hasta'] = $prox['hasta'];
		$res['desde'] = $prox['desde'];
		$res['hasta'] = $prox['hasta'];
		$res['mensaje'] = 'Tu cupón de cumpleaños estará disponible del ' . fechaLatamCupon($prox['desde']) . ' al ' . fechaLatamCupon($prox['hasta']) . '.';
	} else {
		$res['mensaje'] = 'Tu cupón de cumpleaños no está disponible en este momento.';
	}

	return $res;
}

function cuponPayloadCliente($cupon, $anio = null){
	return [
		'id' => (int)$cupon['id'],
		'codigo' => $cupon['codigo'],
		'nombre' => $cupon['nombre'],
		'tipo' => $cupon['tipo'],
		'tipo_descuento' => $cupon['tipo_descuento'],
		'valor_descuento' => $cupon['valor_descuento'],
		'anio' => $anio,
		'min_compras' => isset($cupon['min_compras']) ? (int)$cupon['min_compras'] : 0,
		'mensaje' => '',
	];
}

function validarCuponCliente($db, $codigo, $userId = 0, $correo = '', $dni = '', $idProducto = null){
	$base = [
		'habilitado' => false,
		'ocupado' => false,
		'error' => null,
		'requiere_datos' => false,
		'cupon' => null,
	];

	$cupon = buscarCuponPorCodigo($db, $codigo);
	if (!$cupon) {
		$base['error'] = 'Cupón no válido.';
		return $base;
	}

	$ident = resolverIdentidadCupon($db, $userId, $correo, $dni);
	if ($ident['identidad'] === '') {
		$base['error'] = 'Ingresa tu correo o DNI para validar el cupón.';
		$base['cupon'] = cuponPayloadCliente($cupon, null);
		return $base;
	}

	$hoy = date('Y-m-d');
	$anio = 0;

	switch ($cupon['tipo']) {
		case 'evento':
			if (empty($cupon['inicio']) || empty($cupon['fin'])) {
				$base['error'] = 'El cupón no tiene fechas configuradas.';
				$base['cupon'] = cuponPayloadCliente($cupon, null);
				return $base;
			}
			if ($hoy < $cupon['inicio']) {
				$base['error'] = 'Este cupón estará disponible desde el ' . fechaLatamCupon($cupon['inicio']) . '.';
				$base['cupon'] = cuponPayloadCliente($cupon, null);
				return $base;
			}
			if ($hoy > $cupon['fin']) {
				$base['error'] = 'Este cupón expiró el ' . fechaLatamCupon($cupon['fin']) . '.';
				$base['cupon'] = cuponPayloadCliente($cupon, null);
				return $base;
			}
			$anio = (int)date('Y', strtotime($cupon['inicio']));
			break;

		case 'asignado':
			if (!empty($cupon['inicio']) && $hoy < $cupon['inicio']) {
				$base['error'] = 'Este cupón estará disponible desde el ' . fechaLatamCupon($cupon['inicio']) . '.';
				$base['cupon'] = cuponPayloadCliente($cupon, 0);
				return $base;
			}
			if (!empty($cupon['fin']) && $hoy > $cupon['fin']) {
				$base['error'] = 'Este cupón expiró el ' . fechaLatamCupon($cupon['fin']) . '.';
				$base['cupon'] = cuponPayloadCliente($cupon, 0);
				return $base;
			}
			if (!cuponAsignadoCliente($db, (int)$cupon['id'], $ident)) {
				$base['error'] = 'Este cupón no está asociado a tu cuenta.';
				$base['cupon'] = cuponPayloadCliente($cupon, 0);
				return $base;
			}
			$anio = 0;
			break;

		case 'bienvenida':
			if (clienteTieneCompraPagada($db, $ident)) {
				$base['error'] = 'Este cupón es solo para tu primera compra.';
				$base['cupon'] = cuponPayloadCliente($cupon, 0);
				return $base;
			}
			$anio = 0;
			break;

		case 'fidelidad':
			$minCompras = max(1, (int)($cupon['min_compras'] ?? 0));
			if (usoExisteCupon($db, (int)$cupon['id'], 0, $ident)) {
				$base['ocupado'] = true;
				$base['error'] = 'Este cupón ya fue utilizado.';
				$base['cupon'] = cuponPayloadCliente($cupon, 0);
				return $base;
			}
			$comprasConfirmadas = clienteComprasConfirmadas($db, $ident);
			if ($comprasConfirmadas >= $minCompras) {
				$base['error'] = 'Este cupón era válido para tu compra #' . $minCompras . ' y ya pasó esa compra.';
				$base['cupon'] = cuponPayloadCliente($cupon, 0);
				return $base;
			}
			if ($comprasConfirmadas !== $minCompras - 1) {
				$faltan = ($minCompras - 1) - $comprasConfirmadas;
				$base['error'] = 'Este cupón estará disponible para tu compra #' . $minCompras . '. Te faltan ' . $faltan . ' compra' . ($faltan === 1 ? '' : 's') . ' confirmada' . ($faltan === 1 ? '' : 's') . '.';
				$base['cupon'] = cuponPayloadCliente($cupon, 0);
				return $base;
			}
			$anio = 0;
			break;

		case 'cumpleanos':
			$eval = evaluarCumpleanosCupon($cupon, $ident['fecha_nacimiento']);
			if ($eval['requiere_datos']) {
				$base['requiere_datos'] = true;
				$base['error'] = $eval['mensaje'];
				$base['cupon'] = cuponPayloadCliente($cupon, null);
				return $base;
			}
			if (!$eval['vigente']) {
				$base['error'] = $eval['mensaje'];
				$base['cupon'] = cuponPayloadCliente($cupon, $eval['anio']);
				return $base;
			}
			$anio = (int)$eval['anio'];
			break;

		default:
			$base['error'] = 'Cupón no válido.';
			return $base;
	}

	if ($idProducto !== null && $idProducto !== '' && (int)$idProducto > 0) {
		$stmt = $db->prepare("SELECT id, pais, tipo, contenido FROM `tours` WHERE id = ? AND activo = 1 LIMIT 1;");
		$stmt->execute([(int)$idProducto]);
		$tour = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($tour) {
			$descuento = obtenerDescuentoTour($db, $tour);
			if (!empty($descuento)) {
				$base['error'] = 'No puedes aplicar un cupón sobre otro descuento.';
				$base['cupon'] = cuponPayloadCliente($cupon, $anio);
				return $base;
			}
		}
	}

	if (usoExisteCupon($db, (int)$cupon['id'], $anio, $ident)) {
		$base['ocupado'] = true;
		$base['error'] = 'Este cupón ya fue utilizado.';
		$base['cupon'] = cuponPayloadCliente($cupon, $anio);
		return $base;
	}

	return [
		'habilitado' => true,
		'ocupado' => false,
		'error' => null,
		'requiere_datos' => false,
		'cupon' => cuponPayloadCliente($cupon, $anio),
	];
}

function calcularDescuentoCupon($cupon, $subtotal){
	$subtotal = max(0, (float)$subtotal);
	$valor = (float)($cupon['valor_descuento'] ?? 0);
	$monto = 0;
	if (($cupon['tipo_descuento'] ?? '') === 'porcentaje') {
		$monto = ($subtotal * $valor) / 100;
	} else {
		$monto = $valor;
	}
	if ($monto < 0) $monto = 0;
	if ($monto > $subtotal) $monto = $subtotal;
	return ['monto' => $monto, 'total_final' => $subtotal - $monto];
}

/* Registra el uso confirmado cuando el pedido ya fue pagado. */
function registrarUsoCupon($db, $pedido){
	$cuponId = (int)($pedido['cupon_id'] ?? 0);
	if ($cuponId <= 0) return false;

	$cuentaIdPedido = !empty($pedido['cupon_cuenta_id']) ? (int)$pedido['cupon_cuenta_id'] : 0;
	$ident = resolverIdentidadCupon($db, $cuentaIdPedido, $pedido['correo'] ?? '', $pedido['dni'] ?? '');
	$identidad = !empty($pedido['cupon_identidad']) ? $pedido['cupon_identidad'] : $ident['identidad'];
	if ($identidad === '') $identidad = 'pedido:' . (int)($pedido['id'] ?? 0);
	$cuentaIdUso = $cuentaIdPedido > 0 ? $cuentaIdPedido : (!empty($ident['cuenta_id']) ? (int)$ident['cuenta_id'] : null);
	$anio = isset($pedido['cupon_anio']) && $pedido['cupon_anio'] !== null && $pedido['cupon_anio'] !== ''
		? (int)$pedido['cupon_anio'] : 0;

	try {
		$stmt = $db->prepare("INSERT INTO `cupones_usos` (`cupon_id`, `identidad`, `cuenta_id`, `correo`, `dni`, `anio`, `idPedido`, `fecha_uso`) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
		$stmt->execute([
			$cuponId,
			$identidad,
			$cuentaIdUso,
			$ident['correo'] !== '' ? $ident['correo'] : null,
			$ident['dni'] !== '' ? $ident['dni'] : null,
			$anio,
			!empty($pedido['id']) ? (int)$pedido['id'] : null,
		]);
		return true;
	} catch (PDOException $e) {
		return false;
	}
}

/* Lista de cupones visibles para el panel del cliente. */
function cuponesParaDashboard($db, $cuenta){
	$resultado = [];
	$ident = resolverIdentidadCupon(
		$db,
		(int)($cuenta['id'] ?? 0),
		$cuenta['correo'] ?? '',
		$cuenta['dni'] ?? '',
		$cuenta
	);

	$stmt = $db->query("SELECT * FROM `cupones` WHERE `activo` = 1 ORDER BY `id` ASC");
	$cupones = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
	$hoy = date('Y-m-d');

	foreach ($cupones as $cupon) {
		$item = [
			'id' => (int)$cupon['id'],
			'codigo' => $cupon['codigo'],
			'nombre' => $cupon['nombre'],
			'tipo' => $cupon['tipo'],
			'tipo_descuento' => $cupon['tipo_descuento'],
			'valor_descuento' => $cupon['valor_descuento'],
			'inicio' => $cupon['inicio'],
			'fin' => $cupon['fin'],
			'dias_antes' => (int)$cupon['dias_antes'],
			'dias_despues' => (int)$cupon['dias_despues'],
			'estado' => '',
			'disponible' => false,
			'mensaje' => '',
			'fecha_inicio' => null,
			'fecha_fin' => null,
			'anio' => 0,
		];

		switch ($cupon['tipo']) {
			case 'cumpleanos':
				$eval = evaluarCumpleanosCupon($cupon, $ident['fecha_nacimiento']);
				if ($eval['requiere_datos']) {
					$item['estado'] = 'requiere_datos';
					$item['mensaje'] = $eval['mensaje'];
				} else {
					$item['fecha_inicio'] = $eval['proxima_desde'] ?? $eval['desde'];
					$item['fecha_fin'] = $eval['proxima_hasta'] ?? $eval['hasta'];
					if ($eval['vigente']) {
						$anio = (int)$eval['anio'];
						$item['anio'] = $anio;
						if (usoExisteCupon($db, (int)$cupon['id'], $anio, $ident)) {
							$item['estado'] = 'usado';
							$item['mensaje'] = 'Ya usaste este cupón este año. Se renovará en tu próximo cumpleaños.';
						} else {
							$item['estado'] = 'disponible';
							$item['disponible'] = true;
							$item['mensaje'] = 'Disponible hasta el ' . fechaLatamCupon($eval['hasta']) . '.';
						}
					} else {
						$item['anio'] = (int)($eval['anio'] ?? 0);
						$item['estado'] = 'proximamente';
						$item['mensaje'] = $eval['mensaje'];
					}
				}
				break;

			case 'evento':
				if (empty($cupon['inicio']) || empty($cupon['fin'])) {
					$item['estado'] = 'proximamente';
					$item['mensaje'] = 'Cupón sin fechas configuradas.';
					break;
				}
				$item['fecha_inicio'] = $cupon['inicio'];
				$item['fecha_fin'] = $cupon['fin'];
				$item['anio'] = (int)date('Y', strtotime($cupon['inicio']));
				if ($hoy > $cupon['fin']) {
					continue 2;
				}
				if ($hoy < $cupon['inicio']) {
					$item['estado'] = 'proximamente';
					$item['mensaje'] = 'Disponible del ' . fechaLatamCupon($cupon['inicio']) . ' al ' . fechaLatamCupon($cupon['fin']) . '.';
				} elseif (usoExisteCupon($db, (int)$cupon['id'], $item['anio'], $ident)) {
					$item['estado'] = 'usado';
					$item['mensaje'] = 'Ya usaste este cupón.';
				} else {
					$item['estado'] = 'disponible';
					$item['disponible'] = true;
					$item['mensaje'] = 'Disponible del ' . fechaLatamCupon($cupon['inicio']) . ' al ' . fechaLatamCupon($cupon['fin']) . '.';
				}
				break;

			case 'bienvenida':
				if (clienteTieneCompraPagada($db, $ident)) {
					continue 2;
				}
				$item['anio'] = 0;
				if (usoExisteCupon($db, (int)$cupon['id'], 0, $ident)) {
					$item['estado'] = 'usado';
					$item['mensaje'] = 'Ya usaste este cupón.';
				} else {
					$item['estado'] = 'disponible';
					$item['disponible'] = true;
					$item['mensaje'] = 'Válido para tu primera compra.';
				}
				break;

			case 'fidelidad':
				$minCompras = max(1, (int)($cupon['min_compras'] ?? 0));
				$item['anio'] = 0;
				if (usoExisteCupon($db, (int)$cupon['id'], 0, $ident)) {
					$item['estado'] = 'usado';
					$item['mensaje'] = 'Ya usaste este cupón.';
				} else {
					$comprasConfirmadas = clienteComprasConfirmadas($db, $ident);
					if ($comprasConfirmadas >= $minCompras) {
						continue 2;
					}
					if ($comprasConfirmadas === $minCompras - 1) {
						$item['estado'] = 'disponible';
						$item['disponible'] = true;
						$item['mensaje'] = 'Disponible para aplicar en tu compra #' . $minCompras . '.';
					} else {
						$faltan = ($minCompras - 1) - $comprasConfirmadas;
						$item['estado'] = 'proximamente';
						$item['mensaje'] = 'Disponible para tu compra #' . $minCompras . '. Te faltan ' . $faltan . ' compra' . ($faltan === 1 ? '' : 's') . ' confirmada' . ($faltan === 1 ? '' : 's') . '.';
					}
				}
				break;

			case 'asignado':
				if (!cuponAsignadoCliente($db, (int)$cupon['id'], $ident)) {
					continue 2;
				}
				$item['anio'] = 0;
				$item['fecha_inicio'] = $cupon['inicio'];
				$item['fecha_fin'] = $cupon['fin'];
				if (usoExisteCupon($db, (int)$cupon['id'], 0, $ident)) {
					$item['estado'] = 'usado';
					$item['mensaje'] = 'Ya usaste este cupón.';
				} elseif (!empty($cupon['inicio']) && $hoy < $cupon['inicio']) {
					$item['estado'] = 'proximamente';
					$item['mensaje'] = !empty($cupon['fin'])
						? 'Disponible del ' . fechaLatamCupon($cupon['inicio']) . ' al ' . fechaLatamCupon($cupon['fin']) . '.'
						: 'Disponible desde el ' . fechaLatamCupon($cupon['inicio']) . '.';
				} elseif (!empty($cupon['fin']) && $hoy > $cupon['fin']) {
					continue 2;
				} else {
					$item['estado'] = 'disponible';
					$item['disponible'] = true;
					if (!empty($cupon['inicio']) && !empty($cupon['fin'])) {
						$item['mensaje'] = 'Disponible del ' . fechaLatamCupon($cupon['inicio']) . ' al ' . fechaLatamCupon($cupon['fin']) . '.';
					} elseif (!empty($cupon['inicio'])) {
						$item['mensaje'] = 'Disponible desde el ' . fechaLatamCupon($cupon['inicio']) . '.';
					} elseif (!empty($cupon['fin'])) {
						$item['mensaje'] = 'Disponible hasta el ' . fechaLatamCupon($cupon['fin']) . '.';
					} else {
						$item['mensaje'] = 'Asignado a tu cuenta.';
					}
				}
				break;

			default:
				continue 2;
		}

		$resultado[] = $item;
	}

	return $resultado;
}
