<?php 
include ("conectkarl.php");
include_once ("funcionesDescuento.php");

$filas = [];

$sql = $db->query("SELECT * FROM `tours` WHERE tipo = 1 AND activo = 1 AND pais = 140 ORDER BY id DESC;");
if ($sql->execute()) {
	while ($row = $sql->fetch(PDO::FETCH_ASSOC)) {
		
		$row['descuentos'] = listarDescuentosTour($db, $row['id']);
		$filas[] = $row;
	}
} else {
	echo $sql->errorInfo()[2];
}

echo json_encode($filas);