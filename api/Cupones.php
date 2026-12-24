<?php
include (__DIR__ . "/conectkarl.php");
include_once (__DIR__ . "/funcionesCupones.php");
require_once (__DIR__ . "/correo_cupon.php");

$datos = json_decode(file_get_contents('php://input'), true);
if (!is_array($datos)) $datos = $_POST;
$_POST = $datos;

function responderCuponJson($data, $codigo = 200){
	http_response_code($codigo);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($data, JSON_UNESCAPED_UNICODE);
	exit;
}

function listarCuponesAdmin($db){
	$stmt = $db->query("SELECT * FROM `cupones` ORDER BY `id` DESC");
	$cupones = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
	foreach ($cupones as &$c) {
		$stmtA = $db->prepare("SELECT * FROM `cupones_asignados` WHERE `cupon_id` = ? AND `activo` = 1 ORDER BY `id` ASC");
		$stmtA->execute([(int)$c['id']]);
		$c['asignados'] = $stmtA->fetchAll(PDO::FETCH_ASSOC);
	}
	unset($c);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($cupones, JSON_UNESCAPED_UNICODE);
}

function listarAsignadosCupon($db){
	$cuponId = (int)($_POST['cupon_id'] ?? 0);
	$stmt = $db->prepare("SELECT * FROM `cupones_asignados` WHERE `cupon_id` = ? AND `activo` = 1 ORDER BY `id` ASC");
	$stmt->execute([$cuponId]);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
}

function validarDatosCupon($db, $cupon, $idExcluir = null){
	$codigo = normalizarCodigoCupon($cupon['codigo'] ?? '');
	$nombre = trim((string)($cupon['nombre'] ?? ''));
	$tipo = (string)($cupon['tipo'] ?? '');
	$tipoDescuento = (string)($cupon['tipo_descuento'] ?? '');
	$valorRaw = $cupon['valor_descuento'] ?? null;
	$valor = (float)$valorRaw;
	$inicio = !empty($cupon['inicio']) ? trim((string)$cupon['inicio']) : null;
	$fin = !empty($cupon['fin']) ? trim((string)$cupon['fin']) : null;
	$diasAntes = (isset($cupon['dias_antes']) && $cupon['dias_antes'] !== '') ? max(0, (int)$cupon['dias_antes']) : 15;
	$diasDespues = (isset($cupon['dias_despues']) && $cupon['dias_despues'] !== '') ? max(0, (int)$cupon['dias_despues']) : 15;
	$minComprasRaw = $cupon['min_compras'] ?? 0;
	$minCompras = max(0, (int)$minComprasRaw);

	if ($codigo === '') return [null, 'El código es obligatorio.'];
	if (preg_match('/\s/u', $codigo)) return [null, 'El código no puede contener espacios.'];
	if (!preg_match('/^[\p{L}\p{N}_\-]+$/u', $codigo)) return [null, 'El código solo puede contener letras (incluida Ñ), números, guiones y guiones bajos.'];
	if ($nombre === '') return [null, 'El nombre es obligatorio.'];
	if (mb_strlen($nombre) > 100) return [null, 'El nombre no puede superar los 100 caracteres.'];
	if (mb_strlen($codigo) > 50) return [null, 'El código no puede superar los 50 caracteres.'];
	if (!in_array($tipo, ['cumpleanos', 'evento', 'asignado', 'bienvenida', 'fidelidad'], true)) return [null, 'Tipo de cupón no válido.'];
	if ($tipo === 'bienvenida' || $tipo === 'fidelidad') {
		$inicio = null;
		$fin = null;
	}
	if (!in_array($tipoDescuento, ['porcentaje', 'monto'], true)) return [null, 'Tipo de descuento no válido.'];
	if (!is_numeric($valorRaw) || $valor <= 0) return [null, 'El valor del descuento debe ser mayor a 0.'];
	if ($tipoDescuento === 'porcentaje' && $valor > 100) return [null, 'El porcentaje no puede superar 100%.'];
	if ($tipo === 'fidelidad') {
		if (!is_numeric($minComprasRaw) || $minCompras < 1) return [null, 'Para un cupón de fidelidad debes indicar el mínimo de compras.'];
	} else {
		$minCompras = 0;
	}

	foreach (['inicio' => $inicio, 'fin' => $fin] as $campo => $fecha) {
		if ($fecha !== null) {
			$d = DateTime::createFromFormat('Y-m-d', $fecha);
			if (!$d || $d->format('Y-m-d') !== $fecha) return [null, 'La fecha de ' . $campo . ' no es válida.'];
		}
	}
	if ($tipo === 'evento' && ($inicio === null || $fin === null)) {
		return [null, 'Para un cupón de evento debes indicar fecha de inicio y fin.'];
	}
	if ($inicio !== null && $fin !== null && $fin < $inicio) {
		return [null, 'La fecha de fin debe ser posterior a la de inicio.'];
	}

	$sql = "SELECT `id` FROM `cupones` WHERE `codigo` = ?" . ($idExcluir ? " AND `id` <> ?" : "") . " LIMIT 1";
	$stmt = $db->prepare($sql);
	$params = [$codigo];
	if ($idExcluir) $params[] = (int)$idExcluir;
	$stmt->execute($params);
	if ($stmt->fetch()) return [null, 'Ya existe un cupón con ese código.'];

	return [[
		'codigo' => $codigo,
		'nombre' => $nombre,
		'tipo' => $tipo,
		'tipo_descuento' => $tipoDescuento,
		'valor_descuento' => $valor,
		'inicio' => $inicio,
		'fin' => $fin,
		'dias_antes' => $diasAntes,
		'dias_despues' => $diasDespues,
		'min_compras' => $minCompras,
		'correo' => strtolower(trim((string)($cupon['correo'] ?? ''))),
		'dni' => trim((string)($cupon['dni'] ?? '')),
	], null];
}

