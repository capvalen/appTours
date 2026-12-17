<?php
include ("conectkarl.php");
include_once ("funcionesDescuento.php");
$_POST = json_decode(file_get_contents('php://input'),true);

switch($_POST['pedir']){
	case 'borrar': borrar($db); break;
	case 'listar': listar($db); break;
	case 'crear': crear($db); break;
	case 'crearPromocion': crearPromocion($db); break;
	case 'listarPromociones': listarPromociones($db); break;
	case 'borrarPromocion': borrarPromocion($db); break;
	case 'adjuntarFoto': adjuntarFoto($db); break;
	case 'actualizarPromocion': actualizarPromocion($db); break;
	case 'cambiarVisible': cambiarVisible($db); break;
	case 'verificarTour': verificarTour($db); break;
	case 'descuentosTour': descuentosTour($db); break;
}

/* Recibe id_tour y responde si el tour tiene promoción vigente y cuál:
   primero busca descuento individual, si no hay, promoción por alcance. */
function verificarTour($db){
	$id_tour = (int)($_POST['id_tour'] ?? 0);
	$sql = $db->prepare("SELECT id, pais, tipo, contenido FROM `tours` WHERE id = ? AND activo = 1 LIMIT 1;");
	$sql->execute([$id_tour]);
	$tour = $sql->fetch(PDO::FETCH_ASSOC);
	if(!$tour){
		echo json_encode(['tiene' => false, 'descuento' => null]);
		return;
	}
	$descuento = obtenerDescuentoTour($db, $tour);
	echo json_encode(['tiene' => !empty($descuento), 'descuento' => $descuento]);
}

/* Para el modalNuevoDescuento del panel (tours.php / paquetes.php).
   Usa funcionesDescuento.php: 'aplicado' es el descuento vigente del tour
   (individual o por alcance, con obtenerDescuentoTour) e 'individuales' son
   sus descuentos individuales registrados (listarDescuentosTour). */
function descuentosTour($db){
	$id_tour = (int)($_POST['id_tour'] ?? 0);
	$sql = $db->prepare("SELECT id, pais, tipo, contenido FROM `tours` WHERE id = ? AND activo = 1 LIMIT 1;");
	$sql->execute([$id_tour]);
	$tour = $sql->fetch(PDO::FETCH_ASSOC);
	echo json_encode([
		'aplicado' => $tour ? obtenerDescuentoTour($db, $tour) : null,
		'individuales' => listarDescuentosTour($db, $id_tour),
	]);
}

function cambiarVisible($db){
	$id = (int)$_POST['id'];
	$visible = (int)$_POST['visible'] === 1 ? 1 : 0;
	$sql = "UPDATE `promociones` SET `visible` = ? WHERE `id` = ?";
	$stmt = $db->prepare($sql);
	$resp = $stmt->execute([$visible, $id]);
	echo $resp ? 'ok' : 'error';
}

function borrar($db){
	$sql="UPDATE `descuentos` SET `activo` = 0 WHERE `id` = {$_POST['id']};";
	if($db->query($sql)){
		echo 'ok';
	}else{ echo 'error';}
}

function listar($db){
	$id_tour = $_POST['id_tour'];
	$sql = "SELECT d.* FROM `descuentos` d INNER JOIN `promociones` p ON p.id = d.promocion_id AND p.visible = 1 WHERE d.`id_tour` = '{$id_tour}' and curdate() between d.fecha_inicio and d.fecha_fin AND d.`activo` = 1;";
	$result = $db->query($sql);

	if($result){
		$descuentos = array();
		while($row = $result->fetch_assoc()){
			$descuentos[] = $row;
		}
		echo json_encode($descuentos);
	}else{
		echo json_encode(['error' => 'No se pudo listar los descuentos']);
	}
}

