<?php
/**
 * Funciones de autenticación, sesiones endurecidas (HttpOnly/SameSite/Secure),
 * control de acceso por roles (Atleta/Coach/Admin), CSRF, XSS, Heartbeat y Logros.
 */

declare(strict_types=1);

// Zona horaria explícita para evitar desfases UTC en Railway (horarios de ausencia y vencimientos)
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'America/Mexico_City');

if (session_status() === PHP_SESSION_NONE) {
    $esHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    );
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../app/Services/PresenciaService.php';
require_once __DIR__ . '/../app/Services/NotificacionService.php';

/** Escapa texto para evitar inyección HTML / XSS */
function e(?string $valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Verifica si existe una sesión iniciada */
function estaAutenticado(): bool
{
    return isset($_SESSION['usuario']) && is_array($_SESSION['usuario']) && !empty($_SESSION['usuario']['id_usuario']);
}

/** Devuelve los datos del usuario en sesión o null */
function usuarioActual(): ?array
{
    return estaAutenticado() ? $_SESSION['usuario'] : null;
}

/** Verifica si el usuario actual es Coach (2) o Administrador (3) */
function esCoach(): bool
{
    $u = usuarioActual();
    return $u !== null && in_array((int)$u['id_rol'], [2, 3], true);
}

/** Verifica si el usuario actual es Administrador (3) */
function esAdmin(): bool
{
    $u = usuarioActual();
    return $u !== null && (int)$u['id_rol'] === 3;
}

/** Redirige a login.php si el usuario no ha iniciado sesión */
function requerirLogin(): void
{
    if (!estaAutenticado()) {
        setFlash('aviso', 'Debes iniciar sesión para acceder a este módulo.');
        header('Location: login.php');
        exit;
    }
    // Heartbeat de presencia en cada página autenticada (con throttle cada 60s)
    PresenciaService::actualizarActividad(obtenerConexion(), (int)$_SESSION['usuario']['id_usuario']);
}

/** Restringe el acceso exclusivamente al rol Administrador (id_rol = 3) */
function requerirAdmin(): void
{
    requerirLogin();
    if (!esAdmin()) {
        setFlash('error', 'Acceso denegado: este módulo es exclusivo para Administradores de Rudo\'s Gym.');
        header('Location: perfil.php');
        exit;
    }
}

/**
 * Control de autorización horizontal en el Chat:
 * - Un Atleta (rol 1) solo puede contactar a Coaches o Administradores (roles 2 y 3).
 * - Un Coach o Administrador (roles 2 y 3) puede contactar a cualquier usuario activo distinto a sí mismo.
 */
function puedeContactarUsuario(PDO $pdo, int $idRemitente, int $idRolRemitente, int $idDestinatario): bool
{
    if ($idDestinatario <= 0 || $idDestinatario === $idRemitente) {
        return false;
    }

    $stmt = $pdo->prepare('SELECT id_rol, estado_cuenta FROM usuarios WHERE id_usuario = ? LIMIT 1');
    $stmt->execute([$idDestinatario]);
    $dest = $stmt->fetch();

    if (!$dest || $dest['estado_cuenta'] === 'inactivo') {
        return false;
    }

    $rolDest = (int)$dest['id_rol'];
    if ($idRolRemitente === 1) {
        return in_array($rolDest, [2, 3], true);
    }

    return in_array($idRolRemitente, [2, 3], true);
}

/** Genera código QR único de socio */
function generarCodigoQrUsuario(int $idUsuario): string
{
    return 'RG-QR-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)) . '-' . $idUsuario;
}

/** Almacena un mensaje temporal (flash) en la sesión */
function setFlash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = [
        'tipo'    => $tipo,
        'mensaje' => $mensaje,
    ];
}

/** Renderiza y elimina el mensaje flash pendiente */
function mostrarFlash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $tipo = $flash['tipo'] ?? 'info';
    $clase = 'alerta-info';
    if ($tipo === 'exito') {
        $clase = 'alerta-exito';
    } elseif ($tipo === 'error') {
        $clase = 'alerta-error';
    } elseif ($tipo === 'aviso') {
        $clase = 'alerta-aviso';
    }

    return '<div class="alerta ' . $clase . '" role="alert">' . e($flash['mensaje']) . '</div>';
}

