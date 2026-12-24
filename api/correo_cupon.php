<?php
/* Envío del correo de notificación cuando se asigna un cupón a un cliente.
   Reutiliza la configuración SMTP de api/correo.php (el correo de gracias.php). */

function correoCuponVigenciaTexto($cupon){
	$tipo = (string)($cupon['tipo'] ?? '');
	if ($tipo === 'cumpleanos') {
		$antes = isset($cupon['dias_antes']) ? (int)$cupon['dias_antes'] : 15;
		$despues = isset($cupon['dias_despues']) ? (int)$cupon['dias_despues'] : 15;
		return 'Válido ' . $antes . ' días antes y ' . $despues . ' días después de tu cumpleaños.';
	}
	if ($tipo === 'bienvenida') {
		return 'Válido para tu primera compra (sin fecha límite).';
	}
	if ($tipo === 'fidelidad') {
		$min = (int)($cupon['min_compras'] ?? 0);
		return 'Válido para tu compra #' . $min . '.';
	}
	if (!empty($cupon['inicio']) && !empty($cupon['fin'])) {
		return 'Válido del ' . fechaCuponMail($cupon['inicio']) . ' al ' . fechaCuponMail($cupon['fin']) . '.';
	}
	if (!empty($cupon['inicio'])) return 'Válido desde el ' . fechaCuponMail($cupon['inicio']) . '.';
	if (!empty($cupon['fin'])) return 'Válido hasta el ' . fechaCuponMail($cupon['fin']) . '.';
	return 'Sin fecha límite definida.';
}

function fechaCuponMail($fecha){
	if (empty($fecha)) return '';
	$dt = date_create($fecha);
	return $dt ? $dt->format('d/m/Y') : '';
}

