<?php
/**
 * Formulario de COTIZACIÓN de RESERVA DE VUELOS (mismo esquema que
 * transporte-turistico.php): al pulsar ENVIAR se manda todo a la vez:
 *   - WhatsApp (número según el dominio, igual que Extras/formularioContacto.html)
 *   - Correo a grupoeuroandino@hotmail.com usando wp_mail de WordPress
 *     vía admin-ajax.php con action=enviar_cotizacion_vuelo.
 *
 * Versión SNIPPET: se pega en un snippet PHP (WPCode / Code Snippets) SIN la
 * etiqueta de apertura <?php y se muestra en la página con el shortcode
 * [reserva_vuelos] (widget "Shortcode" de Elementor).
 *
 * El handler AJAX "enviar_cotizacion_vuelo" vive aquí abajo para que el snippet
 * sea autónomo; si otro snippet ya lo registró, este bloque no se duplica
 * (has_action).
 *
 * Configura el snippet para ejecutarse en toda carga ("run everywhere") para
 * que admin-ajax.php encuentre el handler; el formulario solo se pinta donde
 * se usa el shortcode.
 */

// ===== Handler AJAX: envía la cotización de vuelos por correo (wp_mail) =====
if (!has_action('wp_ajax_enviar_cotizacion_vuelo')) {

	add_action('wp_ajax_enviar_cotizacion_vuelo', 'cotizacion_vuelos');
	add_action('wp_ajax_nopriv_enviar_cotizacion_vuelo', 'cotizacion_vuelos');

	function cotizacion_vuelos() {

		// 1. Recoger y limpiar datos
		$tipo_viaje    = sanitize_text_field($_POST['tipo_viaje'] ?? '');
		$origen        = sanitize_text_field($_POST['origen'] ?? '');
		$destino       = sanitize_text_field($_POST['destino'] ?? '');
		$fecha_ida     = sanitize_text_field($_POST['fecha_ida'] ?? '');
		$fecha_vuelta  = sanitize_text_field($_POST['fecha_vuelta'] ?? '');
		$tramos        = sanitize_textarea_field($_POST['tramos'] ?? '');
		$adultos       = intval($_POST['adultos'] ?? 0);
		$ninos         = intval($_POST['ninos'] ?? 0);
		$infantes      = intval($_POST['infantes'] ?? 0);
		$equipaje      = sanitize_text_field($_POST['equipaje'] ?? '');
		$observaciones = sanitize_textarea_field($_POST['observaciones'] ?? '');
		$cliente       = sanitize_text_field($_POST['cliente'] ?? '');
		$celular       = sanitize_text_field($_POST['celular'] ?? '');
		$correo        = sanitize_email($_POST['correo'] ?? '');
		$pagina        = sanitize_text_field($_POST['pagina'] ?? '');
		$url           = esc_url_raw($_POST['url'] ?? '');

		// 2. Marca del sitio: se extrae de $url todo lo que va ANTES de ".com"
		//    Ej: https://www.tourshuancayo.com/reserva-vuelos -> "Tourshuancayo"
		$host = wp_parse_url($url, PHP_URL_HOST);
		$host = $host ? preg_replace('/^www\./i', '', $host) : '';

		if ($host !== '') {
			$pos   = stripos($host, '.com');
			$marca = $pos !== false ? substr($host, 0, $pos) : explode('.', $host)[0];
			$marca = ucfirst($marca);
		} else {
			$marca = '';
		}

		// Paleta en tonos azules
		$azul       = '#0d6efd';
		$azulFuerte = '#0a4bb5';
		$azulClaro  = '#dbe9ff';

		// Fila "Label: valor" para la tabla del correo
		$fila = function ($label, $valor) {
			if ($valor === '' || $valor === null) return '';

			return '<tr>' .
				'<td style="padding:6px 0;font-size:14px;font-weight:bold;color:#2b2b2b;vertical-align:top;">' . esc_html($label) . ':</td>' .
				'<td style="padding:6px 0;font-size:14px;text-align:right;vertical-align:top;word-break:break-word;">' .
					'<span style="color:#5a5a5a;">' . nl2br(esc_html($valor)) . '</span>' .
				'</td>' .
			'</tr>';
		};

		// Enlace de la página
		$filaUrl = '';
		if ($url !== '') {
			$filaUrl = '<tr>' .
				'<td style="padding:6px 0;font-size:14px;font-weight:bold;color:#2b2b2b;vertical-align:top;">Url:</td>' .
				'<td style="padding:6px 0;font-size:13px;text-align:right;vertical-align:top;word-break:break-all;">' .
					'<a href="' . esc_url($url) . '" style="color:' . $azul . ';text-decoration:none;">' . esc_html($url) . '</a>' .
				'</td>' .
			'</tr>';
		}

		// 3. Correo
		$destinatario = 'grupoeuroandino@hotmail.com';
		$asunto = 'Nueva cotización de Vuelos: ' . ($tipo_viaje !== '' ? $tipo_viaje : 'vuelo') . ' - ' . ($cliente !== '' ? $cliente : 'sin nombre');

		$cuerpo = '<!DOCTYPE html>' .
		'<html lang="es"><head><meta charset="UTF-8"><title>Nueva Cotización</title></head>' .
		'<body style="margin:0;padding:0;background:#f2f2f2;">' .
			'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f2f2f2;padding:28px 12px;">' .
				'<tr><td align="center">' .

					'<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" ' .
						'style="width:100%;max-width:600px;background:#ffffff;border-radius:14px;border:1px solid #e6e6e6;font-family:Arial,Helvetica,sans-serif;overflow:hidden;">' .

						// Cabecera
						'<tr><td style="background:' . $azul . ';padding:24px;text-align:center;">' .
							'<div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:' . $azulClaro . ';font-weight:bold;">Reserva de Vuelos</div>' .
							'<div style="font-size:20px;font-weight:bold;color:#ffffff;padding-top:6px;">Nueva Cotización solicitada</div>' .
						'</td></tr>' .

						// Cuerpo
						'<tr><td style="padding:22px 26px 6px;">' .
							'<p style="margin:0 0 14px;font-size:14px;color:#6f6f6f;line-height:1.5;">Se ha recibido una nueva solicitud de cotización de vuelos con estos datos:</p>' .

							'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' .
								$fila('Tipo de viaje', $tipo_viaje) .
								$fila('Origen', $origen) .
								$fila('Destino', $destino) .
								$fila('Fecha de ida', $fecha_ida) .
								$fila('Fecha de vuelta', $fecha_vuelta) .
								$fila('Tramos', $tramos) .
								$fila('Adultos', $adultos) .
								$fila('Niños', $ninos) .
								$fila('Infantes', $infantes) .
								$fila('Equipaje', $equipaje) .
								$fila('Observaciones', $observaciones) .
								$fila('Cliente', $cliente) .
								$fila('Celular / WhatsApp', $celular) .
								$fila('Correo Electrónico', $correo) .
								$fila('Página', $pagina) .
								$filaUrl .
							'</table>' .
						'</td></tr>' .

						// Pie con la marca del dominio
						'<tr><td style="padding:18px 26px 22px;">' .
							'<div style="border-top:1px solid #ededed;padding-top:14px;text-align:center;font-size:12px;color:#9a9a9a;line-height:1.6;">' .
								($marca !== ''
									? '<strong style="color:#4d4d4d;font-size:13px;letter-spacing:1px;text-transform:uppercase;">' . esc_html($marca) . '</strong><br>'
									: '') .
								'Cotización enviada desde ' .
								'<a href="' . esc_url($url) . '" style="color:' . $azulFuerte . ';text-decoration:none;">' . esc_html($host !== '' ? $host : $url) . '</a>' .
							'</div>' .
						'</td></tr>' .

					'</table>' .

				'</td></tr>' .
			'</table>' .
		'</body></html>';

		// 4. Cabeceras (HTML)
		$headers = array('Content-Type: text/html; charset=UTF-8');

		// Capturar errores de PHPMailer en el log
		add_action('wp_mail_failed', function ($error) {
			error_log('Error de wp_mail (cotización de vuelos): ' . $error->get_error_message());
		});

		// 5. Enviar
		$enviado = wp_mail($destinatario, $asunto, $cuerpo, $headers);

		echo $enviado ? 'exito' : 'error';

		wp_die(); // Obligatorio en AJAX de WordPress
	}
}

