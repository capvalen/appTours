<?php
/**
 * actualizar_datos.php
 * ------------------------------------------------------------------
 * Actualiza los datos personales del usuario (solo proveedor local).
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/conexion.php';

if (empty($_SESSION['cuenta_id'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php');
    exit;
}

function volverConErrorDatos(string $mensaje, array $old = []): void
{
    $_SESSION['datos_personales_error'] = $mensaje;
    $_SESSION['datos_personales_old'] = $old;
    $_SESSION['datos_personales_editar'] = true;
    header('Location: ../dashboard.php');
    exit;
}

$cuentaId         = (int) $_SESSION['cuenta_id'];
$nombres          = trim($_POST['nombres'] ?? '');
$apellidos        = trim($_POST['apellidos'] ?? '');
$dniEnviado       = trim($_POST['dni'] ?? '');
$fechaNacimiento  = trim($_POST['fecha_nacimiento'] ?? '');
$paisNacionalidad = trim($_POST['pais_nacionalidad'] ?? '');

$old = [
    'nombres'           => $nombres,
    'apellidos'         => $apellidos,
    'dni'               => $dniEnviado,
    'fecha_nacimiento'  => $fechaNacimiento,
    'pais_nacionalidad' => $paisNacionalidad,
];

if ($nombres === '' || $apellidos === '') {
    volverConErrorDatos('Nombres y apellidos son obligatorios.', $old);
}
if (mb_strlen($nombres) > 100 || mb_strlen($apellidos) > 100) {
    volverConErrorDatos('Nombres y apellidos no pueden superar los 100 caracteres.', $old);
}
if ($dniEnviado !== '' && mb_strlen($dniEnviado) > 20) {
    volverConErrorDatos('El DNI no puede superar los 20 caracteres.', $old);
}
if ($paisNacionalidad !== '' && mb_strlen($paisNacionalidad) > 100) {
    volverConErrorDatos('El país o nacionalidad no puede superar los 100 caracteres.', $old);
}
if ($fechaNacimiento !== '') {
    $fecha = DateTime::createFromFormat('Y-m-d', $fechaNacimiento);
    if (!$fecha || $fecha->format('Y-m-d') !== $fechaNacimiento) {
        volverConErrorDatos('La fecha de nacimiento no es válida.', $old);
    }
}

try {
    $stmt = $db->prepare('SELECT proveedor, dni FROM cuentas WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $cuentaId]);
    $cuenta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cuenta) {
        header('Location: ../login.php');
        exit;
    }

    if ($cuenta['proveedor'] !== 'local') {
        volverConErrorDatos('Tus datos provienen de tu cuenta de Google y no se pueden editar aquí.', $old);
    }

    $dniActual    = trim((string) ($cuenta['dni'] ?? ''));
    $dniBloqueado = $dniActual !== '' && mb_strlen($dniActual) > 8;

    if ($dniBloqueado) {
        if ($dniEnviado !== '' && $dniEnviado !== $dniActual) {
            volverConErrorDatos('El DNI ya está registrado y no se puede modificar.', $old);
        }
        $dniFinal = $dniActual;
    } else {
        $dniFinal = $dniEnviado !== '' ? $dniEnviado : null;
    }

    $upd = $db->prepare(
        'UPDATE cuentas
         SET nombres = :nombres,
             apellidos = :apellidos,
             dni = :dni,
             fecha_nacimiento = :fecha_nacimiento,
             pais_nacionalidad = :pais_nacionalidad
         WHERE id = :id AND proveedor = "local"'
    );
    $upd->execute([
        ':nombres'           => $nombres,
        ':apellidos'         => $apellidos,
        ':dni'               => $dniFinal,
        ':fecha_nacimiento'  => $fechaNacimiento !== '' ? $fechaNacimiento : null,
        ':pais_nacionalidad' => $paisNacionalidad !== '' ? $paisNacionalidad : null,
        ':id'                => $cuentaId,
    ]);

    $_SESSION['cuenta_nombres']   = $nombres;
    $_SESSION['cuenta_apellidos'] = $apellidos;
    $_SESSION['datos_personales_ok'] = 'Datos actualizados correctamente.';
    unset($_SESSION['datos_personales_error'], $_SESSION['datos_personales_old'], $_SESSION['datos_personales_editar']);

    header('Location: ../dashboard.php');
    exit;

} catch (PDOException $e) {
    volverConErrorDatos('No se pudieron actualizar tus datos. Inténtalo de nuevo.', $old);
}
