<?php
declare(strict_types=1);

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'America/Mexico_City');

/**
 * Cron Job de Producción para Railway / Servidores Linux/Windows:
 * Revisa diariamente las suscripciones vencidas o próximas a vencer (<= 7 días)
 * y genera notificaciones automáticas sin duplicados.
 *
 * Uso en Railway Cron Service:
 *   Comando: php cron/revisar_vencimientos.php
 *   Schedule: 0 8 * * *  (todos los días a las 8:00 AM)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse desde línea de comandos (CLI / Cron).');
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../app/Services/NotificacionService.php';

try {
    $pdo = obtenerConexion();
    $creadas = NotificacionService::revisarVencimientosSuscripciones($pdo);
    echo '[' . date('Y-m-d H:i:s') . "] Cron Rudo's Gym completado. Notificaciones generadas: {$creadas}" . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] Error en cron: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
