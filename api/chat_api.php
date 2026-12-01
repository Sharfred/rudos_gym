<?php
declare(strict_types=1);

/**
 * API JSON Asíncrona para el Chat en Vivo (fetch / polling inteligente):
 * - GET  ?con=ID&ultimo_id=N : devuelve mensajes nuevos, estado de lectura y presencia en vivo.
 * - POST accion=enviar_mensaje : guarda mensaje humano y dispara away message con cooldown.
 * - POST accion=accion_rapida  : ejecuta botón rápido híbrido (rutina, suscripcion, urgente, esperar).
 */

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');

if (!estaAutenticado()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sesión no autenticada.']);
    exit;
}

$pdo = obtenerConexion();
$uActual = usuarioActual();
$idUsuario = (int)$uActual['id_usuario'];
$idRolUsuario = (int)$uActual['id_rol'];
PresenciaService::actualizarActividad($pdo, $idUsuario);

/** Helper para formatear mensajes para JSON seguro */
function formatearMensajesJson(array $filas, int $idUsuario): array
{
    $out = [];
    foreach ($filas as $m) {
        $out[] = [
            'id_mensaje'        => (int)$m['id_mensaje'],
            'es_mio'            => ((int)$m['id_remitente'] === $idUsuario),
            'remitente_nombre'  => $m['remitente_nombre'],
            'contenido_mensaje' => $m['contenido_mensaje'],
            'tipo_mensaje'      => $m['tipo_mensaje'] ?? 'humano',
            'prioridad'         => $m['prioridad'] ?? 'normal',
            'leido'             => (bool)$m['leido'],
            'fecha_fmt'         => date('d/m/Y H:i', strtotime($m['fecha_envio'])),
        ];
    }
    return $out;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $idContacto = filter_var($_GET['con'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $ultimoId   = filter_var($_GET['ultimo_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;

    if ($idContacto <= 0) {
        echo json_encode(['ok' => true, 'mensajes' => [], 'no_leidos_total' => 0]);
        exit;
    }

    if (!puedeContactarUsuario($pdo, $idUsuario, $idRolUsuario, $idContacto)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'No tienes permiso para consultar esta conversación.']);
        exit;
    }

    // Marcar como leídos los mensajes entrantes en esta conversación
    $pdo->prepare('UPDATE mensajes_chat SET leido = 1 WHERE id_remitente = ? AND id_destinatario = ? AND leido = 0')
        ->execute([$idContacto, $idUsuario]);

    // Traer mensajes posteriores a ultimo_id
    $stmt = $pdo->prepare(
        'SELECT m.id_mensaje, m.id_remitente, m.contenido_mensaje, m.tipo_mensaje, m.prioridad, m.leido, m.fecha_envio,
                u.nombre_completo AS remitente_nombre
         FROM mensajes_chat m
         INNER JOIN usuarios u ON m.id_remitente = u.id_usuario
         WHERE m.id_mensaje > ?
           AND ((m.id_remitente = ? AND m.id_destinatario = ?) OR (m.id_remitente = ? AND m.id_destinatario = ?))
         ORDER BY m.id_mensaje ASC'
    );
    $stmt->execute([$ultimoId, $idUsuario, $idContacto, $idContacto, $idUsuario]);
    $nuevos = formatearMensajesJson($stmt->fetchAll(), $idUsuario);

    // IDs de mis mensajes ya leídos por el destinatario (para actualizar doble check ✓✓)
    $stmtLeidos = $pdo->prepare(
        'SELECT id_mensaje FROM mensajes_chat
         WHERE id_remitente = ? AND id_destinatario = ? AND leido = 1
         ORDER BY id_mensaje DESC LIMIT 20'
    );
    $stmtLeidos->execute([$idUsuario, $idContacto]);
    $leidosIds = array_map('intval', $stmtLeidos->fetchAll(PDO::FETCH_COLUMN));

    // Presencia actual del contacto
    $stmtCon = $pdo->prepare('SELECT id_usuario, estado_disponibilidad, ultima_actividad FROM usuarios WHERE id_usuario = ? LIMIT 1');
    $stmtCon->execute([$idContacto]);
    $rowCon = $stmtCon->fetch();
    $estadoCon = $rowCon
        ? PresenciaService::evaluarEstadoContacto($rowCon, PresenciaService::obtenerConfigAusencia($pdo, $idContacto))
        : null;

    echo json_encode([
        'ok'              => true,
        'mensajes'        => $nuevos,
        'leidos_ids'      => $leidosIds,
        'presencia'       => $estadoCon,
        'no_leidos_total' => NotificacionService::contarMensajesNoLeidos($pdo, $idUsuario),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim($_POST['accion'] ?? '');
    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido. Recarga la página.']);
        exit;
    }

    $idDest   = filter_var($_POST['id_destinatario'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $ultimoId = filter_var($_POST['ultimo_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;

    if ($idDest <= 0 || !puedeContactarUsuario($pdo, $idUsuario, $idRolUsuario, $idDest)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Destinatario no autorizado para tu rol.']);
        exit;
    }

    $autoDisparado = false;

    if ($accion === 'enviar_mensaje') {
        $contenido = trim($_POST['contenido_mensaje'] ?? '');
        if ($contenido === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Escribe un mensaje antes de enviar.']);
            exit;
        }

        $pdo->prepare(
            'INSERT INTO mensajes_chat (id_remitente, id_destinatario, contenido_mensaje, tipo_mensaje, prioridad, leido)
             VALUES (?, ?, ?, "humano", "normal", 0)'
        )->execute([$idUsuario, $idDest, $contenido]);

        // Evaluar presencia y disparar mensaje de ausencia con cooldown si aplica
        $idAuto = PresenciaService::procesarRespuestaAutomaticaAusencia($pdo, $idUsuario, $idDest);
        $autoDisparado = ($idAuto !== null);
    } elseif ($accion === 'accion_rapida') {
        $opcion = trim($_POST['opcion'] ?? '');
        if (!in_array($opcion, ['rutina', 'suscripcion', 'urgente', 'esperar'], true)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Opción rápida no válida.']);
            exit;
        }
        PresenciaService::ejecutarOpcionRapida($pdo, $idUsuario, $idDest, $opcion);
    } else {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Acción no reconocida.']);
        exit;
    }

    // Devolver todos los mensajes nuevos creados después de ultimoId
    $stmt = $pdo->prepare(
        'SELECT m.id_mensaje, m.id_remitente, m.contenido_mensaje, m.tipo_mensaje, m.prioridad, m.leido, m.fecha_envio,
                u.nombre_completo AS remitente_nombre
         FROM mensajes_chat m
         INNER JOIN usuarios u ON m.id_remitente = u.id_usuario
         WHERE m.id_mensaje > ?
           AND ((m.id_remitente = ? AND m.id_destinatario = ?) OR (m.id_remitente = ? AND m.id_destinatario = ?))
         ORDER BY m.id_mensaje ASC'
    );
    $stmt->execute([$ultimoId, $idUsuario, $idDest, $idDest, $idUsuario]);
    $nuevos = formatearMensajesJson($stmt->fetchAll(), $idUsuario);

    echo json_encode([
        'ok'                      => true,
        'mensajes'                => $nuevos,
        'mostrar_botones_rapidos' => $autoDisparado,
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
