<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requerirLogin();

$pdo = obtenerConexion();
$paginaActiva = 'chat';
$usuario = usuarioActual();
$idUsuario = (int)$usuario['id_usuario'];
$soyCoach = esCoach();
$errores = [];

// Contactos disponibles según rol con información de presencia y no leídos
if ($soyCoach) {
    $stmtContactos = $pdo->prepare(
        'SELECT u.id_usuario, u.nombre_completo, u.biografia, u.estado_cuenta,
                u.estado_disponibilidad, u.ultima_actividad,
                (SELECT COUNT(*) FROM mensajes_chat mc WHERE mc.id_remitente = u.id_usuario AND mc.id_destinatario = ? AND mc.leido = 0) AS no_leidos,
                (SELECT COUNT(*) FROM mensajes_chat mc WHERE mc.id_remitente = u.id_usuario AND mc.id_destinatario = ? AND mc.prioridad = "urgente" AND mc.leido = 0) AS urgentes
         FROM usuarios u
         WHERE u.id_rol = 1
         ORDER BY urgentes DESC, no_leidos DESC, u.nombre_completo ASC'
    );
    $stmtContactos->execute([$idUsuario, $idUsuario]);
    $contactos = $stmtContactos->fetchAll();
} else {
    $stmtContactos = $pdo->prepare(
        'SELECT u.id_usuario, u.nombre_completo, u.biografia, u.estado_cuenta,
                u.estado_disponibilidad, u.ultima_actividad,
                (SELECT COUNT(*) FROM mensajes_chat mc WHERE mc.id_remitente = u.id_usuario AND mc.id_destinatario = ? AND mc.leido = 0) AS no_leidos,
                0 AS urgentes
         FROM usuarios u
         WHERE u.id_rol IN (2, 3)
         ORDER BY u.id_rol ASC, u.id_usuario ASC'
    );
    $stmtContactos->execute([$idUsuario]);
    $contactos = $stmtContactos->fetchAll();
}

// Enriquecer cada contacto con su estado de presencia evaluado
foreach ($contactos as &$conItem) {
    $cfgCon = PresenciaService::obtenerConfigAusencia($pdo, (int)$conItem['id_usuario']);
    $conItem['presencia'] = PresenciaService::evaluarEstadoContacto($conItem, $cfgCon);
    $conItem['config_ausencia'] = $cfgCon;
}
unset($conItem);

