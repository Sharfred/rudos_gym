<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (estaAutenticado()) {
    header('Location: perfil.php');
    exit;
}

$pdo = obtenerConexion();
$paginaActiva = 'login';
$errores = [];
$enlaceSimulado = null;
$tokenUrl = trim($_GET['token'] ?? '');
$tokenValido = null;

// Verificar si viene un token por GET para restablecer contraseña
if ($tokenUrl !== '') {
    $hash = hash('sha256', $tokenUrl);
    $stmt = $pdo->prepare(
        'SELECT pr.id_reset, pr.id_usuario, u.nombre_completo, u.email
         FROM password_resets pr
         INNER JOIN usuarios u ON pr.id_usuario = u.id_usuario
         WHERE pr.token_hash = ? AND pr.usado = 0 AND pr.expira_en > NOW()
         LIMIT 1'
    );
    $stmt->execute([$hash]);
    $tokenValido = $stmt->fetch() ?: null;
    if (!$tokenValido) {
        $errores[] = 'El enlace de recuperación es inválido o ya expiró (vigencia 30 minutos). Solicita uno nuevo.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad inválido.';
    } elseif ($accion === 'solicitar_token') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Ingresa un correo electrónico válido.';
        } else {
            $stmtU = $pdo->prepare('SELECT id_usuario, nombre_completo, email FROM usuarios WHERE email = ? LIMIT 1');
            $stmtU->execute([$email]);
            $u = $stmtU->fetch();

            if ($u) {
                // Invalidar tokens anteriores del usuario
                $pdo->prepare('UPDATE password_resets SET usado = 1 WHERE id_usuario = ?')->execute([(int)$u['id_usuario']]);

                // Generar token seguro de un solo uso (expira en 30 min)
                $tokenPlano = bin2hex(random_bytes(24));
                $tokenHash  = hash('sha256', $tokenPlano);

                $pdo->prepare(
                    'INSERT INTO password_resets (id_usuario, token_hash, expira_en, usado)
                     VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), 0)'
                )->execute([(int)$u['id_usuario'], $tokenHash]);

                $enlaceSimulado = 'recuperar.php?token=' . urlencode($tokenPlano);
                setFlash('exito', 'Se generó un token seguro de recuperación válido por 30 minutos.');
            } else {
                // Mensaje genérico de seguridad para no filtrar si un correo existe o no
                setFlash('info', 'Si el correo está registrado en Rudo\'s Gym, recibirás un enlace de recuperación.');
            }
        }
    } elseif ($accion === 'restablecer_password') {
        $tokenPost = trim($_POST['token'] ?? '');
        $nuevaPass = trim($_POST['password'] ?? '');
        $confirmar = trim($_POST['confirmar_password'] ?? '');

        if (strlen($nuevaPass) < 8) {
            $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
        }
        if ($nuevaPass !== $confirmar) {
            $errores[] = 'Las contraseñas ingresadas no coinciden.';
        }

        if (empty($errores)) {
            $hash = hash('sha256', $tokenPost);
            $stmt = $pdo->prepare(
                'SELECT id_reset, id_usuario FROM password_resets
                 WHERE token_hash = ? AND usado = 0 AND expira_en > NOW() LIMIT 1'
            );
            $stmt->execute([$hash]);
            $row = $stmt->fetch();

            if (!$row) {
                $errores[] = 'El token de recuperación ya fue utilizado o expiró.';
            } else {
                $passHash = password_hash($nuevaPass, PASSWORD_DEFAULT);
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE usuarios SET password_acceso = ?, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_usuario = ?')
                    ->execute([$passHash, (int)$row['id_usuario']]);
                $pdo->prepare('UPDATE password_resets SET usado = 1 WHERE id_reset = ?')
                    ->execute([(int)$row['id_reset']]);
                $pdo->commit();

                setFlash('exito', '✓ Tu contraseña se actualizó correctamente y tu cuenta quedó desbloqueada. Ya puedes iniciar sesión.');
                header('Location: login.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rudo's Gym - Recuperar Contraseña</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="auth-pagina">
        <section class="contenedor">
            <header>
                <p><img src="img/rudos-logo.png" alt="Logo Rudo's Gym" class="avatar-circular-sm"></p>
                <h1>Recuperación de Contraseña</h1>
                <p>Sistema seguro con tokens SHA-256 de un solo uso y expiración de 30 minutos</p>
                <hr class="hr-acento">
            </header>

            <?= mostrarFlash() ?>

            <?php if (!empty($errores)): ?>
                <div class="alerta alerta-error">
                    <?php foreach ($errores as $err): ?>
                        <p><?= e($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($enlaceSimulado): ?>
                <article class="panel-info margen-abajo">
                    <h2>✉️ Enlace de Recuperación Generado (Vista de Entorno Local / Demo)</h2>
                    <p class="texto-gris">En producción este enlace se envía por SMTP al correo del usuario. Para probarlo ahora mismo haz clic aquí:</p>
                    <p><a href="<?= e($enlaceSimulado) ?>"><button type="button" class="boton-dorado">RESTABLECER CONTRASEÑA AHORA</button></a></p>
                </article>
            <?php endif; ?>

            <?php if ($tokenValido): ?>
                <form class="formulario" id="form-reset-pass" action="recuperar.php?token=<?= urlencode($tokenUrl) ?>" method="post" novalidate>
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="restablecer_password">
                    <input type="hidden" name="token" value="<?= e($tokenUrl) ?>">

                    <p class="texto-gris">Restableciendo acceso para <strong><?= e($tokenValido['email']) ?></strong></p>

                    <label for="reset-password">Nueva Contraseña (mín. 8 caracteres)</label>
                    <input type="password" id="reset-password" name="password" placeholder="Mínimo 8 caracteres" required>

                    <label for="reset-confirmar">Confirmar Nueva Contraseña</label>
                    <input type="password" id="reset-confirmar" name="confirmar_password" placeholder="Repite tu contraseña" required>

                    <button type="submit">GUARDAR NUEVA CONTRASEÑA</button>
                </form>
            <?php else: ?>
                <form class="formulario" id="form-solicitar-reset" action="recuperar.php" method="post" novalidate>
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="solicitar_token">

                    <label for="rec-email">Correo Electrónico Registrado</label>
                    <input type="email" id="rec-email" name="email" placeholder="atleta@rudosgym.com" required>

                    <button type="submit">GENERAR ENLACE DE RECUPERACIÓN</button>
                    <p class="margen-arriba-sm"><a href="login.php">← Volver al inicio de sesión</a></p>
                </form>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
