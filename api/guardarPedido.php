<?php 
include (__DIR__ . "/conectkarl.php");
include_once (__DIR__ . "/funcionesCupones.php");
include_once (__DIR__ . "/funcionesDescuento.php");
$_POST['jsonCliente'] = [];
$_POST['jsonProductos'] = [];

$cuponCodigo = trim((string)($_POST['cupon_codigo'] ?? ''));
$cuponId = null;
$cuponAnio = null;
$cuponIdentidad = null;
$cuponCuentaId = null;
$descuento = $_POST['descuento'];
$tipoDescuento = $_POST['tipo_descuento'];
$total = $_POST['total'];

if ($cuponCodigo !== '') {
	$validacion = validarCuponCliente(
		$db,
		$cuponCodigo,
		(int)($_POST['user_id'] ?? 0),
		$_POST['correo'] ?? '',
		$_POST['documento'] ?? '',
		$_POST['id'] ?? null
	);
	if (empty($validacion['habilitado'])) {
		echo $validacion['error'] ?: 'No se pudo aplicar el cupón.';
		exit;
	}
	$cupon = $validacion['cupon'];
	$subtotal = (floatval($_POST['adultoNormal']) * intval($_POST['adultos'])) + (floatval($_POST['menorNormal']) * intval($_POST['kids']));
	$calculo = calcularDescuentoCupon($cupon, $subtotal);
	$total = number_format($calculo['total_final'], 2, '.', '');
	if (($cupon['tipo_descuento'] ?? '') === 'porcentaje') {
		$descuento = $cupon['valor_descuento'];
		$tipoDescuento = 'porcentaje';
	} else {
		$descuento = number_format($calculo['monto'], 2, '.', '');
		$tipoDescuento = 'monto';
	}
	$cuponId = (int)$cupon['id'];
	$cuponCodigo = $cupon['codigo'];
	$cuponAnio = isset($cupon['anio']) && $cupon['anio'] !== null ? (int)$cupon['anio'] : 0;
	$identCupon = resolverIdentidadCupon($db, (int)($_POST['user_id'] ?? 0), $_POST['correo'] ?? '', $_POST['documento'] ?? '');
	$cuponIdentidad = $identCupon['identidad'] !== '' ? $identCupon['identidad'] : null;
	$cuponCuentaId = !empty($identCupon['cuenta_id']) ? (int)$identCupon['cuenta_id'] : null;
}

$sql= $db->prepare("INSERT INTO `pedidos`(`idTour`, `idEstado`, `nacionalidad`, `adultos`, `menores`, 
`precAdulto`, `precMenor`, `total`, `moneda`, `tipoDocumento`, 
`dni`, `nombre`, `apellido`, `correo`, `celular`, 
`ciudad`, `direccion`, `titulo`, `separado`, tipoComprobante,
nRuc, nRazon, nDireccion, descuento, tipo_descuento, cupon_id, cupon_codigo, cupon_anio, cupon_identidad, cupon_cuenta_id) VALUES
(?, ?, ?, ?, ?,
 ?, ?, ?, ?, ?,
 ?, ?, ?, ?, ?,
 ?, ?, ?, ?, ?,
 ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$resp = $sql->execute([ $_POST['id'], 1, $_POST['nacionalidad'], $_POST['adultos'], $_POST['kids'],
	$_POST['adultoNormal'], $_POST['menorNormal'], $total, $_POST['moneda'], $_POST['tipoDocumento'],
	$_POST['documento'], $_POST['nombres'], $_POST['apellidos'], $_POST['correo'], $_POST['celular'],
	$_POST['ciudad'], $_POST['direccion'], $_POST['titulo'], $_POST['empieza'], $_POST['tipoComprobante'],
	$_POST['nRuc'], $_POST['nRazon'], $_POST['nDireccion'], $descuento, $tipoDescuento,
	$cuponId, $cuponCodigo !== '' ? $cuponCodigo : null, $cuponAnio, $cuponIdentidad, $cuponCuentaId
 ]);

 if($resp){
	 //echo 'ok';
	 $idPedido = $db->lastInsertId();
	 /* Se empieza a guardar en grancias.php
	 if(strlen($_POST['documento'])>=8){
		$_POST['jsonCliente'][0]['dni'] = $_POST['documento'];
		$_POST['jsonCliente'][0]['cliRazonSocial'] = $_POST['apellidos'].' '. $_POST['nombres'];
		$_POST['jsonCliente'][0]['direccion'] = $_POST['direccion'];
		$_POST['emitir'] = '3';
		$_POST['queSerie'] = 'BE01';
		$_POST['razonSocial'] = $_POST['jsonCliente'][0]['cliRazonSocial'];
		$_POST['dniRUC'] = $_POST['jsonCliente'][0]['dni'];
		$_POST['cliDireccion'] = $_POST['direccion'];
		$_POST['jsonCliente'][0]['contado'] = 1;
		$_POST['jsonCliente'][0]['adelanto'] = 0;

		//Producto:
		$_POST['jsonProductos'][0]['afecto'] = 1;
		$_POST['jsonProductos'][0]['cantidad'] = 1;
		$_POST['jsonProductos'][0]['unidadSunat'] = 'NIU';
		$_POST['jsonProductos'][0]['idProd'] = 1;
		$_POST['jsonProductos'][0]['descripcionProducto'] = $_POST['titulo'];
		$_POST['jsonProductos'][0]['precioProducto'] = $_POST['total'];
		$_POST['jsonProductos'][0]['subtotal'] = $_POST['total'];
		
	 }
	 ob_start();
	 include('../facturador/php/insertarBoleta.php');
	 ob_end_clean(); */
	
	/*  foreach($_POST['tour']['actividades'] as $valor){
		 $sqlActiv = $db->prepare("INSERT INTO `tourActividades`(`idTour`, `idActividad`) VALUES (?, ?);");
		 $respActiv = $sqlActiv->execute([ $idTour, $valor ]);
	 }
	 
	 foreach($_POST['tour']['categorias'] as $campo){
		 $sqlCateg = $db->prepare("INSERT INTO `tourCategorias`(`idTour`, `idCategoria`) VALUES (?, ?);");
		 $respCateg = $sqlCateg->execute([ $idTour, $campo ]);
	 } */
	 echo $idPedido;

	}else{
	echo $sql->debugDumpParams();
	echo 'error';
}

?>