// Seleccionar conversación activa mediante GET (?con=ID)
$idContactoActivo = filter_var($_GET['con'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$contactoActivo = null;

foreach ($contactos as $c) {
    if ((int)$c['id_usuario'] === $idContactoActivo) {
        $contactoActivo = $c;
        break;
    }
}
if (!$contactoActivo && !empty($contactos)) {
    $coachAsignado = (int)($usuario['id_coach_asignado'] ?? 0);
    foreach ($contactos as $c) {
        if ((int)$c['id_usuario'] === $coachAsignado) {
            $contactoActivo = $c;
            break;
        }
    }
    if (!$contactoActivo) {
        $contactoActivo = $contactos[0];
    }
    $idContactoActivo = (int)$contactoActivo['id_usuario'];
}

// Procesar acciones POST (fallback clásico + configuración ausencia + panel coach)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad inválido.';
    } elseif ($accion === 'enviar_mensaje') {
        $idDest  = filter_var($_POST['id_destinatario'] ?? 0, FILTER_VALIDATE_INT);
        $mensaje = trim($_POST['contenido_mensaje'] ?? '');

        if ($idDest === false || !puedeContactarUsuario($pdo, $idUsuario, (int)$usuario['id_rol'], $idDest)) {
            $errores[] = 'No tienes permiso para enviar mensajes a ese destinatario.';
        }
        if ($mensaje === '') {
            $errores[] = 'Escribe un mensaje antes de enviar.';
        }

        if (empty($errores)) {
            $pdo->prepare(
                'INSERT INTO mensajes_chat (id_remitente, id_destinatario, contenido_mensaje, tipo_mensaje, prioridad, leido)
                 VALUES (?, ?, ?, "humano", "normal", 0)'
            )->execute([$idUsuario, $idDest, $mensaje]);

            // Disparar mensaje automático de ausencia si aplica (con cooldown)
            PresenciaService::procesarRespuestaAutomaticaAusencia($pdo, $idUsuario, $idDest);

            header('Location: chat.php?con=' . $idDest . '#chat-mensajes-lista');
            exit;
        }
    } elseif ($accion === 'accion_rapida') {
        $idDest = filter_var($_POST['id_destinatario'] ?? 0, FILTER_VALIDATE_INT);
        $opcion = trim($_POST['opcion'] ?? '');
        if ($idDest !== false && puedeContactarUsuario($pdo, $idUsuario, (int)$usuario['id_rol'], $idDest) && in_array($opcion, ['rutina', 'suscripcion', 'urgente', 'esperar'], true)) {
            PresenciaService::ejecutarOpcionRapida($pdo, $idUsuario, $idDest, $opcion);
            header('Location: chat.php?con=' . $idDest . '#chat-mensajes-lista');
            exit;
        }
        $errores[] = 'Acción rápida o destinatario no autorizado.';
    } elseif ($accion === 'guardar_ausencia') {
        $disp     = trim($_POST['estado_disponibilidad'] ?? 'disponible');
        $activa   = isset($_POST['ausencia_activa']);
        $msgAus   = trim($_POST['mensaje_ausencia'] ?? '');
        $hInicio  = trim($_POST['hora_inicio'] ?? '07:00') . ':00';
        $hFin     = trim($_POST['hora_fin'] ?? '21:00') . ':00';
        $cooldown = filter_var($_POST['cooldown_minutos'] ?? 240, FILTER_VALIDATE_INT) ?: 240;

        if ($msgAus === '' || mb_strlen($msgAus) < 10) {
            $errores[] = 'El mensaje programado de ausencia debe tener al menos 10 caracteres.';
        } else {
            PresenciaService::guardarConfigAusencia(
                $pdo, $idUsuario, $disp, $activa, $msgAus,
                substr($hInicio, 0, 8), substr($hFin, 0, 8), (int)$cooldown
            );
            setFlash('exito', '✓ Tu estado de disponibilidad y mensaje programado de ausencia fueron guardados.');
            header('Location: chat.php?con=' . $idContactoActivo . '#config-ausencia');
            exit;
        }
    } elseif ($accion === 'asignar_rutina') {
        if (!$soyCoach) {
            setFlash('error', 'Acceso denegado: solo los coaches pueden asignar rutinas.');
            header('Location: chat.php');
            exit;
        }

        $idCliente   = filter_var($_POST['id_cliente'] ?? 0, FILTER_VALIDATE_INT);
        $nombreRut   = trim($_POST['nombre_rutina'] ?? '');
        $dificultad  = trim($_POST['dificultad_rutina'] ?? 'intermedia');
        $descripcion = trim($_POST['ejercicios_rutina'] ?? '');

        if ($idCliente === false || $idCliente <= 0) {
            $errores[] = 'Selecciona un cliente válido.';
        }
        if ($nombreRut === '' || mb_strlen($nombreRut) < 3) {
            $errores[] = 'Ingresa un nombre válido para la rutina.';
        }
        if (!in_array($dificultad, ['principiante', 'intermedia', 'avanzada'], true)) {
            $errores[] = 'Selecciona una dificultad válida.';
        }
        if ($descripcion === '' || mb_strlen($descripcion) < 10) {
            $errores[] = 'Describe los ejercicios, series y repeticiones (mínimo 10 caracteres).';
        }

        if (empty($errores)) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE rutinas SET activa = 0 WHERE id_usuario_cliente = ?')->execute([$idCliente]);
                $pdo->prepare(
                    'INSERT INTO rutinas (id_usuario_cliente, id_usuario_coach, nombre_rutina, nivel_dificultad, descripcion_general, fecha_asignacion, activa)
                     VALUES (?, ?, ?, ?, ?, CURDATE(), 1)'
                )->execute([$idCliente, $idUsuario, $nombreRut, $dificultad, $descripcion]);

                $aviso = '📋 Nueva rutina asignada: "' . $nombreRut . '" (' . strtoupper($dificultad) . '). ' . $descripcion;
                $pdo->prepare(
                    'INSERT INTO mensajes_chat (id_remitente, id_destinatario, contenido_mensaje, tipo_mensaje, prioridad, leido)
                     VALUES (?, ?, ?, "humano", "normal", 0)'
                )->execute([$idUsuario, $idCliente, $aviso]);

                $pdo->commit();
                setFlash('exito', '✓ Rutina "' . $nombreRut . '" asignada correctamente y notificada en el chat.');
                header('Location: chat.php?con=' . $idCliente . '#asignar-rutina');
                exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errores[] = 'No fue posible asignar la rutina.';
            }
        }
    } elseif ($accion === 'enviar_comentario') {
        if (!$soyCoach) {
            setFlash('error', 'Acceso denegado: solo los coaches pueden publicar comentarios.');
            header('Location: chat.php');
            exit;
        }

        $idCliente  = filter_var($_POST['id_cliente'] ?? 0, FILTER_VALIDATE_INT);
        $area       = trim($_POST['area_comentario'] ?? '');
        $comentario = trim($_POST['texto_comentario'] ?? '');

        if ($idCliente === false || $idCliente <= 0) {
            $errores[] = 'Selecciona un cliente válido.';
        }
        if (!in_array($area, ['medidas', 'rendimiento', 'asistencia', 'general'], true)) {
            $errores[] = 'Selecciona un área de evaluación válida.';
        }
        if ($comentario === '' || mb_strlen($comentario) < 5) {
            $errores[] = 'Escribe tu retroalimentación (mínimo 5 caracteres).';
        }

        if (empty($errores)) {
            $pdo->prepare(
                'INSERT INTO comentarios_progreso (id_coach, id_cliente, area_evaluada, comentario, fecha_comentario)
                 VALUES (?, ?, ?, ?, CURDATE())'
            )->execute([$idUsuario, $idCliente, $area, $comentario]);
            setFlash('exito', 'Comentario de progreso publicado correctamente.');
            header('Location: chat.php?con=' . $idCliente . '#comentarios-recientes');
            exit;
        }
    } elseif ($accion === 'eliminar_comentario') {
        if ($soyCoach) {
            $idCom = filter_var($_POST['id_comentario'] ?? 0, FILTER_VALIDATE_INT);
            if ($idCom !== false && $idCom > 0) {
                $pdo->prepare('DELETE FROM comentarios_progreso WHERE id_comentario = ? AND id_coach = ?')
                    ->execute([$idCom, $idUsuario]);
                setFlash('exito', 'Comentario eliminado correctamente.');
                header('Location: chat.php?con=' . $idContactoActivo . '#comentarios-recientes');
                exit;
            }
        }
    }
}