// ===== Formulario como shortcode: [reserva_vuelos] =====
function reserva_vuelos_formulario() {

// Opciones del select "Origen" (LISTA PENDIENTE: se llena aquí cuando llegue)
$vlo_origenes = [
	// 'Lima',
	// 'Huancayo',
];

// Opciones del select "Destino" (LISTA PENDIENTE: se llena aquí cuando llegue)
$vlo_destinos = [
	// 'Cusco',
	// 'Arequipa',
];

ob_start();
?>

<!-- CSS: solo Bootstrap (igual que transporte-turistico.php) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
<!-- Flatpickr: selector de fechas -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">

<style>
	/* Título y descripción de la página (centrados) */
	.vlo-cabecera { padding-bottom: 16px; text-align: center; }
	.vlo-titulo {
		font-size: 1.75rem;
		font-weight: 700;
		color: #2b2b2b;
		margin: 24px 0 .75rem;
	}
	.vlo-descripcion {
		font-size: .98rem;
		color: #4a4a4a;
		line-height: 1.7;
		margin: 0 0 .9rem;
	}
	.vlo-descripcion:last-child { margin-bottom: 0; }
	@media (max-width: 575px) {
		.vlo-titulo { font-size: 1.4rem; }
	}

	#reservaVuelosApp { margin-top: 20px; margin-bottom: 40px; }

	/* Campos */
	#reservaVuelosApp .campo label,
	#reservaVuelosApp .campo .campo-etiqueta {
		display: block;
		font-weight: 600;
		font-size: .9rem;
		/* El tema pone label{line-height:1}: se fija igual en los dos para que
		   las etiquetas midan lo mismo y los controles queden a la misma altura */
		line-height: 1;
		margin-bottom: 6px;
		color: #2b2b2b;
	}
	/* Asterisco de campo obligatorio */
	#reservaVuelosApp .campo label .obligatorio {
		color: #e21212;
		font-weight: 700;
		margin-left: 2px;
	}
	/* Espacio extra debajo de cada campo (además del gutter del row) */
	#reservaVuelosApp .campo { margin-bottom: .6rem; }
	#reservaVuelosApp .form-control,
	#reservaVuelosApp .form-select {
		border: 1px solid rgb(180, 180, 180);
		padding: 8px 12px;
	}
	#reservaVuelosApp .form-control.error,
	#reservaVuelosApp .form-select.error,
	#reservaVuelosApp .pasajeros-toggle.error {
		border-color: #e21212;
	}

	/* Radios de tipo de viaje */
	#reservaVuelosApp .tipo-viaje {
		display: flex;
		flex-wrap: wrap;
		gap: 8px 18px;
		padding: 2px 0 0;
	}
	#reservaVuelosApp .tipo-viaje .form-check {
		margin: 0;
	}
	#reservaVuelosApp .tipo-viaje .form-check-input { margin-top: .2em; }
	#reservaVuelosApp .tipo-viaje .form-check-label {
		font-weight: 500;
		font-size: .9rem;
		color: #2b2b2b;
	}

	/* Disparador del dropdown de pasajeros: un <button> con aspecto de select.
	   El tema pinta los botones de otro color (incluido el :hover): se fuerza
	   el mismo aspecto que los <select> */
	#reservaVuelosApp .pasajeros-toggle,
	#reservaVuelosApp .pasajeros-toggle:hover,
	#reservaVuelosApp .pasajeros-toggle:focus {
		background-color: #fff;
		color: #212529;
		border: 1px solid rgb(180, 180, 180);
		border-radius: .375rem;
		padding: 8px 12px;
		width: 100%;
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
		text-align: left;
		font-size: 1rem;
		line-height: 1.5;
	}
	#reservaVuelosApp .pasajeros-toggle.vacio { color: #6c757d; }
	#reservaVuelosApp .pasajeros-toggle.error { border-color: #e21212; }

	/* Menú flotante de pasajeros (como un select hacia abajo) */
	#reservaVuelosApp .pasajeros-menu {
		width: 100%;
		padding: 4px 0;
		box-shadow: 0 8px 24px rgba(0, 0, 0, .12);
	}
	#reservaVuelosApp .pasajeros-fila {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 10px;
		padding: 10px 14px;
	}
	#reservaVuelosApp .pasajeros-fila + .pasajeros-fila { border-top: 1px solid #ededed; }
	#reservaVuelosApp .pasajeros-dato { min-width: 0; }
	#reservaVuelosApp .pasajeros-nombre {
		font-size: .9rem;
		font-weight: 600;
		color: #2b2b2b;
	}
	#reservaVuelosApp .pasajeros-edad {
		font-size: .72rem;
		color: #8a8a8a;
		line-height: 1.3;
		margin-top: 2px;
	}
	#reservaVuelosApp .pasajeros-contador {
		display: flex;
		align-items: center;
		gap: 10px;
		flex-shrink: 0;
	}
	#reservaVuelosApp .contador-btn {
		width: 30px;
		height: 30px;
		border: 1px solid rgb(180, 180, 180);
		border-radius: 50%;
		background: #fff;
		color: #2b2b2b;
		font-size: 1.05rem;
		font-weight: 700;
		line-height: 1;
		display: flex;
		align-items: center;
		justify-content: center;
		padding: 0;
	}
	#reservaVuelosApp .contador-btn:hover { background: #f0f6ff; }
	#reservaVuelosApp .contador-btn:disabled { opacity: .35; cursor: not-allowed; }
	#reservaVuelosApp .contador-valor {
		min-width: 18px;
		text-align: center;
		font-size: .95rem;
		font-weight: 600;
		color: #2b2b2b;
	}

	/* Filas de tramos (multi-destino) */
	#reservaVuelosApp .tramo-fila {
		position: relative;
		padding-right: 34px;
		margin-bottom: .6rem;
	}
	#reservaVuelosApp .tramo-fila .tramo-numero {
		font-size: .75rem;
		font-weight: 700;
		color: #8a8a8a;
		text-transform: uppercase;
		letter-spacing: .5px;
		margin-bottom: 4px;
	}
	#reservaVuelosApp .tramo-quitar {
		position: absolute;
		right: 0;
		top: 26px;
		width: 28px;
		height: 28px;
		border: 1px solid rgb(180, 180, 180);
		border-radius: 50%;
		background: #fff;
		color: #b02a2a;
		font-size: .95rem;
		font-weight: 700;
		line-height: 1;
		display: flex;
		align-items: center;
		justify-content: center;
		padding: 0;
	}
	#reservaVuelosApp .tramo-quitar:hover { background: #fdecec; }

	/* Botón "Agregar tramo" */
	#reservaVuelosApp .btn-agregar-tramo {
		width: 100%;
		border: 1px dashed rgb(180, 180, 180);
		border-radius: 6px;
		background: #fff;
		color: #0d6efd;
		font-weight: 600;
		font-size: .9rem;
		padding: 10px;
	}
	#reservaVuelosApp .btn-agregar-tramo:hover { background: #f0f6ff; }

	/* Botón a todo el ancho (equivalente BS5 de .btn-block) */
	#reservaVuelosApp .btn-block { display: block; width: 100%; }

	/* Aviso de uso de datos, encima del botón enviar */
	#reservaVuelosApp .aviso-datos {
		font-size: .78rem;
		line-height: 1.5;
		color: #7a7a7a;
		margin: 0 0 10px;
	}

	/* Botón enviar (color naranja de la marca) */
	#reservaVuelosApp .btn-enviar {
		background: #ffa300;
		color: #fff;
		border: 0;
		border-radius: 6px;
		padding: 12px;
		font-weight: 700;
		letter-spacing: .5px;
		text-transform: uppercase;
	}
	#reservaVuelosApp .btn-enviar:hover { background: #e69500; color: #fff; }
	#reservaVuelosApp .btn-enviar:disabled { opacity: .6; }

	#reservaVuelosApp .msg-estado { font-size: .85rem; margin-top: 8px; text-align: center; }
	#reservaVuelosApp .msg-estado.ok { color: #10b916; }
	#reservaVuelosApp .msg-estado.error { color: #e21212; font-weight: 600; }

	/* Modal de avisos (campos obligatorios / agradecimiento) */
	#reservaVuelosApp .cotizacion-modal {
		position: fixed;
		inset: 0;
		background: rgba(0, 0, 0, .55);
		display: flex;
		align-items: center;
		justify-content: center;
		padding: 16px;
		z-index: 100000;
	}
	#reservaVuelosApp .cotizacion-modal.d-none { display: none; }
	#reservaVuelosApp .cotizacion-modal .modal-caja {
		background: #fff;
		border-radius: 12px;
		width: 100%;
		max-width: 460px;
		overflow: hidden;
		box-shadow: 0 18px 50px rgba(0, 0, 0, .35);
		animation: vuelosModalIn .25s ease;
	}
	@keyframes vuelosModalIn {
		from { opacity: 0; transform: translateY(14px) scale(.98); }
		to   { opacity: 1; transform: none; }
	}
	#reservaVuelosApp .cotizacion-modal .modal-cabecera {
		display: flex;
		align-items: center;
		gap: 10px;
		padding: 16px 20px 0;
		font-weight: 700;
		font-size: 1.1rem;
		color: #2b2b2b;
		background: none;
		border: 0 !important;
	}
	#reservaVuelosApp .cotizacion-modal .modal-cabecera .alerta-icono {
		font-size: 1.3rem;
		line-height: 1;
	}
	#reservaVuelosApp .cotizacion-modal .modal-cuerpo {
		padding: 18px 20px;
		font-size: .95rem;
		color: #4a4a4a;
		line-height: 1.5;
	}
	#reservaVuelosApp .cotizacion-modal .modal-cuerpo ul {
		margin: 8px 0 0;
		padding-left: 20px;
		color: #b02a2a;
	}
	#reservaVuelosApp .cotizacion-modal .modal-cuerpo ul li { margin-bottom: 2px; }
	#reservaVuelosApp .cotizacion-modal .modal-pie { padding: 0 20px 20px; }
	#reservaVuelosApp .cotizacion-modal .modal-btn {
		width: 100%;
		border: 0 !important;
		border-radius: 8px;
		padding: 12px;
		color: #fff;
		font-weight: 700;
		letter-spacing: .5px;
		text-transform: uppercase;
	}
	#reservaVuelosApp .cotizacion-modal .modal-btn.error { background: #dc3545; border: 0 !important; }
	#reservaVuelosApp .cotizacion-modal .modal-btn.error:hover { background: #b02a37; }
	#reservaVuelosApp .cotizacion-modal .modal-btn.ok { background: #10b916; border: 0 !important; }
	#reservaVuelosApp .cotizacion-modal .modal-btn.ok:hover { background: #0d9a12; }
	body.cotizacion-modal-abierto { overflow: hidden; }