/** Genera o devuelve el token CSRF de la sesión */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

/** Valida el token CSRF enviado por POST */
function validarCsrf(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/** Campo oculto HTML con token CSRF */
function campoCsrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/** Clasifica un valor de IMC */
function clasificarIMC(float $imc): array
{
    if ($imc < 18.5) {
        return [
            'categoria'   => 'Bajo Peso',
            'descripcion' => 'Tu IMC indica bajo peso. Enfócate en superávit calórico saludable y entrenamiento de fuerza progresivo.',
            'clase'       => 'texto-dorado',
        ];
    }
    if ($imc < 25.0) {
        return [
            'categoria'   => 'Peso Normal',
            'descripcion' => 'Tu IMC indica que estás en un rango saludable. ¡Sigue entrenando con disciplina!',
            'clase'       => 'texto-verde',
        ];
    }
    if ($imc < 30.0) {
        return [
            'categoria'   => 'Sobrepeso',
            'descripcion' => 'Tu IMC está en rango de sobrepeso. En atletas puede deberse a masa muscular o requerir fase de definición.',
            'clase'       => 'texto-dorado',
        ];
    }
    return [
        'categoria'   => 'Obesidad',
        'descripcion' => 'Tu IMC sugiere priorizar recomposición corporal, déficit calórico controlado y entrenamiento guiado por tu coach.',
        'clase'       => 'texto-rojo',
    ];
}

/** Revisa criterios de gamificación y desbloquea logros automáticamente en usuario_logros */
function verificarDesbloqueoLogros(PDO $pdo, int $idUsuario): void
{
    $hoy = date('Y-m-d');

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM registros_entrenamiento WHERE id_usuario = ?');
    $stmt->execute([$idUsuario]);
    if ((int)$stmt->fetchColumn() >= 1) {
        desbloquearLogroPorNombre($pdo, $idUsuario, 'Primera Sesión', $hoy);
    }

    $stmt = $pdo->prepare('SELECT MAX(peso_usado_kg) FROM registros_entrenamiento WHERE id_usuario = ?');
    $stmt->execute([$idUsuario]);
    if ((float)$stmt->fetchColumn() >= 100.0) {
        desbloquearLogroPorNombre($pdo, $idUsuario, 'Centurión', $hoy);
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM medidas_corporales WHERE id_usuario = ?');
    $stmt->execute([$idUsuario]);
    if ((int)$stmt->fetchColumn() >= 10) {
        desbloquearLogroPorNombre($pdo, $idUsuario, 'Disciplinado', $hoy);
    }

    $stmt = $pdo->prepare('SELECT semanas_actuales, mejor_racha_semanas FROM rachas_asistencia WHERE id_usuario = ?');
    $stmt->execute([$idUsuario]);
    $racha = $stmt->fetch();
    if ($racha) {
        $maxSem = max((int)$racha['semanas_actuales'], (int)$racha['mejor_racha_semanas']);
        if ($maxSem >= 4) {
            desbloquearLogroPorNombre($pdo, $idUsuario, 'En Llamas', $hoy);
        }
        if ($maxSem >= 8) {
            desbloquearLogroPorNombre($pdo, $idUsuario, 'Constancia', $hoy);
        }
        if ($maxSem >= 52) {
            desbloquearLogroPorNombre($pdo, $idUsuario, 'Leyenda', $hoy);
        }
    }
}

function desbloquearLogroPorNombre(PDO $pdo, int $idUsuario, string $nombreLogro, string $fecha): void
{
    $stmt = $pdo->prepare('SELECT id_logro FROM logros_catalogo WHERE nombre_logro = ? LIMIT 1');
    $stmt->execute([$nombreLogro]);
    $idLogro = $stmt->fetchColumn();
    if ($idLogro) {
        $ins = $pdo->prepare('INSERT IGNORE INTO usuario_logros (id_usuario, id_logro, fecha_desbloqueo) VALUES (?, ?, ?)');
        $ins->execute([$idUsuario, (int)$idLogro, $fecha]);
    }
}
