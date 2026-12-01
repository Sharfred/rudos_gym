<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/app/Services/ArchivoService.php';
require_once __DIR__ . '/app/Services/QrService.php';
requerirLogin();

$pdo = obtenerConexion();
$paginaActiva = 'perfil';
$idUsuario = (int)usuarioActual()['id_usuario'];
$errores = [];

// Acciones POST: Actualizar perfil + avatar, o marcar notificaciones leídas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad inválido.';
    } elseif ($accion === 'marcar_notificaciones_leidas') {
        $pdo->prepare('UPDATE notificaciones SET leida = 1 WHERE id_usuario = ? AND leida = 0')->execute([$idUsuario]);
        setFlash('exito', 'Todas tus notificaciones fueron marcadas como leídas.');
        header('Location: perfil.php#notificaciones');
        exit;
    } elseif ($accion === 'actualizar_perfil') {
        $nombre   = trim($_POST['nombre'] ?? '');
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $telefono = trim($_POST['telefono'] ?? '');
        $bio      = trim($_POST['bio'] ?? '');

        if ($nombre === '' || mb_strlen($nombre) < 3) {
            $errores[] = 'El nombre completo debe tener al menos 3 caracteres.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Ingresa un correo electrónico con formato válido.';
        }
        if ($telefono === '' || strlen(preg_replace('/\D+/', '', $telefono)) < 10) {
            $errores[] = 'Ingresa un teléfono válido de al menos 10 dígitos.';
        }
        if ($bio === '') {
            $errores[] = 'La biografía no puede quedar vacía.';
        }

        $nuevaRutaAvatar = null;
        if (!empty($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $resUpload = ArchivoService::subirArchivo($_FILES['avatar'], 'avatares', false);
            if ($resUpload['error'] !== null) {
                $errores[] = $resUpload['error'];
            } else {
                $nuevaRutaAvatar = $resUpload['ruta'];
            }
        }

        if (empty($errores)) {
            $chk = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE email = ? AND id_usuario <> ? LIMIT 1');
            $chk->execute([$email, $idUsuario]);
            if ($chk->fetch()) {
                $errores[] = 'Ese correo electrónico ya pertenece a otra cuenta.';
            } else {
                if ($nuevaRutaAvatar !== null) {
                    $pdo->prepare(
                        'UPDATE usuarios SET nombre_completo = ?, email = ?, telefono = ?, biografia = ?, avatar_url = ? WHERE id_usuario = ?'
                    )->execute([$nombre, $email, $telefono, $bio, $nuevaRutaAvatar, $idUsuario]);
                } else {
                    $pdo->prepare(
                        'UPDATE usuarios SET nombre_completo = ?, email = ?, telefono = ?, biografia = ? WHERE id_usuario = ?'
                    )->execute([$nombre, $email, $telefono, $bio, $idUsuario]);
                }

                $_SESSION['usuario']['nombre_completo'] = $nombre;
                $_SESSION['usuario']['email'] = $email;

                setFlash('exito', 'Tu información personal' . ($nuevaRutaAvatar ? ' y foto de perfil' : '') . ' se actualizaron correctamente.');
                header('Location: perfil.php');
                exit;
            }
        }
    }
}

// READ: Consultar datos completos del usuario
$stmtUser = $pdo->prepare(
    'SELECT u.*, r.nombre_rol, c.nombre_completo AS nombre_coach
     FROM usuarios u
     INNER JOIN roles r ON u.id_rol = r.id_rol
     LEFT JOIN usuarios c ON u.id_coach_asignado = c.id_usuario
     WHERE u.id_usuario = ? LIMIT 1'
);
$stmtUser->execute([$idUsuario]);
$perfil = $stmtUser->fetch();

// Asegurar código QR único si el usuario aún no tiene uno
if (empty($perfil['codigo_qr'])) {
    $codigoGenerado = generarCodigoQrUsuario($idUsuario);
    $pdo->prepare('UPDATE usuarios SET codigo_qr = ? WHERE id_usuario = ?')->execute([$codigoGenerado, $idUsuario]);
    $perfil['codigo_qr'] = $codigoGenerado;
}

// Notificaciones recientes del usuario
$stmtNotif = $pdo->prepare('SELECT * FROM notificaciones WHERE id_usuario = ? ORDER BY leida ASC, fecha_creacion DESC LIMIT 8');
$stmtNotif->execute([$idUsuario]);
$notificaciones = $stmtNotif->fetchAll();