</style>

<!-- Título y descripción de la página -->
<div class="container vlo-cabecera">
	<h2 class="vlo-titulo">Solicita tu Cotización</h2>
	<p class="vlo-descripcion">Respuesta rápida por WhatsApp o correo con tarifa según ruta, aerolíneas y fechas.</p>
</div>

<div class="container" id="reservaVuelosApp">
	<div class="row g-3 g-xl-4">

		<div class="col-12">
			<div class="row g-3">

				<!-- Tipo de viaje: Ida y vuelta | Solo ida | Multi-destino -->
				<div class="col-12 campo">
					<span class="campo-etiqueta">Tipo de viaje <span class="obligatorio">*</span></span>
					<div class="tipo-viaje">
						<div class="form-check">
							<input class="form-check-input" type="radio" name="tipoViaje" id="tipoIdaVuelta" value="Ida y vuelta" checked>
							<label class="form-check-label" for="tipoIdaVuelta">Ida y vuelta</label>
						</div>
						<div class="form-check">
							<input class="form-check-input" type="radio" name="tipoViaje" id="tipoSoloIda" value="Solo ida">
							<label class="form-check-label" for="tipoSoloIda">Solo ida</label>
						</div>
						<div class="form-check">
							<input class="form-check-input" type="radio" name="tipoViaje" id="tipoMulti" value="Multi-destino">
							<label class="form-check-label" for="tipoMulti">Multi-destino</label>
						</div>
					</div>
				</div>

				<!-- Origen | Destino | Ida | Vuelta | Pasajeros
				     (Origen y Destino ocultos en multi-destino, Vuelta oculta en solo ida) -->
				<div class="col-12 col-md-6 col-xl campo vuelo-campo" id="campoOrigen">
					<label for="origen">Origen <span class="obligatorio">*</span></label>
					<select id="origen" class="form-select">
						<option value="">Ciudad de origen</option>
						<?php foreach ($vlo_origenes as $vlo_origen): ?>
							<option value="<?= esc_attr($vlo_origen); ?>"><?= esc_html($vlo_origen); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-12 col-md-6 col-xl campo vuelo-campo" id="campoDestino">
					<label for="destino">Destino <span class="obligatorio">*</span></label>
					<select id="destino" class="form-select">
						<option value="">Ciudad de destino</option>
						<?php foreach ($vlo_destinos as $vlo_destino): ?>
							<option value="<?= esc_attr($vlo_destino); ?>"><?= esc_html($vlo_destino); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-12 col-md-6 col-xl campo vuelo-campo" id="campoIda">
					<label for="fechaIda">Ida <span class="obligatorio">*</span></label>
					<input type="text" id="fechaIda" class="form-control fecha-vuelo" placeholder="Elige tu fecha de ida" autocomplete="off" readonly>
				</div>
				<div class="col-12 col-md-6 col-xl campo vuelo-campo" id="campoVuelta">
					<label for="fechaVuelta">Vuelta <span class="obligatorio">*</span></label>
					<input type="text" id="fechaVuelta" class="form-control fecha-vuelo" placeholder="Elige tu fecha de vuelta" autocomplete="off" readonly>
				</div>
				<div class="col-12 col-md-6 col-xl campo" id="campoPasajeros">
					<span class="campo-etiqueta">Pasajeros <span class="obligatorio">*</span></span>
					<div class="dropdown">
						<button type="button" id="pasajerosBoton" class="pasajeros-toggle vacio" aria-haspopup="true" aria-expanded="false">¿Cuantos pasajeros?</button>
						<div class="dropdown-menu pasajeros-menu" id="pasajerosMenu">
							<div class="pasajeros-fila">
								<div class="pasajeros-dato">
									<div class="pasajeros-nombre">Adultos</div>
									<div class="pasajeros-edad">De 12 años a más</div>
								</div>
								<div class="pasajeros-contador">
									<button type="button" class="contador-btn" data-tipo="adultos" data-delta="-1" aria-label="Quitar un adulto">&minus;</button>
									<span class="contador-valor" id="contadorAdultos">1</span>
									<button type="button" class="contador-btn" data-tipo="adultos" data-delta="1" aria-label="Agregar un adulto">+</button>
								</div>
							</div>
							<div class="pasajeros-fila">
								<div class="pasajeros-dato">
									<div class="pasajeros-nombre">Niños</div>
									<div class="pasajeros-edad">De 2 a 11 años</div>
								</div>
								<div class="pasajeros-contador">
									<button type="button" class="contador-btn" data-tipo="ninos" data-delta="-1" aria-label="Quitar un niño">&minus;</button>
									<span class="contador-valor" id="contadorNinos">0</span>
									<button type="button" class="contador-btn" data-tipo="ninos" data-delta="1" aria-label="Agregar un niño">+</button>
								</div>
							</div>
							<div class="pasajeros-fila">
								<div class="pasajeros-dato">
									<div class="pasajeros-nombre">Infantes</div>
									<div class="pasajeros-edad">De 0 a 23 meses<br>(menores de 2 años)</div>
								</div>
								<div class="pasajeros-contador">
									<button type="button" class="contador-btn" data-tipo="infantes" data-delta="-1" aria-label="Quitar un infante">&minus;</button>
									<span class="contador-valor" id="contadorInfantes">0</span>
									<button type="button" class="contador-btn" data-tipo="infantes" data-delta="1" aria-label="Agregar un infante">+</button>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- Tramos del viaje multi-destino (3 filas por defecto + Agregar tramo) -->
				<div class="col-12 campo d-none" id="campoTramos">
					<span class="campo-etiqueta">Tramos del viaje <span class="obligatorio">*</span></span>
					<div id="tramosLista"></div>
					<button type="button" id="btnAgregarTramo" class="btn-agregar-tramo">Agregar tramo</button>
				</div>

				<!-- Equipaje -->
				<div class="col-12 col-md-6 campo">
					<label for="equipaje">Equipaje</label>
					<input type="text" id="equipaje" class="form-control" placeholder="Elige tu tipo de equipaje" autocomplete="off">
				</div>

				<!-- Observaciones -->
				<div class="col-12 campo">
					<label for="observaciones">Observaciones</label>
					<textarea id="observaciones" class="form-control" rows="3" placeholder="Indica detalles adicionales o requerimientos especiales (ej. asistencia en silla de ruedas, viaje con mascotas, equipaje deportivo, preferencia de asiento o si requieres factura / boleta de venta)."></textarea>
				</div>

				<!-- Cliente -->
				<div class="col-12 campo">
					<label for="cliente">Cliente <span class="obligatorio">*</span></label>
					<input type="text" id="cliente" class="form-control" placeholder="Nombre o empresa" autocomplete="off">
				</div>

				<!-- Celular | Correo electrónico -->
				<div class="col-12 col-sm-6 campo">
					<label for="celular">Celular / WhatsApp <span class="obligatorio">*</span></label>
					<input type="text" id="celular" class="form-control" inputmode="tel" autocomplete="off" placeholder="(+51) 999 888 777">
				</div>
				<div class="col-12 col-sm-6 campo">
					<label for="correo">Correo Electrónico</label>
					<input type="email" id="correo" class="form-control" autocomplete="off" placeholder="tunombre@correo.com">
				</div>

				<!-- Aviso de datos + Enviar -->
				<div class="col-12 col-md-6 d-none d-md-block"></div>
				<div class="col-12 col-md-6 campo">
					<p class="text-center aviso-datos">Al enviar aceptas el uso de tus datos únicamente para enviarte la cotización.</p>
					<button type="button" id="btnEnviar" class="btn-enviar btn-block">Enviar</button>
					<div class="msg-estado d-none" id="msgEstado"></div>
				</div>

			</div>
		</div>

	</div>

	<!-- Modal de avisos (campos obligatorios / agradecimiento) -->
	<div id="modalCotizacion" class="cotizacion-modal d-none" role="dialog" aria-modal="true" aria-hidden="true">
		<div class="modal-caja">
			<div class="modal-cabecera error" id="modalCotizacionCabecera">
				<span class="alerta-icono" id="modalCotizacionIcono">⚠️</span>
				<span id="modalCotizacionTitulo">Todos los campos son obligatorios</span>
			</div>
			<div class="modal-cuerpo" id="modalCotizacionCuerpo"></div>
			<div class="modal-pie">
				<button type="button" class="modal-btn error" id="modalCotizacionBoton">Entendido</button>
			</div>
		</div>
	</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>