function asignarClienteACupon($db, $cuponId, $correo, $dni){
	$correo = strtolower(trim((string)$correo));
	$dni = trim((string)$dni);
	if ($correo === '' && $dni === '') {
		return ['ok' => false, 'error' => 'Debes indicar el correo o DNI del cliente.', 'correo_enviado' => false, 'mensaje' => ''];
	}
	$cupon = cuponPorId($db, $cuponId);
	if (!$cupon || (int)$cupon['activo'] !== 1) {
		return ['ok' => false, 'error' => 'Cupón no encontrado.', 'correo_enviado' => false, 'mensaje' => ''];
	}

	$cuenta = null;
	if ($correo !== '') {
		$stmt = $db->prepare("SELECT id, correo, dni, nombres, apellidos FROM `cuentas` WHERE LOWER(correo) = ? LIMIT 1");
		$stmt->execute([$correo]);
		$cuenta = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
	}
	if (!$cuenta && $dni !== '') {
		$stmt = $db->prepare("SELECT id, correo, dni, nombres, apellidos FROM `cuentas` WHERE `dni` = ? LIMIT 1");
		$stmt->execute([$dni]);
		$cuenta = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
	}
	$cuentaId = $cuenta ? (int)$cuenta['id'] : null;
	if ($cuenta) {
		if ($correo === '') $correo = strtolower(trim((string)($cuenta['correo'] ?? '')));
		if ($dni === '') $dni = trim((string)($cuenta['dni'] ?? ''));
	}

	$conds = [];
	$params = [(int)$cuponId];
	if ($cuentaId) {
		$conds[] = 'cuenta_id = ?';
		$params[] = $cuentaId;
	}
	if ($correo !== '') {
		$conds[] = 'LOWER(correo) = ?';
		$params[] = $correo;
	}
	if ($dni !== '') {
		$conds[] = 'dni = ?';
		$params[] = $dni;
	}
	if (!empty($conds)) {
		$sqlDup = "SELECT `id` FROM `cupones_asignados` WHERE `cupon_id` = ? AND `activo` = 1 AND (" . implode(' OR ', $conds) . ") LIMIT 1";
		$stmtDup = $db->prepare($sqlDup);
		$stmtDup->execute($params);
		if ($stmtDup->fetch()) {
			return ['ok' => false, 'error' => 'El cliente ya tiene este cupón asignado.', 'correo_enviado' => false, 'mensaje' => ''];
		}
	}

	$stmt = $db->prepare("INSERT INTO `cupones_asignados` (`cupon_id`, `cuenta_id`, `correo`, `dni`, `activo`) VALUES (?, ?, ?, ?, 1)");
	$stmt->execute([
		(int)$cuponId,
		$cuentaId,
		$correo !== '' ? $correo : null,
		$dni !== '' ? $dni : null,
	]);
	$idAsignacion = (int)$db->lastInsertId();

	$correoDestino = $correo;
	if ($correoDestino === '' && $cuenta) $correoDestino = strtolower(trim((string)($cuenta['correo'] ?? '')));
	$correoEnviado = false;
	$mensaje = 'Cupón asignado correctamente.';
	if ($correoDestino !== '' && filter_var($correoDestino, FILTER_VALIDATE_EMAIL)) {
		$nombreCliente = $cuenta ? trim(($cuenta['nombres'] ?? '') . ' ' . ($cuenta['apellidos'] ?? '')) : '';
		$correoEnviado = enviarCorreoCuponAsignado($db, $correoDestino, $nombreCliente, $cupon);
		$mensaje .= $correoEnviado ? ' Se envió el correo de notificación.' : ' No se pudo enviar el correo de notificación.';
	} else {
		$mensaje .= ' No se encontró un correo válido para notificar.';
	}

	return ['ok' => true, 'id' => $idAsignacion, 'correo_enviado' => $correoEnviado, 'mensaje' => $mensaje];
}