function correoCuponAsignadoHtml($nombreCliente, $cupon){
	$logo = 'https://grupoeuroandino.com/wp-content/uploads/2020/09/Grupo-Euro-Andino-2048x1795.png';
	$cliente = htmlspecialchars(trim((string)$nombreCliente), ENT_QUOTES, 'UTF-8');
	$codigo = htmlspecialchars((string)($cupon['codigo'] ?? ''), ENT_QUOTES, 'UTF-8');
	$vigencia = htmlspecialchars(correoCuponVigenciaTexto($cupon), ENT_QUOTES, 'UTF-8');

	$valor = (float)($cupon['valor_descuento'] ?? 0);
	if (($cupon['tipo_descuento'] ?? '') === 'porcentaje') {
		$descuento = rtrim(rtrim(number_format($valor, 2, '.', ''), '0'), '.') . '%';
	} else {
		$descuento = 'S/ ' . number_format($valor, 2);
	}
	$descuento = htmlspecialchars($descuento, ENT_QUOTES, 'UTF-8');
	$saludo = $cliente !== '' ? ('Hola, ' . $cliente . ':') : 'Hola:';

	$html = '<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tu cupón de Grupo Euro Andino</title>
<style>
	body { margin:0; padding:0; background:#f4f6f9; font-family: Arial, Helvetica, sans-serif; color:#1f2937; }
	.cupon-wrapper { width:100%; background:#f4f6f9; padding:24px 12px; box-sizing:border-box; }
	.cupon-card { max-width:560px; margin:0 auto; background:#ffffff; border-radius:14px; overflow:hidden; box-shadow:0 6px 24px rgba(0,0,0,.08); }
	.cupon-header { padding:24px; text-align:center; border-bottom:1px solid #e5e7eb; }
	.cupon-header img { width:150px; max-width:80%; height:auto; }
	.cupon-body { padding:24px 28px; }
	.cupon-body h1 { font-size:20px; line-height:1.3; margin:0 0 12px; color:#0f172a; }
	.cupon-body p { font-size:14px; line-height:1.6; margin:0 0 12px; }
	.cupon-descuento { display:inline-block; background:#e8f7ef; color:#067647; font-weight:bold; border-radius:8px; padding:6px 12px; margin:0; font-size:16px; }
	.cupon-clave { text-align:center; border:2px dashed #0d6efd; background:#f0f6ff; border-radius:10px; padding:14px; margin:16px 0; }
	.cupon-clave .label { font-size:12px; color:#475569; text-transform:uppercase; letter-spacing:.06em; margin-bottom:6px; }
	.cupon-clave .codigo { font-size:24px; font-weight:bold; letter-spacing:.08em; color:#0b3b8c; }
	.cupon-centro { text-align:center; margin:0 0 12px; font-size:14px; line-height:1.6; }
	.cupon-btn-wrap { text-align:center; padding:8px 0 4px; }
	.cupon-btn { display:inline-block; background:#0d6efd; color:#ffffff !important; text-decoration:none; padding:10px 18px; border-radius:8px; font-size:14px; font-weight:bold; }
	.cupon-footer { padding:18px 28px; background:#f8fafc; border-top:1px solid #e5e7eb; font-size:12px; color:#64748b; }
</style>
</head>
<body>
<div class="cupon-wrapper">
	<div class="cupon-card">
		<div class="cupon-header">
			<img src="' . $logo . '" alt="Grupo Euro Andino">
		</div>
		<div class="cupon-body">
			<h1>' . $saludo . '</h1>
			<p>Se te ha asignado un cupón en <strong>Grupo Euro Andino S.A.C.</strong>.</p>
			<div class="cupon-clave">
				<div class="label">Código de cupón</div>
				<div class="codigo">' . $codigo . '</div>
			</div>
			<div class="cupon-centro"><strong>Vigencia:</strong> ' . $vigencia . '</div>
			<div class="cupon-centro"><span class="cupon-descuento">Descuento: ' . $descuento . '</span></div>
			<p>Ingresa este código en el carrito al finalizar tu reserva para aplicar el descuento. No es acumulable con otras promociones o descuentos y es de uso único según las condiciones del cupón.</p>
			<div class="cupon-btn-wrap">
				<a class="cupon-btn" href="https://grupoeuroandino.com/full-days-en-peru/" target="_blank">Reserve ahora</a>
			</div>
		</div>
		<div class="cupon-footer">
			Este es un mensaje automático de Grupo Euro Andino S.A.C. Por favor no respondas a este correo.
		</div>
	</div>
</div>
</body>
</html>';

	return $html;
}

function correoCuponConfigSmtp(){
	$config = [
		'host' => 'grupoeuroandino.com',
		'username' => 'ventas@grupoeuroandino.com',
		'password' => 'PONER_CLAVE',
		'port' => 465,
		'secure' => 'SMTPS',
		'from' => 'ventas@grupoeuroandino.com',
		'from_name' => 'Grupo Euro Andino',
		'cc' => 'grupoeuroandino@hotmail.com',
	];

	$archivo = __DIR__ . '/correo.php';
	if (is_file($archivo) && is_readable($archivo)) {
		$fuente = file_get_contents($archivo);
		if ($fuente !== false) {
			if (preg_match('/\$mail->Host\s*=\s*([\'"])(.*?)\1\s*;/', $fuente, $m) && $m[2] !== '') $config['host'] = $m[2];
			if (preg_match('/\$mail->Username\s*=\s*([\'"])(.*?)\1\s*;/', $fuente, $m) && $m[2] !== '') $config['username'] = $m[2];
			if (preg_match('/\$mail->Password\s*=\s*([\'"])(.*?)\1\s*;/', $fuente, $m) && $m[2] !== '') $config['password'] = $m[2];
			if (preg_match('/\$mail->Port\s*=\s*(\d+)\s*;/', $fuente, $m)) $config['port'] = (int)$m[1];
			if (preg_match('/\$mail->SMTPSecure\s*=\s*[^;]*ENCRYPTION_(SMTPS|STARTTLS)/', $fuente, $m)) $config['secure'] = strtoupper($m[1]);
			if (preg_match('/\$mail->setFrom\(\s*([\'"])(.*?)\1\s*,\s*([\'"])(.*?)\3\s*\)\s*;/', $fuente, $m)) {
				$config['from'] = $m[2];
				$config['from_name'] = $m[4];
			}
			if (preg_match('/\$mail->addCC\(\s*([\'"])(.*?)\1\s*\)\s*;/', $fuente, $m) && $m[2] !== '') $config['cc'] = $m[2];
		}
	}

	return $config;
}

function enviarCorreoCuponAsignado($db, $correoDestino, $nombreCliente, $cupon){
	$correoDestino = trim((string)$correoDestino);
	if ($correoDestino === '' || !filter_var($correoDestino, FILTER_VALIDATE_EMAIL)) {
		return false;
	}

	$html = correoCuponAsignadoHtml($nombreCliente, $cupon);
	$asunto = 'Tu cupón ' . $cupon['codigo'] . ' te espera en Grupo Euro Andino';

	$baseMailer = __DIR__ . '/PHPMailer/src/';
	if (!is_file($baseMailer . 'Exception.php') || !is_file($baseMailer . 'PHPMailer.php') || !is_file($baseMailer . 'SMTP.php')) {
		return false;
	}
	if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
		require_once $baseMailer . 'Exception.php';
		require_once $baseMailer . 'PHPMailer.php';
		require_once $baseMailer . 'SMTP.php';
	}

	$config = correoCuponConfigSmtp();

	try {
		$mail = new \PHPMailer\PHPMailer\PHPMailer(true);
		$mail->SMTPDebug = 0;
		$mail->isSMTP();
		$mail->Host = $config['host'];
		$mail->SMTPAuth = true;
		$mail->Username = $config['username'];
		$mail->Password = $config['password'];
		$mail->SMTPSecure = $config['secure'] === 'STARTTLS'
			? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS
			: \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
		$mail->Port = $config['port'];
		$mail->setFrom($config['from'], $config['from_name']);
		$mail->addAddress($correoDestino);
		if ($config['cc'] !== '') $mail->addCC($config['cc']);
		$mail->isHTML(true);
		$mail->Subject = $asunto;
		$mail->Body = $html;
		$mail->CharSet = 'UTF-8';
		$mail->AltBody = 'Hola, se te asignó el cupón ' . $cupon['codigo'] . '. Ingresa el código en el carrito para aplicar tu descuento.';
		$mail->send();
		return true;
	} catch (\Exception $e) {
		error_log('correo_cupon: ' . $mail->ErrorInfo);
		return false;
	}
}
