<?php 
include ("conectkarl.php");
include_once ("funcionesDescuento.php");

$filas = [];

$promosPorAlcance = promosPorAlcance($db);

$sql= $db->query("SELECT * FROM `tours` where tipo=1 and activo=1 order by id DESC;");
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