function crearCupon($db){
	$cupon = isset($_POST['cupon']) && is_array($_POST['cupon']) ? $_POST['cupon'] : $_POST;
	list($data, $error) = validarDatosCupon($db, $cupon);
	if ($error) responderCuponJson(['ok' => false, 'error' => $error], 400);

	$stmt = $db->prepare("INSERT INTO `cupones` (`codigo`, `nombre`, `tipo`, `tipo_descuento`, `valor_descuento`, `inicio`, `fin`, `dias_antes`, `dias_despues`, `min_compras`, `activo`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
	$ok = $stmt->execute([
		$data['codigo'], $data['nombre'], $data['tipo'], $data['tipo_descuento'], $data['valor_descuento'],
		$data['inicio'], $data['fin'], $data['dias_antes'], $data['dias_despues'], $data['min_compras'],
	]);
	if (!$ok) responderCuponJson(['ok' => false, 'error' => 'No se pudo crear el cupón.'], 500);
	$id = (int)$db->lastInsertId();

	$resp = ['ok' => true, 'id' => $id, 'mensaje' => 'Cupón creado correctamente.', 'correo_enviado' => false];
	if ($data['tipo'] === 'asignado' && ($data['correo'] !== '' || $data['dni'] !== '')) {
		$asig = asignarClienteACupon($db, $id, $data['correo'], $data['dni']);
		if ($asig['ok']) {
			$resp['correo_enviado'] = $asig['correo_enviado'];
			$resp['mensaje'] .= ' ' . $asig['mensaje'];
		} else {
			$resp['mensaje'] .= ' ' . $asig['error'];
		}
	}
	responderCuponJson($resp);
}

function actualizarCupon($db){
	$cupon = isset($_POST['cupon']) && is_array($_POST['cupon']) ? $_POST['cupon'] : $_POST;
	$id = (int)($cupon['id'] ?? ($_POST['id'] ?? 0));
	if ($id <= 0) responderCuponJson(['ok' => false, 'error' => 'Cupón no válido.'], 400);
	$existente = cuponPorId($db, $id);
	if (!$existente) responderCuponJson(['ok' => false, 'error' => 'Cupón no encontrado.'], 404);

	list($data, $error) = validarDatosCupon($db, $cupon, $id);
	if ($error) responderCuponJson(['ok' => false, 'error' => $error], 400);

	$stmt = $db->prepare("UPDATE `cupones` SET `codigo` = ?, `nombre` = ?, `tipo` = ?, `tipo_descuento` = ?, `valor_descuento` = ?, `inicio` = ?, `fin` = ?, `dias_antes` = ?, `dias_despues` = ?, `min_compras` = ? WHERE `id` = ?");
	$ok = $stmt->execute([
		$data['codigo'], $data['nombre'], $data['tipo'], $data['tipo_descuento'], $data['valor_descuento'],
		$data['inicio'], $data['fin'], $data['dias_antes'], $data['dias_despues'], $data['min_compras'], $id,
	]);
	if (!$ok) responderCuponJson(['ok' => false, 'error' => 'No se pudo actualizar el cupón.'], 500);

	$resp = ['ok' => true, 'id' => $id, 'mensaje' => 'Cupón actualizado correctamente.', 'correo_enviado' => false];
	if ($data['tipo'] === 'asignado' && ($data['correo'] !== '' || $data['dni'] !== '')) {
		$asig = asignarClienteACupon($db, $id, $data['correo'], $data['dni']);
		if ($asig['ok']) {
			$resp['correo_enviado'] = $asig['correo_enviado'];
			$resp['mensaje'] .= ' ' . $asig['mensaje'];
		} else {
			$resp['mensaje'] .= ' ' . $asig['error'];
		}
	}
	responderCuponJson($resp);
}

function borrarCupon($db){
	$id = (int)($_POST['id'] ?? 0);
	if ($id <= 0) responderCuponJson(['ok' => false, 'error' => 'Cupón no válido.'], 400);
	$stmt = $db->prepare("UPDATE `cupones` SET `activo` = 0 WHERE `id` = ?");
	$ok = $stmt->execute([$id]);
	responderCuponJson($ok ? ['ok' => true] : ['ok' => false, 'error' => 'No se pudo borrar el cupón.'], $ok ? 200 : 500);
}

function cambiarActivoCupon($db){
	$id = (int)($_POST['id'] ?? 0);
	$activo = !empty($_POST['activo']) ? 1 : 0;
	if ($id <= 0) responderCuponJson(['ok' => false, 'error' => 'Cupón no válido.'], 400);
	$stmt = $db->prepare("UPDATE `cupones` SET `activo` = ? WHERE `id` = ?");
	$ok = $stmt->execute([$activo, $id]);
	responderCuponJson($ok ? ['ok' => true, 'activo' => $activo] : ['ok' => false, 'error' => 'No se pudo actualizar el cupón.'], $ok ? 200 : 500);
}

function asignarCuponAdmin($db){
	$cuponId = (int)($_POST['cupon_id'] ?? 0);
	$res = asignarClienteACupon($db, $cuponId, $_POST['correo'] ?? '', $_POST['dni'] ?? '');
	responderCuponJson($res, $res['ok'] ? 200 : 400);
}

function quitarAsignacionCupon($db){
	$id = (int)($_POST['id'] ?? 0);
	if ($id <= 0) responderCuponJson(['ok' => false, 'error' => 'Asignación no válida.'], 400);
	$stmt = $db->prepare("UPDATE `cupones_asignados` SET `activo` = 0 WHERE `id` = ?");
	$ok = $stmt->execute([$id]);
	responderCuponJson($ok ? ['ok' => true] : ['ok' => false, 'error' => 'No se pudo quitar la asignación.'], $ok ? 200 : 500);
}

function validarCuponApi($db){
	$resultado = validarCuponCliente(
		$db,
		$_POST['codigo'] ?? '',
		(int)($_POST['user_id'] ?? 0),
		$_POST['correo'] ?? '',
		$_POST['dni'] ?? '',
		$_POST['id_producto'] ?? null
	);
	header('Content-Type: text/plain; charset=utf-8');
	echo respuestaCuponSegura($resultado);
}

switch ($_POST['pedir'] ?? '') {
	case 'listar': listarCuponesAdmin($db); break;
	case 'listarAsignados': listarAsignadosCupon($db); break;
	case 'crear': crearCupon($db); break;
	case 'actualizar': actualizarCupon($db); break;
	case 'borrar': borrarCupon($db); break;
	case 'cambiarActivo': cambiarActivoCupon($db); break;
	case 'asignar': asignarCuponAdmin($db); break;
	case 'quitarAsignacion': quitarAsignacionCupon($db); break;
	case 'validar': validarCuponApi($db); break;
	default: responderCuponJson(['ok' => false, 'error' => 'Acción no válida.'], 400);
}