<script>
(function () {
	// ===== Celular de WhatsApp según el dominio del servidor =====
	// Copiado tal cual de Extras/formularioContacto.html (el 51 de Perú va siempre delante)
	// OJO: todo va con ";" al final porque el tema/plugins pueden quitar los
	// saltos de línea al concatenar los <script> (sin ";" el JS se rompe).
	const PREFIJO_PAIS = '51';
	const CELULAR_POR_DOMINIO = {
		'grupoeuroandino.com': '947614293',
		'toursjauja.com': '956323084',
	};
	const CELULAR_POR_DEFECTO = '993183661';

	// Dominio sin "www." y en minúsculas (ej: toursjauja.com)
	const DOMINIO = window.location.hostname.toLowerCase().replace(/^www\./, '');
	const celularWhatsApp = PREFIJO_PAIS + (CELULAR_POR_DOMINIO[DOMINIO] || CELULAR_POR_DEFECTO);

	// Endpoint AJAX de WordPress (wp_mail se dispara en el handler enviar_cotizacion_vuelo)
	const AJAX_URL = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
	const DESTINO_CORREO = <?php echo wp_json_encode('grupoeuroandino@hotmail.com'); ?>;

	const $ = (id) => document.getElementById(id);

	const origen   = $('origen');
	const destino  = $('destino');
	const fechaIda   = $('fechaIda');
	const fechaVuelta = $('fechaVuelta');
	const equipaje   = $('equipaje');
	const observaciones = $('observaciones');
	const cliente = $('cliente');
	const celular = $('celular');
	const correo  = $('correo');
	const btn     = $('btnEnviar');
	const estado  = $('msgEstado');

	// ===== Modal de avisos =====
	const modal        = $('modalCotizacion');
	const modalCabeza  = $('modalCotizacionCabecera');
	const modalIcono   = $('modalCotizacionIcono');
	const modalTitulo  = $('modalCotizacionTitulo');
	const modalCuerpo  = $('modalCotizacionCuerpo');
	const modalBoton   = $('modalCotizacionBoton');

	// Abre el modal. tipo: 'error' (rojo) u 'ok' (verde)
	const abrirModal = (tipo, titulo, icono, cuerpoHtml, textoBoton) => {
		modalCabeza.classList.remove('error', 'ok');
		modalCabeza.classList.add(tipo === 'ok' ? 'ok' : 'error');

		modalBoton.classList.remove('error', 'ok');
		modalBoton.classList.add(tipo === 'ok' ? 'ok' : 'error');

		modalIcono.textContent = icono;
		modalTitulo.textContent = titulo;
		modalCuerpo.innerHTML = cuerpoHtml;
		modalBoton.textContent = textoBoton || 'Entendido';

		modal.classList.remove('d-none');
		modal.setAttribute('aria-hidden', 'false');
		document.body.classList.add('cotizacion-modal-abierto');

		modalBoton.focus();
	};

	const cerrarModal = () => {
		modal.classList.add('d-none');
		modal.setAttribute('aria-hidden', 'true');
		document.body.classList.remove('cotizacion-modal-abierto');
	};

	modalBoton.addEventListener('click', cerrarModal);
	// Clic fuera de la caja = cerrar
	modal.addEventListener('click', (e) => { if (e.target === modal) cerrarModal(); });
	// Escape = cerrar
	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && !modal.classList.contains('d-none')) cerrarModal();
	});

	// Aviso de campos obligatorios en modal
	const mostrarAlertaObligatorios = (nombres) => {
		abrirModal(
			'error',
			'Todos los campos son obligatorios',
			'⚠️',
			'<p style="margin:0;">Completa los siguientes campos para continuar:</p>' +
			'<ul>' + nombres.map((n) => '<li>' + n + '</li>').join('') + '</ul>',
			'Entendido'
		);
	};

	const marcarError = (campo, si) => campo.classList.toggle('error', !!si);
	const mensaje = (txt, ok) => {
		estado.textContent = txt;
		estado.classList.toggle('d-none', !txt);
		estado.classList.toggle('ok', !!ok);
		estado.classList.toggle('error', !ok);
	};

	// El celular acepta solo números, espacios y los símbolos + ( )
	celular.addEventListener('input', () => { celular.value = celular.value.replace(/[^0-9+()\s]/g, ''); });

	// ===== Tipo de viaje: muestra/oculta campos según el radio elegido =====
	const radiosTipo = Array.prototype.slice.call(document.querySelectorAll('input[name="tipoViaje"]'));
	const camposVuelo = ['campoOrigen', 'campoDestino', 'campoIda', 'campoVuelta'].map($);
	const campoTramos = $('campoTramos');

	const tipoActual = () => {
		const elegido = radiosTipo.find((r) => r.checked);
		return elegido ? elegido.value : 'Ida y vuelta';
	};

	const aplicarTipo = () => {
		const tipo = tipoActual();

		// Origen, Destino e Ida se usan en Ida y vuelta y Solo ida
		const viajeSimple = tipo !== 'Multi-destino';

		$('campoOrigen').classList.toggle('d-none', !viajeSimple);
		$('campoDestino').classList.toggle('d-none', !viajeSimple);
		$('campoIda').classList.toggle('d-none', !viajeSimple);

		// La Vuelta solo se muestra en Ida y vuelta
		$('campoVuelta').classList.toggle('d-none', tipo !== 'Ida y vuelta');

		// En multi-destino el campo de pasajeros queda solo en la fila: a todo el ancho
		$('campoPasajeros').classList.toggle('col-md-12', !viajeSimple);
		$('campoPasajeros').classList.toggle('col-xl-12', !viajeSimple);

		// Los tramos solo en Multi-destino
		campoTramos.classList.toggle('d-none', viajeSimple);

		if (!viajeSimple && tramosLista.children.length === 0) {
			// 3 filas de tramos por defecto
			agregarTramo(); agregarTramo(); agregarTramo();
		}
	};

	radiosTipo.forEach((radio) => radio.addEventListener('change', aplicarTipo));

	// ===== Fechas: flatpickr (dd/mm/aaaa) =====
	if (window.flatpickr) {
		flatpickr.localize({
			weekdays: { shorthand: ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'], longhand: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'] },
			months: { shorthand: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'], longhand: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'] }
		});
	}

	// Activa el calendario en un input de fecha recién creado
	const activarFecha = (input) => {
		if (window.flatpickr) {
			flatpickr(input, {
				dateFormat: 'd/m/Y',
				minDate: 'today',
				disableMobile: true,
				allowInput: false
			});
		}
	};

	activarFecha(fechaIda);
	activarFecha(fechaVuelta);

	// ===== Tramos (multi-destino): filas Origen | Destino | Fecha =====
	const tramosLista     = $('tramosLista');
	const btnAgregarTramo = $('btnAgregarTramo');

	// Crea una fila de tramo nueva (los selects se generan igual que los principales)
	const agregarTramo = () => {
		const numero = tramosLista.children.length + 1;

		const fila = document.createElement('div');
		fila.className = 'tramo-fila';
		fila.innerHTML =
			'<div class="tramo-numero">Tramo ' + numero + '</div>' +
			'<div class="row g-2">' +
				'<div class="col-12 col-md-4">' +
					'<select class="form-select tramo-origen">' +
						'<option value="">Ciudad de origen</option>' +
						Array.prototype.slice.call(origen.options).filter((o) => o.value !== '').map((o) => '<option value="' + o.value + '">' + o.textContent + '</option>').join('') +
					'</select>' +
				'</div>' +
				'<div class="col-12 col-md-4">' +
					'<select class="form-select tramo-destino">' +
						'<option value="">Ciudad de destino</option>' +
						Array.prototype.slice.call(destino.options).filter((o) => o.value !== '').map((o) => '<option value="' + o.value + '">' + o.textContent + '</option>').join('') +
					'</select>' +
				'</div>' +
				'<div class="col-12 col-md-4">' +
					'<input type="text" class="form-control fecha-vuelo tramo-fecha" placeholder="Elige tu fecha" autocomplete="off" readonly>' +
				'</div>' +
			'</div>' +
			'<button type="button" class="tramo-quitar" aria-label="Quitar tramo">&times;</button>';

		fila.querySelector('.tramo-quitar').addEventListener('click', () => {
			fila.remove();
			// Se renumeran los tramos que quedan
			Array.prototype.forEach.call(tramosLista.children, (hijo, i) => {
				hijo.querySelector('.tramo-numero').textContent = 'Tramo ' + (i + 1);
			});
		});

		tramosLista.appendChild(fila);
		activarFecha(fila.querySelector('.tramo-fecha'));
	};

	btnAgregarTramo.addEventListener('click', agregarTramo);

	// ===== Pasajeros: dropdown flotante con Adultos / Niños / Infantes =====
	const pasajerosBoton = $('pasajerosBoton');
	const pasajerosMenu  = $('pasajerosMenu');
	const pasajeros = { adultos: 1, ninos: 0, infantes: 0 };
	const NOMBRES_PASAJEROS = { adultos: 'Adulto', ninos: 'Niño', infantes: 'Infante' };

	const totalPasajeros = () => pasajeros.adultos + pasajeros.ninos + pasajeros.infantes;

	const pintarPasajeros = () => {
		$('contadorAdultos').textContent = pasajeros.adultos;
		$('contadorNinos').textContent = pasajeros.ninos;
		$('contadorInfantes').textContent = pasajeros.infantes;

		// Botón: placeholder cuando no hay nadie, resumen cuando hay
		if (totalPasajeros() === 0) {
			pasajerosBoton.textContent = '¿Cuantos pasajeros?';
			pasajerosBoton.classList.add('vacio');
		} else {
			pasajerosBoton.textContent = ['adultos', 'ninos', 'infantes']
				.filter((t) => pasajeros[t] > 0)
				.map((t) => pasajeros[t] + ' ' + NOMBRES_PASAJEROS[t] + (pasajeros[t] === 1 ? '' : 's'))
				.join(', ');
			pasajerosBoton.classList.remove('vacio');
		}

		// El botón de resta se desactiva al llegar a 0 (mínimo)
		pasajerosMenu.querySelectorAll('.contador-btn[data-delta="-1"]').forEach((boton) => {
			boton.disabled = pasajeros[boton.dataset.tipo] <= 0;
		});
	};

	const mostrarMenuPasajeros = (si) => {
		pasajerosMenu.classList.toggle('show', si);
		pasajerosBoton.setAttribute('aria-expanded', si ? 'true' : 'false');
	};

	pasajerosMenu.querySelectorAll('.contador-btn').forEach((boton) => {
		boton.addEventListener('click', () => {
			const tipo  = boton.dataset.tipo;
			const delta = parseInt(boton.dataset.delta);
			pasajeros[tipo] = Math.max(0, pasajeros[tipo] + delta);
			pintarPasajeros();
		});
	});

	pasajerosBoton.addEventListener('click', () => mostrarMenuPasajeros(!pasajerosMenu.classList.contains('show')));
	document.addEventListener('click', (e) => {
		if (!pasajerosMenu.contains(e.target) && !pasajerosBoton.contains(e.target)) mostrarMenuPasajeros(false);
	});
	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape') mostrarMenuPasajeros(false);
	});
	pintarPasajeros();

	// Al corregir un campo se le quita la marca roja
	const campos = [origen, destino, equipaje, observaciones, cliente, celular, correo];
	campos.forEach((campo) => {
		const limpiar = () => {
			campo.classList.remove('error');
			if (!campos.some((c) => c.classList.contains('error'))) mensaje('', true);
		};
		campo.addEventListener('input', limpiar);
		campo.addEventListener('change', limpiar);
	});

	// Todos los campos son obligatorios (según el tipo de viaje). Se revisan en
	// el orden en que aparecen y se devuelve la lista de los que faltan rellenar.
	const validar = () => {
		const tipo = tipoActual();
		const revisados = [];

		if (tipo !== 'Multi-destino') {
			revisados.push(
				{ campo: origen,   nombre: 'Origen',         ok: origen.value !== '' },
				{ campo: destino,  nombre: 'Destino',        ok: destino.value !== '' },
				{ campo: fechaIda, nombre: 'Fecha de ida',   ok: fechaIda.value.trim() !== '' }
			);
			if (tipo === 'Ida y vuelta') {
				revisados.push({ campo: fechaVuelta, nombre: 'Fecha de vuelta', ok: fechaVuelta.value.trim() !== '' });
			}
		} else {
			Array.prototype.forEach.call(tramosLista.children, (fila, i) => {
				const tOrigen = fila.querySelector('.tramo-origen');
				const tDestino = fila.querySelector('.tramo-destino');
				const tFecha = fila.querySelector('.tramo-fecha');
				revisados.push(
					{ campo: tOrigen,  nombre: 'Tramo ' + (i + 1) + ': Origen',  ok: tOrigen.value !== '' },
					{ campo: tDestino, nombre: 'Tramo ' + (i + 1) + ': Destino', ok: tDestino.value !== '' },
					{ campo: tFecha,   nombre: 'Tramo ' + (i + 1) + ': Fecha',   ok: tFecha.value.trim() !== '' }
				);
			});
		}

		revisados.push(
			{ campo: pasajerosBoton, nombre: 'Pasajeros', ok: totalPasajeros() >= 1 },
			{ campo: cliente,        nombre: 'Cliente',   ok: cliente.value.trim() !== '' },
			{ campo: celular,        nombre: 'Celular / WhatsApp', ok: celular.value.trim() !== '' }
		);

		revisados.forEach((r) => marcarError(r.campo, !r.ok));

		const faltantes = revisados.filter((r) => !r.ok);

		if (faltantes.length > 0) {
			const nombres = faltantes.map((r) => r.nombre);

			// Mensaje corto bajo el botón + modal de aviso
			mensaje('Faltan ' + nombres.length + ' campo(s) obligatorio(s)', false);
			if (faltantes[0].campo.focus) faltantes[0].campo.focus();
			mostrarAlertaObligatorios(nombres);

			return false;
		}

		return true;
	};

	// Reúne todos los datos del formulario
	const datos = () => {
		const tipo = tipoActual();

		// Tramos como líneas "Origen -> Destino (fecha)"
		const tramosLineas = Array.prototype.map.call(tramosLista.children, (fila) => {
			const tOrigen = fila.querySelector('.tramo-origen').value;
			const tDestino = fila.querySelector('.tramo-destino').value;
			const tFecha = fila.querySelector('.tramo-fecha').value.trim();
			return (tOrigen + ' -> ' + tDestino + (tFecha ? ' (' + tFecha + ')' : '')).trim();
		});

		return {
			tipo_viaje:    tipo,
			origen:        tipo !== 'Multi-destino' ? origen.value : '',
			destino:       tipo !== 'Multi-destino' ? destino.value : '',
			fecha_ida:     tipo !== 'Multi-destino' ? fechaIda.value.trim() : '',
			fecha_vuelta:  tipo === 'Ida y vuelta' ? fechaVuelta.value.trim() : '',
			tramos:        tipo === 'Multi-destino' ? tramosLineas.join('\n') : '',
			adultos:       pasajeros.adultos,
			ninos:         pasajeros.ninos,
			infantes:      pasajeros.infantes,
			equipaje:      equipaje.value.trim(),
			observaciones: observaciones.value.trim(),
			cliente:       cliente.value.trim(),
			celular:       celular.value.trim(),
			correo:        correo.value.trim(),
			pagina:        document.title.replace(/\s*[-–]\s*Grupo Euro Andino\s*$/, '').trim(),
			url:           window.location.href
		};
	};

	btn.addEventListener('click', () => {
		if (!validar()) return;

		const d = datos();

		// ===== 1. WhatsApp =====
		const lineas = [
			`Tipo de viaje: ${d.tipo_viaje}`,
			d.origen       ? `Origen: ${d.origen}` : '',
			d.destino      ? `Destino: ${d.destino}` : '',
			d.fecha_ida    ? `Ida: ${d.fecha_ida}` : '',
			d.fecha_vuelta ? `Vuelta: ${d.fecha_vuelta}` : '',
			d.tramos       ? `Tramos:\n${d.tramos}` : '',
			`Pasajeros: ${d.adultos} Adulto(s), ${d.ninos} Niño(s), ${d.infantes} Infante(s)`,
			d.equipaje     ? `Equipaje: ${d.equipaje}` : '',
			d.observaciones ? `Observaciones: ${d.observaciones}` : '',
			`Cliente: ${d.cliente}`,
			d.celular ? `Celular / WhatsApp: ${d.celular}` : '',
			d.correo  ? `Correo Electrónico: ${d.correo}` : ''
		].filter((linea) => linea !== '');

		const texto = `*Hola Grupo Euro Andino* Quisiera una cotización de *Reserva de Vuelos (${d.tipo_viaje})*\n` + lineas.join('\n');
		window.open(`https://wa.me/${celularWhatsApp}?text=${encodeURIComponent(texto)}`, '_blank');

		// ===== 2. Correo (wp_mail de WordPress vía admin-ajax.php) =====
		btn.disabled = true;
		mensaje('Enviando cotización...', true);

		const fd = new FormData();
		fd.append('action', 'enviar_cotizacion_vuelo');
		Object.keys(d).forEach((k) => fd.append(k, d[k]));

		fetch(AJAX_URL, { method: 'POST', body: fd })
			.then((res) => res.text())
			.then((resp) => {
				if (resp.trim() === 'exito') {
					mensaje('Cotización enviada a ' + DESTINO_CORREO, true);
					abrirModal(
						'ok',
						'¡Solicitud recibida con éxito!',
						'✅',
						'<p style="margin:0 0 12px;font-size:1.05rem;">Gracias por contactarnos. Hemos recibido los detalles de tu viaje y nuestro equipo de Grupo Euro Andino está preparando tu cotización. En breve nos comunicaremos contigo vía WhatsApp o correo electrónico.</p>' +
						'<p style="margin:0;">¿Necesitas atención urgente? Escríbenos directo al WhatsApp: ' +
							'<a href="https://wa.me/51947614293" target="_blank" rel="noopener" style="color:#10b916;font-weight:700;text-decoration:none;">(+51) 947614293</a>' +
						'</p>',
						'Cerrar'
					);
				} else {
					mensaje('No se pudo enviar el correo (revisa la config. de correo del sitio)', false);
				}
			})
			.catch(() => mensaje('No se pudo enviar el correo', false))
			.finally(() => { btn.disabled = false; });
	});

	aplicarTipo();
})();
</script>
<?php
return ob_get_clean();
}
add_shortcode('reserva_vuelos', 'reserva_vuelos_formulario');
