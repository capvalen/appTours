<?php 
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Origin, Content-Type, X-Auth-Token');
include ("conectkarl.php");
include_once ("funcionesDescuento.php");

$filas = [];

$promosPorAlcance = promosPorAlcance($db);

$sql= $db->query("SELECT * FROM `tours` where visible=1 and activo=1 
and contenido like '%nombre%{$_POST['texto']}%'
order by RAND() DESC;");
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