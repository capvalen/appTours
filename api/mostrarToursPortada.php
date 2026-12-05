<?php 
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Origin, Content-Type, X-Auth-Token');
include ("conectkarl.php");
include_once ("funcionesDescuento.php");

$filas = [];
//SELECT * FROM `tours` where id between 134 and 146 order by RAND() DESC limit 12
$promosPorAlcance = promosPorAlcance($db);

$sql= $db->query("SELECT * FROM `tours` where visible=1 and activo=1 order by RAND() DESC LIMIT 12;"); //
if( $sql->execute()){
	while( $row = $sql->fetch(PDO::FETCH_ASSOC) ){
		$row['descuento'] = obtenerDescuentoTour($db, $row, $promosPorAlcance);
		$filas[] = $row;
	}
}else{
	//echo $sql->debugDumpParams();
	print_r($sql->errorinfo());
}

echo json_encode($filas);