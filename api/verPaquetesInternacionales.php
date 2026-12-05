<?php 
include ("conectkarl.php");
include_once ("funcionesDescuento.php");

$filas = [];

$sql= $db->query("SELECT * FROM `tours` where tipo=2 and activo=1 and pais <> 140 order by id DESC;");
if ($sql->execute()) {
	while ($row = $sql->fetch(PDO::FETCH_ASSOC)) {
		
		$row['descuentos'] = listarDescuentosTour($db, $row['id']);
		$filas[] = $row;
	}
} else {
	echo $sql->errorInfo()[2];
}

echo json_encode($filas);