<?php 
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Origin, Content-Type, X-Auth-Token');
include ("conectkarl.php");
include_once ("funcionesDescuento.php");

$filas = [];

$promosPorAlcance = promosPorAlcance($db);

// Límite opcional: si no se envía (o no es un número positivo) no se aplica
$limite = $_POST['limite'] ?? $_GET['limite'] ?? '';
$limiteSql = (is_numeric($limite) && (int)$limite > 0) ? ' LIMIT ' . (int)$limite : '';

$sql= $db->query("SELECT * FROM `tours` where visible=1 and activo=1 
and JSON_EXTRACT(contenido, '$.departamento') = {$_POST['departamento']}-1
order by RAND() DESC{$limiteSql};");
if( $sql->execute()){
	while( $row = $sql->fetch(PDO::FETCH_ASSOC) ){
		$row['descuento'] = obtenerDescuentoTour($db, $row, $promosPorAlcance);
		$filas[] = $row;
	}
}else{
	//echo $sql->debugDumpParams();
	echo $sql->errorinfo();
}

echo json_encode($filas);