<?php
/**
 * Router para el servidor de desarrollo de PHP:
 *   php -S localhost:8000 router.php
 * Bloquea las carpetas internas (en Apache lo hacen los .htaccess).
 */
$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (preg_match('#^/(data|includes)(/|$)#', $ruta) || preg_match('#^/uploads/.*\.php#i', $ruta) || basename($ruta) === 'router.php') {
    http_response_code(403);
    exit('Prohibido');
}
// /admin → /admin/ (como hace Apache). Sin la barra, los enlaces relativos
// del panel (login.php, admin.css...) apuntarían a la raíz.
$archivo = __DIR__ . $ruta;
if (is_dir($archivo) && !str_ends_with($ruta, '/')) {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . $ruta . '/' . ($query !== '' ? '?' . $query : ''), true, 301);
    exit;
}

// Si el archivo no existe, 404 (el servidor de PHP mostraría la landing en su lugar).
if ($ruta !== '/' && !file_exists($archivo)) {
    http_response_code(404);
    exit('Página no encontrada');
}

return false; // que el servidor sirva el archivo normalmente