// Marcar mensajes recibidos en la conversación activa como leídos
if ($idContactoActivo > 0) {
    $pdo->prepare('UPDATE mensajes_chat SET leido = 1 WHERE id_remitente = ? AND id_destinatario = ? AND leido = 0')
        ->execute([$idContactoActivo, $idUsuario]);
}

// READ: Mensajes de la conversación seleccionada
$mensajes = [];
$ultimoMensajeId = 0;
if ($idContactoActivo > 0) {
    $stmtMsg = $pdo->prepare(
        'SELECT m.id_mensaje, m.id_remitente, m.contenido_mensaje, m.tipo_mensaje, m.prioridad, m.leido, m.fecha_envio,
                u.nombre_completo AS remitente_nombre
         FROM mensajes_chat m
         INNER JOIN usuarios u ON m.id_remitente = u.id_usuario
         WHERE (m.id_remitente = ? AND m.id_destinatario = ?)
            OR (m.id_remitente = ? AND m.id_destinatario = ?)
         ORDER BY m.fecha_envio ASC, m.id_mensaje ASC'
    );
    $stmtMsg->execute([$idUsuario, $idContactoActivo, $idContactoActivo, $idUsuario]);
    $mensajes = $stmtMsg->fetchAll();
    if (!empty($mensajes)) {
        $ultimoMensajeId = (int)$mensajes[count($mensajes) - 1]['id_mensaje'];
    }
}

// Mi propia configuración de disponibilidad / ausencia
$stmtMiDisp = $pdo->prepare('SELECT estado_disponibilidad FROM usuarios WHERE id_usuario = ? LIMIT 1');
$stmtMiDisp->execute([$idUsuario]);
$miDisponibilidad = (string)($stmtMiDisp->fetchColumn() ?: 'disponible');
$miConfigAusencia = PresenciaService::obtenerConfigAusencia($pdo, $idUsuario);

