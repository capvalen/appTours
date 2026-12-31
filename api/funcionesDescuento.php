<?php
/* Lógica centralizada de descuentos/promociones por tour.
   Todas las API que necesiten saber el descuento de un tour deben usar estas
   funciones en lugar de duplicar las consultas. Reciben la conexión PDO ($db). */

/* Descuento individual activo y vigente para un tour (incluye imagen de la promoción). */
function descuentoIndividualTour($db, $idTour){
	$stmt = $db->prepare("SELECT d.*, p.imagen FROM `descuentos` d
		LEFT JOIN `promociones` p ON p.id = d.promocion_id
		WHERE d.id_tour = ? AND d.activo = 1
		AND (d.promocion_id IS NULL OR p.visible = 1)
		AND (
			(d.dias IS NOT NULL AND d.dias <> '')
			OR (d.fecha_inicio IS NOT NULL AND d.fecha_fin IS NOT NULL AND CURDATE() BETWEEN d.fecha_inicio AND d.fecha_fin)
		)
		ORDER BY d.id DESC LIMIT 1;");
	$stmt->execute([$idTour]);
	return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

/* Promociones activas, visibles y vigentes por alcance (no individuales:
   las de alcance 'individual' aplican a través de la tabla descuentos). */
function promosPorAlcance($db){
	$sql = $db->query("SELECT * FROM `promociones` WHERE activo = 1 AND visible = 1 AND CURDATE() BETWEEN inicio AND fin AND alcance != 'individual'");
	$promos = [];
	if ($sql) {
		while ($p = $sql->fetch(PDO::FETCH_ASSOC)) {
			$promos[] = $p;
		}
	}
	return $promos;
}

/* Primera promoción por alcance que aplique al tour:
   país, departamento, ciudad (coincidencia parcial en destino), tours o paquetes.
   $promos es opcional: si el llamador ya las obtuvo con promosPorAlcance(), se evita reconsultar. */
function descuentoPorAlcanceTour($db, $tour, $promos = null){
	$promos = $promos ?? promosPorAlcance($db);
	$contenido = is_array($tour['contenido'] ?? null) ? $tour['contenido'] : (json_decode($tour['contenido'] ?? '', true) ?? []);
	foreach ($promos as $promo) {
		$match = false;
		if ($promo['alcance'] == 'pais' && $promo['pais_id'] == ($tour['pais'] ?? 140)) $match = true;
		elseif ($promo['alcance'] == 'departamento' && $promo['departamento'] == ($contenido['departamento'] ?? '')) $match = true;
		elseif ($promo['alcance'] == 'ciudad' && !empty($promo['ciudad']) && stripos($contenido['destino'] ?? '', $promo['ciudad']) !== false) $match = true;
		elseif ($promo['alcance'] == 'tours' && ($tour['tipo'] ?? 0) == 1) $match = true;
		elseif ($promo['alcance'] == 'paquetes' && ($tour['tipo'] ?? 0) == 2) $match = true;
		elseif ($promo['alcance'] == 'viaje_de_promocion') {
			$categorias = $contenido['categorias'] ?? [];
			if (is_string($categorias)) $categorias = json_decode($categorias, true) ?: [];
			foreach ((array)$categorias as $categoria) {
				$idCategoria = is_array($categoria) ? ($categoria['idCategoria'] ?? $categoria['id'] ?? null) : $categoria;
				if ($idCategoria !== null && intval($idCategoria) === 38) { $match = true; break; }
			}
		}
		elseif ($promo['alcance'] == 'half_day' && ($tour['tipo'] ?? 0) == 1 && isset($contenido['duracion']) && intval($contenido['duracion']) === 1) $match = true;

		if ($match) {
			return [
				'id' => $promo['id'],
				'nombre_descuento' => $promo['promocion'],
				'tipo_descuento' => $promo['tipo'],
				'valor_descuento' => $promo['valor'],
				'alcance' => $promo['alcance'],
				'fecha_inicio' => $promo['inicio'],
				'fecha_fin' => $promo['fin'],
				'imagen' => $promo['imagen'] ?? null,
				'dias' => null,
			];
		}
	}
	return null;
}

/* Descuento de un tour: primero individual (tabla descuentos), si no hay,
   por alcance. El tipo de la promoción (porcentaje, monto, combo, umbral_*)
   no influye en el match: solo describe el beneficio. Null si no aplica ninguno. */
function obtenerDescuentoTour($db, $tour, $promos = null){
	$descuento = descuentoIndividualTour($db, $tour['id']);
	return $descuento ?: descuentoPorAlcanceTour($db, $tour, $promos);
}

/* Lista de descuentos individuales registrados para un tour (sin filtro de vigencia). */
function listarDescuentosTour($db, $idTour){
	$stmt = $db->prepare("SELECT d.* FROM `descuentos` d
		LEFT JOIN `promociones` p ON p.id = d.promocion_id
		WHERE d.id_tour = :idTour AND d.activo = 1
		AND (d.promocion_id IS NULL OR p.visible = 1)
		ORDER BY d.fecha_inicio DESC, d.id DESC;");
	$stmt->execute([':idTour' => $idTour]);
	$descuentos = [];
	while ($desc = $stmt->fetch(PDO::FETCH_ASSOC)) {
		$descuentos[] = $desc;
	}
	return $descuentos;
}