// Suscripción más reciente
$stmtSus = $pdo->prepare(
    'SELECT s.estado_suscripcion, s.fecha_vencimiento, p.nombre_plan, DATEDIFF(s.fecha_vencimiento, CURDATE()) AS dias_restantes
     FROM suscripciones s
     INNER JOIN planes_suscripcion p ON s.id_plan = p.id_plan
     WHERE s.id_usuario = ?
     ORDER BY s.fecha_vencimiento DESC LIMIT 1'
);
$stmtSus->execute([$idUsuario]);
$suscripcion = $stmtSus->fetch();

// Última medida corporal (peso e IMC)
$stmtMed = $pdo->prepare(
    'SELECT peso_kg, altura_cm, imc_calculado FROM medidas_corporales WHERE id_usuario = ? ORDER BY fecha_registro DESC, id_medida DESC LIMIT 1'
);
$stmtMed->execute([$idUsuario]);
$ultimaMedida = $stmtMed->fetch();
$imcInfo = $ultimaMedida ? clasificarIMC((float)$ultimaMedida['imc_calculado']) : ['categoria' => 'SIN DATOS', 'clase' => 'texto-gris'];

// Racha actual
$stmtRacha = $pdo->prepare('SELECT semanas_actuales FROM rachas_asistencia WHERE id_usuario = ? LIMIT 1');
$stmtRacha->execute([$idUsuario]);
$semanasRacha = (int)($stmtRacha->fetchColumn() ?: 0);

// Logros desbloqueados vs total catálogo
$stmtLogrosU = $pdo->prepare('SELECT COUNT(*) FROM usuario_logros WHERE id_usuario = ?');
$stmtLogrosU->execute([$idUsuario]);
$logrosObtenidos = (int)$stmtLogrosU->fetchColumn();
$totalLogros = (int)$pdo->query('SELECT COUNT(*) FROM logros_catalogo')->fetchColumn();

// Rutina activa y ejercicios
$stmtRutina = $pdo->prepare(
    'SELECT r.id_rutina, r.nombre_rutina, r.nivel_dificultad, r.descripcion_general, c.nombre_completo AS coach_nombre
     FROM rutinas r
     INNER JOIN usuarios c ON r.id_usuario_coach = c.id_usuario
     WHERE r.id_usuario_cliente = ? AND r.activa = 1
     ORDER BY r.fecha_asignacion DESC, r.id_rutina DESC LIMIT 1'
);
$stmtRutina->execute([$idUsuario]);
$rutinaActiva = $stmtRutina->fetch();

$ejerciciosRutina = [];
if ($rutinaActiva) {
    $stmtEj = $pdo->prepare(
        'SELECT e.nombre_ejercicio, re.series_sugeridas, re.repeticiones_sugeridas, re.peso_sugerido_kg
         FROM rutina_ejercicios re
         INNER JOIN ejercicios e ON re.id_ejercicio = e.id_ejercicio
         WHERE re.id_rutina = ?
         ORDER BY re.id_rutina_ejercicio ASC'
    );
    $stmtEj->execute([(int)$rutinaActiva['id_rutina']]);
    $ejerciciosRutina = $stmtEj->fetchAll();
}

// Metas activas
$stmtMetas = $pdo->prepare(
    'SELECT titulo_meta, porcentaje_avance, completada FROM metas_personales WHERE id_usuario = ? ORDER BY completada ASC, id_meta DESC LIMIT 5'
);
$stmtMetas->execute([$idUsuario]);
$metasActivas = $stmtMetas->fetchAll();

$avatarMostrar = (!empty($perfil['avatar_url']) && file_exists(__DIR__ . '/' . $perfil['avatar_url']))
    ? $perfil['avatar_url']
    : 'img/rudos-logo.png';