// Mostrar barra de botones rápidos híbridos cuando el contacto está inactivo/ausente (y soy atleta escribiendo a un coach)
$contactoEstaInactivo = ($contactoActivo && !empty($contactoActivo['presencia']['inactivo']));
$mostrarQuickReplies = (!$soyCoach && $contactoEstaInactivo);

// READ: Datos exclusivos del Panel del Coach
$clientesPanel = [];
if ($soyCoach) {
    $clientesPanel = $pdo->query(
        'SELECT u.id_usuario, u.nombre_completo,
                (SELECT p.nombre_plan FROM suscripciones s INNER JOIN planes_suscripcion p ON s.id_plan = p.id_plan WHERE s.id_usuario = u.id_usuario ORDER BY s.fecha_vencimiento DESC LIMIT 1) AS plan_actual,
                (SELECT m.peso_kg FROM medidas_corporales m WHERE m.id_usuario = u.id_usuario ORDER BY m.fecha_registro DESC, m.id_medida DESC LIMIT 1) AS ultimo_peso,
                (SELECT m.imc_calculado FROM medidas_corporales m WHERE m.id_usuario = u.id_usuario ORDER BY m.fecha_registro DESC, m.id_medida DESC LIMIT 1) AS ultimo_imc,
                (SELECT r.semanas_actuales FROM rachas_asistencia r WHERE r.id_usuario = u.id_usuario LIMIT 1) AS racha_semanas,
                (SELECT MAX(re.fecha_sesion) FROM registros_entrenamiento re WHERE re.id_usuario = u.id_usuario) AS ultima_sesion
         FROM usuarios u
         WHERE u.id_rol = 1
         ORDER BY u.nombre_completo ASC'
    )->fetchAll();
}

