<?php
/**
 * Conexión segura a MySQL mediante PDO (Consultas Preparadas).
 * Compatible automáticamente con:
 *   1. Railway (variables MYSQL_URL o MYSQLHOST/MYSQLPORT/MYSQLDATABASE/MYSQLUSER/MYSQLPASSWORD)
 *   2. Entorno local XAMPP (127.0.0.1, puerto 3306, BD rudos_gym, usuario root)
 */

declare(strict_types=1);

function obtenerConexion(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = '127.0.0.1';
    $port = '3306';
    $db   = 'rudos_gym';
    $user = 'root';
    $pass = '';

    $mysqlUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL');

    if ($mysqlUrl) {
        $partes = parse_url($mysqlUrl);
        if ($partes !== false) {
            $host = $partes['host'] ?? $host;
            $port = isset($partes['port']) ? (string)$partes['port'] : $port;
            $db   = isset($partes['path']) ? ltrim($partes['path'], '/') : $db;
            $user = $partes['user'] ?? $user;
            $pass = $partes['pass'] ?? $pass;
        }
    } else {
        $host = getenv('MYSQLHOST') ?: (getenv('DB_HOST') ?: $host);
        $port = getenv('MYSQLPORT') ?: (getenv('DB_PORT') ?: $port);
        $db   = getenv('MYSQLDATABASE') ?: (getenv('DB_NAME') ?: $db);
        $user = getenv('MYSQLUSER') ?: (getenv('DB_USER') ?: $user);
        $envPass = getenv('MYSQLPASSWORD');
        if ($envPass === false) {
            $envPass = getenv('DB_PASS');
        }
        if ($envPass !== false) {
            $pass = $envPass;
        }
    }

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $opciones);
        return $pdo;
    } catch (PDOException $e) {
        error_log("Error de conexión a MySQL en Rudo's Gym: " . $e->getMessage());
        http_response_code(503);
        die(
            '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Error de Conexión - Rudo\'s Gym</title>' .
            '<link rel="stylesheet" href="css/styles.css"></head><body><main class="auth-pagina"><section class="contenedor">' .
            '<article class="panel-info"><h1 class="texto-rojo">Base de datos no disponible</h1>' .
            '<p>No se pudo establecer conexión con el servidor MySQL. Verifica que el servicio MySQL esté iniciado ' .
            'y que la base de datos <strong>rudos_gym</strong> haya sido importada desde <code>database/rudos_gym.sql</code>.</p>' .
            '<p><a href="index.php"><button type="button">REINTENTAR</button></a></p></article></section></main></body></html>'
        );
    }
}
