<?php
require_once __DIR__ . '/db.php';

const UPLOAD_DIR = __DIR__ . '/../uploads';
const UPLOAD_MAX_BYTES = 3 * 1024 * 1024; // 3 MB
const UPLOAD_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

/** Escapa texto para imprimirlo en HTML. */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

/* ---------------- Sesión, login y CSRF ---------------- */

function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_name('landing_admin');
        session_start();
    }
}

function usuario_actual(): ?string
{
    iniciar_sesion();
    return $_SESSION['user'] ?? null;
}

function exigir_login(): void
{
    if (!usuario_actual()) {
        header('Location: login.php');
        exit;
    }
}

function csrf_token(): string
{
    iniciar_sesion();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verificar_csrf(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Token de seguridad no válido. Vuelve atrás y recarga la página.');
    }
}

function flash(?string $msg = null, string $tipo = 'ok'): ?array
{
    iniciar_sesion();
    if ($msg !== null) {
        $_SESSION['flash'] = [$tipo, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------------- Imágenes ---------------- */

/**
 * Guarda una imagen subida y devuelve la ruta relativa (uploads/xxx.jpg).
 * Devuelve null si no se subió nada. Lanza excepción si el archivo no es válido.
 */
function guardar_imagen(string $campo): ?string
{
    $f = $_FILES[$campo] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo subir la imagen (código ' . $f['error'] . ').');
    }
    if ($f['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('La imagen supera los 3 MB.');
    }
    // Comprobamos el tipo real del archivo, no la extensión que manda el navegador.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(UPLOAD_TYPES[$mime])) {
        throw new RuntimeException('Formato no permitido. Usa JPG, PNG, WebP o GIF.');
    }
    $nombre = bin2hex(random_bytes(10)) . '.' . UPLOAD_TYPES[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $nombre)) {
        throw new RuntimeException('No se pudo guardar la imagen en el servidor.');
    }
    return 'uploads/' . $nombre;
}

function borrar_imagen(?string $ruta): void
{
    if ($ruta && str_starts_with($ruta, 'uploads/')) {
        $archivo = UPLOAD_DIR . '/' . basename($ruta);
        if (is_file($archivo)) {
            unlink($archivo);
        }
    }
}

/* ---------------- Iconos SVG de los proyectos ---------------- */

const ICONS = [
    'shop'     => '<path d="M20 40h80l-8 50H28z" /><path d="M40 40a20 20 0 0 1 40 0" fill="none" stroke="#fff" stroke-width="7"/>',
    'calendar' => '<rect x="18" y="26" width="84" height="66" rx="10"/><rect x="18" y="26" width="84" height="18" rx="6" opacity=".6"/><g fill="currentColor"><rect x="32" y="54" width="14" height="12" rx="3"/><rect x="54" y="54" width="14" height="12" rx="3"/><rect x="76" y="54" width="14" height="12" rx="3"/><rect x="32" y="72" width="14" height="12" rx="3"/></g>',
    'music'    => '<path d="M48 30l46-10v52" fill="none" stroke="#fff" stroke-width="7"/><path d="M48 30v54" fill="none" stroke="#fff" stroke-width="7"/><circle cx="38" cy="84" r="12"/><circle cx="84" cy="72" r="12"/>',
    'building' => '<rect x="24" y="30" width="40" height="64" rx="4"/><rect x="64" y="50" width="32" height="44" rx="4" opacity=".7"/><g fill="currentColor"><rect x="32" y="40" width="9" height="9"/><rect x="47" y="40" width="9" height="9"/><rect x="32" y="56" width="9" height="9"/><rect x="47" y="56" width="9" height="9"/><rect x="32" y="72" width="9" height="9"/><rect x="47" y="72" width="9" height="9"/></g>',
    'chart'    => '<rect x="22" y="60" width="16" height="32" rx="3"/><rect x="46" y="44" width="16" height="48" rx="3"/><rect x="70" y="28" width="16" height="64" rx="3"/><path d="M20 46l26-16 22 10 32-20" fill="none" stroke="#fff" stroke-width="5" opacity=".8"/>',
    'bike'     => '<circle cx="34" cy="72" r="18" fill="none" stroke="#fff" stroke-width="6"/><circle cx="88" cy="72" r="18" fill="none" stroke="#fff" stroke-width="6"/><path d="M34 72l18-30h26l10 30M52 42l14 30h-32" fill="none" stroke="#fff" stroke-width="6" stroke-linejoin="round"/>',
];

const ICON_LABELS = [
    'shop' => 'Tienda', 'calendar' => 'Calendario', 'music' => 'Música',
    'building' => 'Edificio', 'chart' => 'Gráfico', 'bike' => 'Bicicleta',
];
