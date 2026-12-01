<?php
/**
 * Router seguro para el servidor PHP en Railway (php -S 0.0.0.0:$PORT router.php).
 * - Bloquea acceso directo por URL a carpetas privadas (config, includes, app, database, cron, docs, .git).
 * - Impide ejecutar archivos PHP dentro de uploads/.
 * - Permite servir archivos estáticos (CSS, JS, imágenes, comprobantes) y enruta "/" hacia index.php.
 */

declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uriLimpia = ltrim($uri, '/');

// 1. Bloquear rutas y carpetas internas sensibles
$bloqueados = [
    '#^(config|includes|app|database|cron|docs|\.git)(/|$)#i',
    '#^uploads/.*\.(php|phtml|phar)$#i',
    '#^\.#',
    '#\.(sql|md|toml|env|htaccess)$#i',
];

foreach ($bloqueados as $patron) {
    if (preg_match($patron, $uriLimpia)) {
        http_response_code(403);
        echo '403 Forbidden';
        return true;
    }
}

// 2. Ruta raíz -> index.php
if ($uriLimpia === '' || $uriLimpia === '/') {
    require __DIR__ . '/index.php';
    return true;
}

// 3. Servir archivos existentes (estáticos o scripts PHP permitidos)
$rutaArchivo = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $uriLimpia);
if (is_file($rutaArchivo)) {
    return false;
}

// 4. 404 para rutas inexistentes
http_response_code(404);
echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>404 - Rudo\'s Gym</title><link rel="stylesheet" href="css/styles.css"></head>'
    . '<body><main class="auth-pagina"><section class="contenedor"><article class="panel-info">'
    . '<h1>404 — Página no encontrada</h1><p>La ruta solicitada no existe en Rudo\'s Gym.</p>'
    . '<p><a href="index.php"><button type="button">VOLVER AL INICIO</button></a></p>'
    . '</article></section></main></body></html>';
return true;