$badgeEstado = 'badge-activo';
if (($perfil['estado_cuenta'] ?? '') === 'vencido') {
    $badgeEstado = 'badge-vencido';
} elseif (($perfil['estado_cuenta'] ?? '') === 'prueba') {
    $badgeEstado = 'badge-pendiente';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rudo's Gym - Perfil de Usuario</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <!-- Cabecera de Perfil -->
    <header class="perfil-cabecera">
        <div class="contenedor">
            <img src="<?= e($avatarMostrar) ?>" alt="Avatar de <?= e($perfil['nombre_completo']) ?>">
            <h1 id="perfil-nombre-titulo"><?= e($perfil['nombre_completo']) ?></h1>
            <p>
                Rol: <strong><?= e($perfil['nombre_rol']) ?></strong>
                <?php if ($suscripcion): ?>
                    · <?= e($suscripcion['nombre_plan']) ?>
                <?php endif; ?>
                <?php if (!empty($perfil['nombre_coach'])): ?>
                    · Coach: <em><?= e($perfil['nombre_coach']) ?></em>
                <?php endif; ?>
            </p>
            <p id="perfil-bio-resumen" class="texto-pequeno texto-gris"><?= e($perfil['biografia']) ?></p>
            <p><strong class="badge <?= $badgeEstado ?>"><?= e(strtoupper($perfil['estado_cuenta'])) ?></strong></p>
        </div>
    </header>

    <main>
        <div class="contenedor margen-arriba-sm">
            <?= mostrarFlash() ?>
            <?php if (!empty($errores)): ?>
                <div class="alerta alerta-error">
                    <?php foreach ($errores as $err): ?>
                        <p><?= e($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Estadísticas del Atleta -->
        <section class="seccion texto-centro contenedor">
            <h2>Mis Estadísticas</h2>
            <hr class="hr-acento">
            <div class="grid-stats">
                <article class="stat-card">
                    <p class="stat-numero"><?= $ultimaMedida ? number_format((float)$ultimaMedida['peso_kg'], 1) : '--' ?></p>
                    <p class="stat-label">KG ACTUALES</p>
                </article>
                <article class="stat-card">
                    <p class="stat-numero"><?= $ultimaMedida ? number_format((float)$ultimaMedida['imc_calculado'], 1) : '--' ?></p>
                    <p class="stat-label"><?= e($imcInfo['categoria']) ?></p>
                </article>
                <article class="stat-card">
                    <p class="stat-numero"><?= $semanasRacha ?></p>
                    <p class="stat-label">SEMANAS RACHA</p>
                </article>
                <article class="stat-card">
                    <p class="stat-numero"><?= $logrosObtenidos ?></p>
                    <p class="stat-label">DE <?= $totalLogros ?> LOGROS</p>
                </article>
            </div>
        </section>

        <!-- Pase QR de Acceso Físico + Bandeja de Notificaciones -->
        <section class="seccion seccion-media" id="notificaciones">
            <div class="contenedor">
                <div class="grid-dos-columnas grid-60-40">
                    <!-- Notificaciones -->
                    <article class="panel-info">
                        <div class="meta-header-flex">
                            <h2>🔔 Mis Notificaciones</h2>
                            <?php if (!empty($notificaciones)): ?>
                                <form action="perfil.php" method="post" class="form-inline">
                                    <?= campoCsrf() ?>
                                    <input type="hidden" name="accion" value="marcar_notificaciones_leidas">
                                    <button type="submit" class="boton-secundario boton-xs">Marcar leídas</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($notificaciones)): ?>
                            <div class="lista-notificaciones">
                                <?php foreach ($notificaciones as $n): ?>
                                    <div class="notif-item <?= empty($n['leida']) ? 'notif-no-leida' : '' ?>">
                                        <p class="sin-margen-arriba">
                                            <strong><?= e($n['titulo']) ?></strong>
                                            <?php if (empty($n['leida'])): ?>
                                                <span class="badge badge-pendiente">NUEVA</span>
                                            <?php endif; ?>
                                        </p>
                                        <p class="texto-pequeno"><?= e($n['mensaje']) ?></p>
                                        <p class="texto-pequeno texto-gris sin-margen-arriba"><?= e(date('d/m/Y H:i', strtotime($n['fecha_creacion']))) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="texto-gris">No tienes notificaciones pendientes por el momento.</p>
                        <?php endif; ?>
                    </article>

                    <!-- Pase QR Digital de Acceso al Gimnasio -->
                    <aside class="panel-info texto-centro">
                        <h2>📱 Pase QR de Acceso</h2>
                        <p class="texto-pequeno texto-gris">Presenta este código en recepción para validar tu membresía y sumar asistencia a tu racha.</p>
                        <div class="qr-box">
                            <?= QrService::renderSvgPaseQr((string)$perfil['codigo_qr']) ?>
                        </div>
                        <p class="margen-arriba-sm"><code><?= e($perfil['codigo_qr']) ?></code></p>
                        <?php if ($suscripcion): ?>
                            <p class="texto-pequeno <?= (int)$suscripcion['dias_restantes'] >= 0 ? 'texto-verde' : 'texto-rojo' ?>">
                                <?= (int)$suscripcion['dias_restantes'] >= 0
                                    ? '✓ Vigente hasta ' . date('d/m/Y', strtotime($suscripcion['fecha_vencimiento']))
                                    : '⚠️ Membresía vencida — renueva en Suscripción' ?>
                            </p>
                        <?php endif; ?>
                    </aside>
                </div>
            </div>
        </section>

        <!-- Rutina Actual y Metas Activas -->
        <section class="seccion seccion-oscura">
            <div class="contenedor">
                <div class="grid-dos-columnas grid-60-40">
                    <article class="panel-info">
                        <h2>Rutina Actual</h2>
                        <?php if ($rutinaActiva): ?>
                            <p>Programa: <strong><?= e($rutinaActiva['nombre_rutina']) ?></strong> — <em><?= e(ucfirst($rutinaActiva['nivel_dificultad'])) ?></em></p>
                            <p class="texto-pequeno texto-gris">Asignada por <?= e($rutinaActiva['coach_nombre']) ?>: <?= e($rutinaActiva['descripcion_general']) ?></p>
                            <?php if (!empty($ejerciciosRutina)): ?>
                                <ul>
                                    <?php foreach ($ejerciciosRutina as $ej): ?>
                                        <li>
                                            <?= e($ej['nombre_ejercicio']) ?> —
                                            <?= (int)$ej['series_sugeridas'] ?> series de <?= (int)$ej['repeticiones_sugeridas'] ?> reps
                                            (<?= number_format((float)$ej['peso_sugerido_kg'], 1) ?> kg)
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <p><a href="seguimiento.php">Ver seguimiento completo →</a></p>
                        <?php else: ?>
                            <p class="texto-gris">Aún no tienes una rutina asignada. Escríbele a tu coach en el módulo de <a href="chat.php">Chat</a>.</p>
                        <?php endif; ?>
                    </article>

                    <aside class="panel-info">
                        <h2>Metas Activas</h2>
                        <p class="texto-pequeno texto-gris">Tus objetivos registrados en MySQL:</p>
                        <?php if (!empty($metasActivas)): ?>
                            <ol>
                                <?php foreach ($metasActivas as $m): ?>
                                    <li>
                                        <?= e($m['titulo_meta']) ?>
                                        <strong class="<?= $m['completada'] ? 'texto-verde' : 'texto-dorado' ?>">
                                            (<?= (int)$m['porcentaje_avance'] ?>%)
                                        </strong>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                            <p><a href="logros.php">Gestionar metas y logros →</a></p>
                        <?php else: ?>
                            <p class="texto-gris">No tienes metas aún. <a href="logros.php">Crea tu primera meta</a>.</p>
                        <?php endif; ?>
                    </aside>
                </div>
            </div>
        </section>

        <!-- Formulario Editar Perfil + Avatar Seguro (UPDATE) -->
        <section class="seccion contenedor">
            <h2 class="texto-centro">Editar Información Personal y Foto</h2>
            <hr class="hr-acento">
            <form class="formulario formulario-ancho" id="form-perfil" action="perfil.php" method="post" enctype="multipart/form-data" novalidate>
                <?= campoCsrf() ?>
                <input type="hidden" name="accion" value="actualizar_perfil">

                <label for="avatar">Foto de Perfil (JPG, PNG o WEBP · máx. 2 MB)</label>
                <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp">

                <label for="nombre">Nombre Completo</label>
                <input type="text" id="nombre" name="nombre" value="<?= e($perfil['nombre_completo']) ?>" required>

                <label for="email">Correo Electrónico</label>
                <input type="email" id="email" name="email" value="<?= e($perfil['email']) ?>" required>

                <label for="telefono">Teléfono de Contacto</label>
                <input type="tel" id="telefono" name="telefono" value="<?= e($perfil['telefono']) ?>" required>

                <label for="bio">Biografía y Experiencia</label>
                <textarea id="bio" name="bio" required><?= e($perfil['biografia']) ?></textarea>

                <button type="submit">GUARDAR CAMBIOS</button>
            </form>
            <div id="mensaje-perfil"></div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