function crearPromocion($db){
	$nombre_descuento = $_POST['descuento']['promocion'];
	$tipo_descuento = $_POST['descuento']['tipo'];
	$valor_descuento = $_POST['descuento']['valor'];
	$fecha_inicio = $_POST['descuento']['inicio'];
	$fecha_fin = $_POST['descuento']['fin'];
	$alcance = $_POST['descuento']['alcance'] ?? 'individual';
	$pais_id = $_POST['descuento']['pais_id'] ?? 140;
	$departamento = $_POST['descuento']['departamento'] ?? null;
	$ciudad = $_POST['descuento']['ciudad'] ?? null;
	$visible = 1;

	$sql = "INSERT INTO `promociones` (`promocion`, `tipo`, `valor`, `inicio`, `fin`, `activo`, `alcance`, `pais_id`, `departamento`, `ciudad`, `visible`) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?)";
	$stmt = $db->prepare($sql);
	$resp = $stmt->execute([$nombre_descuento, $tipo_descuento, $valor_descuento, $fecha_inicio, $fecha_fin, $alcance, $pais_id, $departamento, $ciudad, $visible]);
	echo $resp ? 'ok' : 'error';
}

function crear($db){
	$id_tour = $_POST['descuento']['id_tour'];
	$promocion_id = $_POST['descuento']['promocion_id'];
	$nombre_descuento = $_POST['descuento']['nombre_descuento'];
	$tipo_descuento = $_POST['descuento']['tipo_descuento'];
	$valor_descuento = $_POST['descuento']['valor_descuento'];
	$fecha_inicio = $_POST['descuento']['fecha_inicio'];
	$fecha_fin = $_POST['descuento']['fecha_fin'];

	$sql="INSERT INTO `descuentos` (`id_tour`, `promocion_id`, `nombre_descuento`, `tipo_descuento`, `valor_descuento`, `fecha_inicio`, `fecha_fin`, `activo`) VALUES ('{$id_tour}', '{$promocion_id}',  '{$nombre_descuento}', '{$tipo_descuento}', '{$valor_descuento}', '{$fecha_inicio}', '{$fecha_fin}', 1);";
	if($db->query($sql)){
		echo json_encode(['status' => 'ok', 'id' => (int)$db->lastInsertId()]);
	}else{ echo json_encode(['status' => 'error']);}
}

function listarPromociones($db) {
    $soloVisibles = !empty($_POST['visible']) ? ' AND `visible` = 1' : '';
    $sql = "SELECT * FROM `promociones` WHERE `activo` = 1{$soloVisibles} ORDER BY inicio DESC;";
    $result = $db->query($sql);

    if ($result) {
        $promociones = $result->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($promociones);
    } else {
        echo json_encode(['error' => 'No se pudo listar las promociones']);
    }
}

function adjuntarFoto($db) {
    $sql = "UPDATE `promociones` SET `imagen` = '{$_POST['url']}' WHERE `promociones`.`id` = {$_POST['id']}; ;";
    $result = $db->query($sql);

    if ($result) echo 'ok';
    else 
      echo json_encode(['error' => 'No se pudo adjuntar imágen']);
    
}

function borrarPromocion($db){
	$sql = "UPDATE `promociones` SET `activo` = 0 WHERE `id` = {$_POST['id']};";
	if($db->query($sql)){
		echo 'ok';
	}else{ echo 'error';}
}

function actualizarPromocion($db){
	$id = $_POST['descuento']['id'];
	$nombre_descuento = $_POST['descuento']['promocion'];
	$tipo_descuento = $_POST['descuento']['tipo'];
	$valor_descuento = $_POST['descuento']['valor'];
	$fecha_inicio = $_POST['descuento']['inicio'];
	$fecha_fin = $_POST['descuento']['fin'];
	$alcance = $_POST['descuento']['alcance'] ?? 'individual';
	$pais_id = $_POST['descuento']['pais_id'] ?? 140;
	$departamento = $_POST['descuento']['departamento'] ?? null;
	$ciudad = $_POST['descuento']['ciudad'] ?? null;

	$sql = "UPDATE `promociones` SET `promocion` = ?, `tipo` = ?, `valor` = ?, `inicio` = ?, `fin` = ?, `alcance` = ?, `pais_id` = ?, `departamento` = ?, `ciudad` = ? WHERE `id` = ?";
	$stmt = $db->prepare($sql);
	$resp = $stmt->execute([$nombre_descuento, $tipo_descuento, $valor_descuento, $fecha_inicio, $fecha_fin, $alcance, $pais_id, $departamento, $ciudad, $id]);
	echo $resp ? 'ok' : 'error';
}