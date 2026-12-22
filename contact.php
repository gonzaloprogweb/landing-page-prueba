<?php
/**
 * Recibe el formulario de contacto de la landing y lo guarda en la tabla
 * messages. Los mensajes se leen desde el panel (admin/ → Mensajes).
 */
require_once __DIR__ . '/includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

function responder(bool $ok, string $mensaje, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode(['ok' => $ok, 'message' => $mensaje], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', 405);
}

$nombre  = trim($_POST['nombre'] ?? '');
$email   = trim($_POST['email'] ?? '');
$tipo    = trim($_POST['tipo'] ?? '');
$mensaje = trim($_POST['mensaje'] ?? '');

// Si un bot rellena el campo oculto, fingimos que todo fue bien y no guardamos nada.
if (($_POST['web'] ?? '') !== '') {
    responder(true, settings()['contact_thanks'] ?? 'Gracias.');
}

if ($nombre === '' || $mensaje === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responder(false, 'Revisa los campos marcados.', 422);
}
if (mb_strlen($nombre) > 120 || mb_strlen($email) > 200 || mb_strlen($tipo) > 100 || mb_strlen($mensaje) > 5000) {
    responder(false, 'El mensaje es demasiado largo.', 422);
}

db()->prepare('INSERT INTO messages (name, email, type, message) VALUES (?, ?, ?, ?)')
    ->execute([$nombre, $email, $tipo, $mensaje]);

responder(true, settings()['contact_thanks'] ?? 'Gracias.');
