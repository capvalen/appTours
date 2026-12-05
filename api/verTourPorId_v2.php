<?php 
include ("conectkarl.php");
include_once ("funcionesDescuento.php");
$_POST = json_decode(file_get_contents('php://input'),true);
( $_SERVER['REQUEST_METHOD'] === 'OPTIONS' )? die() : '';

$filas = [];
$contenido = [];
$comentarios =[];
$descuentos = [];

$sql= $db->prepare("SELECT * FROM `tours` where activo=1 and id=?;"); //tipo=1 and 
if( $sql->execute( [ $_POST['id'] ] )){
	while( $row = $sql->fetch(PDO::FETCH_ASSOC) ){
		// Obtener descuento: primero individual, si no hay, por alcance
		$descuento = obtenerDescuentoTour($db, $row);

		$row['descuento'] = $descuento;
		$contenido = json_decode($row['contenido'], true) ?? [];

		$filas[] = $row;
	}

	
	//$filas[0]['descuentos'] = $descuentos;

	$sqlComentarios = $db->prepare("SELECT * FROM `comentarios` where idTour = ? order by fecha desc limit 5;");
	if( $sqlComentarios->execute([ $_POST['id'] ] )){
		while($rowComentarios = $sqlComentarios->fetch(PDO::FETCH_ASSOC)){
			$comentarios[] = $rowComentarios;
		}
	}
}else{
	echo $sql->debugDumpParams();
	print_r($sql->errorinfo());
}

echo json_encode( array("tour" => $filas[0], "contenido"=>$contenido, "comentarios" => $comentarios) );