// READ: Comentarios de progreso (filtrados por rol)
if ($soyCoach) {
    $stmtCom = $pdo->prepare(
        'SELECT cp.*, coach.nombre_completo AS nombre_coach, cli.nombre_completo AS nombre_cliente
         FROM comentarios_progreso cp
         INNER JOIN usuarios coach ON cp.id_coach = coach.id_usuario
         INNER JOIN usuarios cli ON cp.id_cliente = cli.id_usuario
         WHERE cp.id_coach = ?
         ORDER BY cp.fecha_comentario DESC, cp.id_comentario DESC LIMIT 10'
    );
    $stmtCom->execute([$idUsuario]);
} else {
    $stmtCom = $pdo->prepare(
        'SELECT cp.*, coach.nombre_completo AS nombre_coach, cli.nombre_completo AS nombre_cliente
         FROM comentarios_progreso cp
         INNER JOIN usuarios coach ON cp.id_coach = coach.id_usuario
         INNER JOIN usuarios cli ON cp.id_cliente = cli.id_usuario
         WHERE cp.id_cliente = ?
         ORDER BY cp.fecha_comentario DESC, cp.id_comentario DESC LIMIT 10'
    );
    $stmtCom->execute([$idUsuario]);
}
$comentariosRecientes = $stmtCom->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rudo's Gym - Chat Coach-Cliente</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main>
        <section class="seccion contenedor">
            <header>
                <h1>Chat Coach-Cliente en Tiempo Real</h1>
                <p>Mensajería asíncrona con estado de presencia, aviso automático de ausencia (cooldown) y acciones rápidas.</p>
                <hr>
            </header>

            <?= mostrarFlash() ?>
            <?php if (!empty($errores)): ?>
                <div class="alerta alerta-error">
                    <?php foreach ($errores as $err): ?>
                        <p><?= e($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="grid-chat">
                <!-- Columna de Conversaciones con Estado de Presencia -->
                <aside>
                    <h2><?= $soyCoach ? 'Mis Clientes' : 'Coaches Disponibles' ?></h2>
                    <?php foreach ($contactos as $c):
                        $activo = ((int)$c['id_usuario'] === $idContactoActivo);
                        $pres = $c['presencia'];
                    ?>
                        <a href="chat.php?con=<?= (int)$c['id_usuario'] ?>" class="conversacion-link">
                            <div class="conversacion-item <?= $activo ? 'conversacion-activa' : '' ?>">
                                <div class="conv-fila-top">
                                    <h2>
                                        <span class="punto-presencia <?= e($pres['clase']) ?>" title="<?= e($pres['etiqueta']) ?>"></span>
                                        <?= e($c['nombre_completo']) ?>
                                    </h2>
                                    <?php if ((int)$c['urgentes'] > 0): ?>
                                        <span class="badge badge-vencido">🚨 URGENTE</span>
                                    <?php elseif ((int)$c['no_leidos'] > 0): ?>
                                        <span class="nav-badge"><?= (int)$c['no_leidos'] ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="texto-pequeno"><?= e($pres['etiqueta']) ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </aside>

                <!-- Ventana de Chat Asíncrona -->
                <article class="chat-contenedor sin-margen-arriba"
                         id="chat-app"
                         data-contacto-id="<?= $idContactoActivo ?>"
                         data-ultimo-id="<?= $ultimoMensajeId ?>"
                         data-csrf="<?= e(csrfToken()) ?>">
                    <header class="chat-cabecera">
                        <div class="conv-fila-top">
                            <div>
                                <h2 id="chat-titulo-coach"><?= e($contactoActivo['nombre_completo'] ?? 'Sin conversación') ?></h2>
                                <p class="texto-pequeno texto-gris" id="chat-subtitulo-coach">
                                    <?php if ($contactoActivo): ?>
                                        <span class="punto-presencia <?= e($contactoActivo['presencia']['clase']) ?>" id="chat-presencia-punto"></span>
                                        <span id="chat-presencia-texto"><?= e($contactoActivo['presencia']['etiqueta']) ?></span>
                                    <?php else: ?>
                                        Selecciona un contacto para conversar
                                    <?php endif; ?>
                                </p>
                            </div>
                            <span class="texto-pequeno texto-gris" id="chat-sync-status">● En vivo</span>
                        </div>
                    </header>

                    <div class="chat-mensajes" id="chat-mensajes-lista">
                        <?php if (!empty($mensajes)): ?>
                            <?php foreach ($mensajes as $msg):
                                $esMio = ((int)$msg['id_remitente'] === $idUsuario);
                                $tipo = $msg['tipo_mensaje'] ?? 'humano';
                                $esUrgente = (($msg['prioridad'] ?? 'normal') === 'urgente');

                                $claseBurbuja = $esMio ? 'mensaje-cliente' : 'mensaje-coach';
                                $etiquetaOrigen = $esMio ? 'Tú' : $msg['remitente_nombre'];
                                if ($tipo === 'ausencia_auto') {
                                    $claseBurbuja = 'mensaje-auto';
                                    $etiquetaOrigen = '🤖 Respuesta automática de ausencia · ' . $msg['remitente_nombre'];
                                } elseif ($tipo === 'asistente_rapido') {
                                    $claseBurbuja = 'mensaje-asistente';
                                    $etiquetaOrigen = '⚡ Asistente Rápido Rudo\'s Gym';
                                }
                            ?>
                                <div class="<?= $claseBurbuja ?>" data-msg-id="<?= (int)$msg['id_mensaje'] ?>">
                                    <p class="mensaje-nombre">
                                        <?= e($etiquetaOrigen) ?>
                                        <?php if ($esUrgente): ?>
                                            <span class="badge badge-vencido">🚨 URGENTE</span>
                                        <?php endif; ?>
                                    </p>
                                    <p><?= nl2br(e($msg['contenido_mensaje'])) ?></p>
                                    <p class="mensaje-hora">
                                        <?= e(date('d/m/Y H:i', strtotime($msg['fecha_envio']))) ?>
                                        <?php if ($esMio): ?>
                                            <span class="check-lectura <?= $msg['leido'] ? 'leido' : '' ?>" data-check-id="<?= (int)$msg['id_mensaje'] ?>">
                                                <?= $msg['leido'] ? '✓✓' : '✓' ?>
                                            </span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="texto-gris texto-centro" id="chat-vacio-msg">Aún no hay mensajes en esta conversación. ¡Envía el primero!</p>
                        <?php endif; ?>
                    </div>

                    <!-- Barra Híbrida de Botones Rápidos (cuando el contacto está ausente/inactivo) -->
                    <?php if ($idContactoActivo > 0): ?>
                        <div class="quick-replies-box <?= $mostrarQuickReplies ? '' : 'oculto' ?>" id="barra-botones-rapidos">
                            <p class="texto-pequeno texto-dorado sin-margen-arriba">
                                <strong>⚡ Opciones rápidas mientras el coach regresa:</strong>
                            </p>
                            <div class="quick-replies-flex">
                                <form action="chat.php?con=<?= $idContactoActivo ?>" method="post" class="form-inline form-quick-reply" data-opcion="rutina">
                                    <?= campoCsrf() ?>
                                    <input type="hidden" name="accion" value="accion_rapida">
                                    <input type="hidden" name="id_destinatario" value="<?= $idContactoActivo ?>">
                                    <input type="hidden" name="opcion" value="rutina">
                                    <button type="submit" class="boton-secundario boton-xs">📋 Ver mi rutina</button>
                                </form>
                                <form action="chat.php?con=<?= $idContactoActivo ?>" method="post" class="form-inline form-quick-reply" data-opcion="suscripcion">
                                    <?= campoCsrf() ?>
                                    <input type="hidden" name="accion" value="accion_rapida">
                                    <input type="hidden" name="id_destinatario" value="<?= $idContactoActivo ?>">
                                    <input type="hidden" name="opcion" value="suscripcion">
                                    <button type="submit" class="boton-secundario boton-xs">💳 Mi suscripción</button>
                                </form>
                                <form action="chat.php?con=<?= $idContactoActivo ?>" method="post" class="form-inline form-quick-reply" data-opcion="urgente">
                                    <?= campoCsrf() ?>
                                    <input type="hidden" name="accion" value="accion_rapida">
                                    <input type="hidden" name="id_destinatario" value="<?= $idContactoActivo ?>">
                                    <input type="hidden" name="opcion" value="urgente">
                                    <button type="submit" class="boton-dorado boton-xs">🚨 Marcar urgente</button>
                                </form>
                                <form action="chat.php?con=<?= $idContactoActivo ?>" method="post" class="form-inline form-quick-reply" data-opcion="esperar">
                                    <?= campoCsrf() ?>
                                    <input type="hidden" name="accion" value="accion_rapida">
                                    <input type="hidden" name="id_destinatario" value="<?= $idContactoActivo ?>">
                                    <input type="hidden" name="opcion" value="esperar">
                                    <button type="submit" class="boton-secundario boton-xs">⏳ Esperar al coach</button>
                                </form>
                            </div>
                        </div>

                        <div class="chat-input">
                            <form id="form-chat" action="chat.php?con=<?= $idContactoActivo ?>" method="post" class="chat-input-flex" novalidate>
                                <?= campoCsrf() ?>
                                <input type="hidden" name="accion" value="enviar_mensaje">
                                <input type="hidden" name="id_destinatario" value="<?= $idContactoActivo ?>">
                                <input type="text" id="input-mensaje-chat" name="contenido_mensaje" placeholder="Escribe un mensaje..." autocomplete="off" required>
                                <button type="submit" id="btn-enviar-chat">ENVIAR</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>
            </div>
        </section>

        <!-- Configuración de Disponibilidad y Mensaje Programado de Ausencia (para Coaches y Usuarios) -->
        <section class="seccion seccion-media" id="config-ausencia">
            <div class="contenedor">
                <h2 class="texto-centro">🕒 Mi Disponibilidad y Mensaje Programado de Ausencia</h2>
                <p class="texto-gris texto-centro">
                    Configura tu estado, horario de atención y el mensaje automático con <em>cooldown anti-spam</em> cuando alguien te escriba mientras estás ausente.
                </p>
                <hr class="hr-acento">

                <form class="formulario formulario-ancho" action="chat.php?con=<?= $idContactoActivo ?>" method="post">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="guardar_ausencia">

                    <div class="grid-dos-columnas">
                        <div>
                            <label for="estado-disp">Estado Actual de Disponibilidad</label>
                            <select id="estado-disp" name="estado_disponibilidad">
                                <option value="disponible" <?= $miDisponibilidad === 'disponible' ? 'selected' : '' ?>>🟢 Disponible</option>
                                <option value="ocupado" <?= $miDisponibilidad === 'ocupado' ? 'selected' : '' ?>>🟡 Ocupado en sesión</option>
                                <option value="ausente" <?= $miDisponibilidad === 'ausente' ? 'selected' : '' ?>>🔴 Ausente (disparar aviso automático)</option>
                            </select>
                        </div>
                        <div>
                            <label for="cooldown-min">Cooldown anti-spam (minutos)</label>
                            <input type="number" id="cooldown-min" name="cooldown_minutos" min="5" max="1440"
                                   value="<?= (int)$miConfigAusencia['cooldown_minutos'] ?>" required>
                        </div>
                    </div>

                    <div class="grid-dos-columnas">
                        <div>
                            <label for="hora-inicio">Hora Inicio de Atención</label>
                            <input type="time" id="hora-inicio" name="hora_inicio"
                                   value="<?= e(substr((string)$miConfigAusencia['hora_inicio_atencion'], 0, 5)) ?>" required>
                        </div>
                        <div>
                            <label for="hora-fin">Hora Fin de Atención</label>
                            <input type="time" id="hora-fin" name="hora_fin"
                                   value="<?= e(substr((string)$miConfigAusencia['hora_fin_atencion'], 0, 5)) ?>" required>
                        </div>
                    </div>

                    <label class="checkbox-inline">
                        <input type="checkbox" name="ausencia_activa" value="1" <?= !empty($miConfigAusencia['ausencia_activa']) ? 'checked' : '' ?>>
                        <span>Activar respuesta automática cuando esté inactivo (&gt;10 min) o fuera de horario</span>
                    </label>

                    <label for="mensaje-ausencia">Texto del Mensaje de Ausencia</label>
                    <textarea id="mensaje-ausencia" name="mensaje_ausencia" required><?= e($miConfigAusencia['mensaje_ausencia']) ?></textarea>

                    <button type="submit">GUARDAR CONFIGURACIÓN DE AUSENCIA</button>
                </form>
            </div>
        </section>

        <?php if ($soyCoach): ?>
            <!-- PANEL EXCLUSIVO DEL COACH -->
            <section class="seccion seccion-oscura">
                <div class="contenedor">
                    <h2>📋 Panel del Coach</h2>
                    <p class="texto-gris">Resumen en tiempo real de tus clientes registrados</p>
                    <div class="tabla-responsive">
                        <table class="tabla-datos">
                            <thead>
                                <tr>
                                    <th>Cliente</th><th>Plan</th><th>Peso Actual</th><th>IMC</th><th>Racha</th><th>Última Sesión</th><th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clientesPanel as $cp): ?>
                                    <tr>
                                        <td><strong><?= e($cp['nombre_completo']) ?></strong></td>
                                        <td><?= e($cp['plan_actual'] ?? 'Sin plan') ?></td>
                                        <td><?= $cp['ultimo_peso'] !== null ? number_format((float)$cp['ultimo_peso'], 1) . ' kg' : '—' ?></td>
                                        <td><?= $cp['ultimo_imc'] !== null ? number_format((float)$cp['ultimo_imc'], 1) : '—' ?></td>
                                        <td><?= (int)($cp['racha_semanas'] ?? 0) ?> sem</td>
                                        <td><?= $cp['ultima_sesion'] ? e(date('d/m/Y', strtotime($cp['ultima_sesion']))) : 'Sin registro' ?></td>
                                        <td>
                                            <a href="seguimiento.php?cliente=<?= (int)$cp['id_usuario'] ?>">Ver progreso</a> |
                                            <a href="chat.php?con=<?= (int)$cp['id_usuario'] ?>">Chatear</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Asignar Rutina (Solo Coach) -->
            <section class="seccion contenedor">
                <h2 id="asignar-rutina">Asignar Rutina a Cliente</h2>
                <form class="formulario formulario-ancho" id="form-asignar-rutina" action="chat.php?con=<?= $idContactoActivo ?>" method="post" novalidate>
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="asignar_rutina">

                    <div class="grid-dos-columnas">
                        <div>
                            <label for="cliente-rutina">Cliente:</label>
                            <select id="cliente-rutina" name="id_cliente">
                                <?php foreach ($clientesPanel as $cp): ?>
                                    <option value="<?= (int)$cp['id_usuario'] ?>" <?= (int)$cp['id_usuario'] === $idContactoActivo ? 'selected' : '' ?>>
                                        <?= e($cp['nombre_completo']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="dificultad-rutina">Dificultad:</label>
                            <select id="dificultad-rutina" name="dificultad_rutina">
                                <option value="principiante">Principiante</option>
                                <option value="intermedia" selected>Intermedia</option>
                                <option value="avanzada">Avanzada</option>
                            </select>
                        </div>
                    </div>

                    <label for="nombre-rutina">Nombre de la Rutina:</label>
                    <input type="text" id="nombre-rutina" name="nombre_rutina" placeholder="Ej. Hipertrofia Tren Superior - Fase 3" required>

                    <label for="ejercicios-rutina">Descripción y ejercicios:</label>
                    <textarea id="ejercicios-rutina" name="ejercicios_rutina" placeholder="Indica ejercicios, series, repeticiones y descansos recomendados..." required></textarea>

                    <button type="submit">ASIGNAR RUTINA</button>
                </form>
            </section>
        <?php endif; ?>

        <!-- Comentarios de Progreso -->
        <section class="seccion seccion-media" id="comentarios-recientes">
            <div class="contenedor">
                <?php if ($soyCoach): ?>
                    <h2>Comentar Progreso del Cliente</h2>
                    <form class="formulario formulario-ancho" id="form-comentario-coach" action="chat.php?con=<?= $idContactoActivo ?>" method="post" novalidate>
                        <?= campoCsrf() ?>
                        <input type="hidden" name="accion" value="enviar_comentario">

                        <div class="grid-dos-columnas">
                            <div>
                                <label for="cliente-comentario">Cliente:</label>
                                <select id="cliente-comentario" name="id_cliente">
                                    <?php foreach ($clientesPanel as $cp): ?>
                                        <option value="<?= (int)$cp['id_usuario'] ?>" <?= (int)$cp['id_usuario'] === $idContactoActivo ? 'selected' : '' ?>>
                                            <?= e($cp['nombre_completo']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="area-comentario">Área:</label>
                                <select id="area-comentario" name="area_comentario">
                                    <option value="medidas">Medidas corporales</option>
                                    <option value="rendimiento">Rendimiento</option>
                                    <option value="asistencia">Asistencia</option>
                                    <option value="general">General</option>
                                </select>
                            </div>
                        </div>

                        <label for="texto-comentario">Comentario:</label>
                        <textarea id="texto-comentario" name="texto_comentario" placeholder="Escribe tu retroalimentación detallada para el atleta..." required></textarea>

                        <button class="boton-dorado" type="submit">ENVIAR COMENTARIO</button>
                    </form>
                    <hr>
                <?php endif; ?>

                <h2><?= $soyCoach ? 'Comentarios Publicados Recientemente' : 'Retroalimentación de tu Coach' ?></h2>
                <div id="lista-comentarios-recientes">
                    <?php if (!empty($comentariosRecientes)): ?>
                        <?php foreach ($comentariosRecientes as $com): ?>
                            <article class="panel-info margen-abajo-sm">
                                <div class="meta-header-flex">
                                    <div>
                                        <p>
                                            <strong><?= e($com['nombre_coach']) ?></strong> a
                                            <strong><?= e($com['nombre_cliente']) ?></strong> ·
                                            <em><?= e(ucfirst($com['area_evaluada'])) ?></em>
                                        </p>
                                        <p><?= nl2br(e($com['comentario'])) ?></p>
                                        <p class="texto-pequeno texto-gris"><?= e(date('d/m/Y', strtotime($com['fecha_comentario']))) ?></p>
                                    </div>
                                    <?php if ($soyCoach): ?>
                                        <form action="chat.php?con=<?= $idContactoActivo ?>" method="post" class="form-inline" onsubmit="return confirmarAccion('¿Eliminar este comentario?');">
                                            <?= campoCsrf() ?>
                                            <input type="hidden" name="accion" value="eliminar_comentario">
                                            <input type="hidden" name="id_comentario" value="<?= (int)$com['id_comentario'] ?>">
                                            <button type="submit" class="boton-secundario boton-xs">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="texto-gris">Aún no hay comentarios de progreso registrados.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
