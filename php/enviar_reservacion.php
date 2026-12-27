<?php

require_once __DIR__ . '/conexion_mail.php';

header('Content-Type: application/json; charset=utf-8');

function responder($ok, $mensaje, $codigo = 200)
{
    http_response_code($codigo);
    echo json_encode(['ok' => $ok, 'mensaje' => $mensaje]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', 405);
}

$nombre = trim($_POST['nombre'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$fecha = trim($_POST['fecha'] ?? '');
$tipoFoto = trim($_POST['tipoFoto'] ?? '');
$paquete = trim($_POST['paquete'] ?? '');
$fotosExtra = isset($_POST['fotosExtra']);
$comentarios = trim($_POST['comentarios'] ?? '');

if (
    $nombre === '' ||
    $correo === '' ||
    $telefono === '' ||
    $fecha === '' ||
    $tipoFoto === '' ||
    $paquete === ''
) {
    responder(false, 'Por favor, completa todos los campos obligatorios.', 400);
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    responder(false, 'El correo electrónico no es válido.', 400);
}

$precios = ['Basico' => 150, 'Estandar' => 250, 'Premium' => 450];
$nombres = ['Basico' => 'Básico', 'Estandar' => 'Estándar', 'Premium' => 'Premium'];
$monedas = ['Basico' => 'MXN', 'Estandar' => 'MXN', 'Premium' => 'MXN'];
$claves = [1 => 'Basico', 2 => 'Estandar', 3 => 'Premium'];

$ruta = dirname(__DIR__, 2) . '/datos_immersive/paquetes.json';
$guardados = is_file($ruta) ? json_decode(file_get_contents($ruta), true) : [];

foreach ($guardados ?: [] as $p) {
    $clave = $claves[$p['id']] ?? null;
    if ($clave) {
        $precios[$clave] = $p['precio'];
        $nombres[$clave] = $p['nombre'];
        $monedas[$clave] = $p['moneda'];
    }
}

if (!isset($precios[$paquete])) {
    responder(false, 'El paquete seleccionado no es válido.', 400);
}

$precioPaquete = $precios[$paquete];
$precioExtra = $fotosExtra ? 100 : 0;
$moneda = $monedas[$paquete];
$total = $moneda !== 'MXN' && $precioExtra
    ? "$$precioPaquete $moneda + $$precioExtra MXN"
    : '$' . ($precioPaquete + $precioExtra) . " $moneda";

$fechaObjeto = DateTime::createFromFormat('!Y-m-d', $fecha);

if (!$fechaObjeto || $fechaObjeto->format('Y-m-d') !== $fecha) {
    responder(false, 'La fecha seleccionada no es válida.', 400);
}

$hoy = new DateTime('today');

if ($fechaObjeto < $hoy) {
    responder(false, 'La fecha debe ser igual o posterior a hoy.', 400);
}

try {

    $mail = crearCorreo();

    $mail->addReplyTo($correo, $nombre);

    $mail->isHTML(true);
    $mail->Subject = 'Nueva solicitud de cotización - Immersive Lens';

    $mail->Body = "
        <h2>Nueva solicitud de cotización</h2>

        <h3>Datos del cliente</h3>

        <p><strong>Nombre:</strong> " . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . "</p>
        <p><strong>Correo:</strong> " . htmlspecialchars($correo, ENT_QUOTES, 'UTF-8') . "</p>
        <p><strong>Teléfono:</strong> " . htmlspecialchars($telefono, ENT_QUOTES, 'UTF-8') . "</p>

        <h3>Detalles de la sesión</h3>

        <p><strong>Fecha solicitada:</strong> " . htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') . "</p>
        <p><strong>Tipo de fotografía:</strong> " . htmlspecialchars($tipoFoto, ENT_QUOTES, 'UTF-8') . "</p>
        <p><strong>Paquete:</strong> " . htmlspecialchars($nombres[$paquete], ENT_QUOTES, 'UTF-8') . "</p>
        <p><strong>Fotografías adicionales:</strong> " . ($fotosExtra ? 'Sí' : 'No') . "</p>

        <h3>Resumen de precios</h3>

        <p><strong>Precio del paquete:</strong> $" . $precioPaquete . " " . $moneda . "</p>
        <p><strong>Adicionales:</strong> $" . $precioExtra . " MXN</p>
        <p><strong>Total estimado:</strong> " . $total . "</p>

        <h3>Comentarios del cliente</h3>

        <p>" . nl2br(htmlspecialchars($comentarios, ENT_QUOTES, 'UTF-8')) . "</p>
    ";

    $mail->AltBody =
        "Nueva solicitud de cotización\n\n" .
        "Nombre: $nombre\n" .
        "Correo: $correo\n" .
        "Teléfono: $telefono\n" .
        "Fecha: $fecha\n" .
        "Tipo de fotografía: $tipoFoto\n" .
        "Paquete: " . $nombres[$paquete] . "\n" .
        "Fotografías adicionales: " . ($fotosExtra ? 'Sí' : 'No') . "\n" .
        "Precio del paquete: $" . $precioPaquete . " " . $moneda . "\n" .
        "Adicionales: $" . $precioExtra . " MXN\n" .
        "Total: " . $total . "\n" .
        "Comentarios: $comentarios";

    $mail->send();

    responder(true, '¡Solicitud enviada correctamente! Gracias, ' . $nombre . '. Hemos recibido tu solicitud de cotización.');

} catch (Throwable $e) {

    error_log('Error al enviar cotización: ' . $e->getMessage());

    if (isset($mail)) {
        error_log('PHPMailer ErrorInfo: ' . $mail->ErrorInfo);
    }

    responder(false, 'No fue posible enviar tu solicitud. Inténtalo de nuevo más tarde.', 500);
}