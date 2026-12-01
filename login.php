<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (estaAutenticado()) {
    $destino = esAdmin() ? 'admin.php' : (esCoach() ? 'chat.php' : 'perfil.php');
    header('Location: ' . $destino);
    exit;
}

$paginaActiva = 'login';
$errores = [];
$emailIngresado = '';
const MAX_INTENTOS_LOGIN = 5;
const MINUTOS_BLOQUEO = 15;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailIngresado = strtolower(trim($_POST['email'] ?? ''));
    $password       = trim($_POST['password'] ?? '');

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Sesión de formulario expirada. Intenta nuevamente.';
    }
    if ($emailIngresado === '' || !filter_var($emailIngresado, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if ($password === '') {
        $errores[] = 'Ingresa tu contraseña.';
    }

    if (empty($errores)) {
        $pdo = obtenerConexion();
        $stmt = $pdo->prepare(
            'SELECT u.id_usuario, u.id_rol, u.id_coach_asignado, u.nombre_completo, u.email,
                    u.password_acceso, u.estado_cuenta, u.intentos_fallidos, u.bloqueado_hasta, r.nombre_rol
             FROM usuarios u
             INNER JOIN roles r ON u.id_rol = r.id_rol
             WHERE u.email = ? LIMIT 1'
        );
        $stmt->execute([$emailIngresado]);
        $usuario = $stmt->fetch();

        if ($usuario && !empty($usuario['bloqueado_hasta']) && strtotime($usuario['bloqueado_hasta']) > time()) {
            $restantes = (int)ceil((strtotime($usuario['bloqueado_hasta']) - time()) / 60);
            $errores[] = 'Cuenta bloqueada temporalmente por múltiples intentos fallidos. Intenta de nuevo en ' . $restantes . ' minuto(s) o recupera tu contraseña.';
        } elseif ($usuario && password_verify($password, $usuario['password_acceso'])) {
            if ($usuario['estado_cuenta'] === 'inactivo') {
                $errores[] = 'Tu cuenta se encuentra inactiva. Acude a recepción de Rudo\'s Gym.';
            } else {
                // Reiniciar contador de intentos fallidos y marcar presencia en línea
                $pdo->prepare('UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL, ultima_actividad = NOW() WHERE id_usuario = ?')
                    ->execute([(int)$usuario['id_usuario']]);

                // Revisar si tiene suscripción próxima a vencer para generar notificación automática
                NotificacionService::revisarVencimientosSuscripciones($pdo, (int)$usuario['id_usuario']);

                session_regenerate_id(true);
                $_SESSION['usuario'] = [
                    'id_usuario'        => (int)$usuario['id_usuario'],
                    'id_rol'            => (int)$usuario['id_rol'],
                    'id_coach_asignado' => $usuario['id_coach_asignado'] ? (int)$usuario['id_coach_asignado'] : null,
                    'nombre_completo'   => $usuario['nombre_completo'],
                    'email'             => $usuario['email'],
                    'nombre_rol'        => $usuario['nombre_rol'],
                    'estado_cuenta'     => $usuario['estado_cuenta'],
                ];
                $_SESSION['ultimo_ping_actividad'] = time();

                setFlash('exito', '¡Bienvenido de nuevo, ' . $usuario['nombre_completo'] . '!');
                $destino = esAdmin() ? 'admin.php' : (esCoach() ? 'chat.php' : 'perfil.php');
                header('Location: ' . $destino);
                exit;
            }
        } else {
            // Registrar intento fallido (protección contra fuerza bruta)
            if ($usuario) {
                $nuevosIntentos = (int)$usuario['intentos_fallidos'] + 1;
                if ($nuevosIntentos >= MAX_INTENTOS_LOGIN) {
                    $pdo->prepare(
                        'UPDATE usuarios SET intentos_fallidos = ?, bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id_usuario = ?'
                    )->execute([$nuevosIntentos, MINUTOS_BLOQUEO, (int)$usuario['id_usuario']]);
                    $errores[] = 'Se excedió el máximo de ' . MAX_INTENTOS_LOGIN . ' intentos fallidos. Tu cuenta se bloqueó por ' . MINUTOS_BLOQUEO . ' minutos.';
                } else {
                    $pdo->prepare('UPDATE usuarios SET intentos_fallidos = ? WHERE id_usuario = ?')
                        ->execute([$nuevosIntentos, (int)$usuario['id_usuario']]);
                    $quedan = MAX_INTENTOS_LOGIN - $nuevosIntentos;
                    $errores[] = 'Credenciales incorrectas. Te quedan ' . $quedan . ' intento(s) antes del bloqueo temporal.';
                }
            } else {
                $errores[] = 'Credenciales incorrectas. Verifica tu correo y contraseña.';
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
    <title>Rudo's Gym - Iniciar Sesión</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="auth-pagina">
        <section class="contenedor">
            <header>
                <p><img src="img/rudos-logo.png" alt="Logo Rudo's Gym" class="avatar-circular-sm"></p>
                <h1>Iniciar Sesión</h1>
                <p>Accede a tu cuenta de Rudo's Gym</p>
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

            <div id="mensaje-login"></div>

            <!-- Formulario de Inicio de Sesión -->
            <form class="formulario" id="form-login" action="login.php" method="post" novalidate>
                <?= campoCsrf() ?>

                <label for="login-email">Correo Electrónico</label>
                <input type="email" id="login-email" name="email" value="<?= e($emailIngresado) ?>" placeholder="usuario@rudosgym.com" required>

                <label for="login-password">Contraseña</label>
                <input type="password" id="login-password" name="password" placeholder="••••••••" required>

                <button type="submit">INGRESAR</button>

                <p class="margen-arriba-sm">¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a></p>
                <p><a href="recuperar.php">¿Olvidaste tu contraseña? Recupérala aquí</a></p>
            </form>

            <!-- Panel de Cuentas Demo -->
            <article class="panel-info margen-arriba">
                <h2>Cuentas de Demostración (3 Roles)</h2>
                <hr class="hr-acento">
                <p class="texto-gris">Utiliza cualquiera de estos usuarios registrados en MySQL para probar cada rol:</p>
                <div class="tabla-responsive">
                    <table class="tabla-datos">
                        <thead>
                            <tr>
                                <th>Perfil</th>
                                <th>Correo Electrónico</th>
                                <th>Contraseña</th>
                                <th>Rol / Permisos</th>
                                <th>Acceso Rápido</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Atleta Rudo (Carlos)</strong></td>
                                <td>atleta@rudosgym.com</td>
                                <td><code>rudo123</code></td>
                                <td><em class="texto-verde">Atleta · Perfil, QR, Tienda y Chat</em></td>
                                <td><button type="button" class="boton-pequeno" onclick="autocompletarLoginDemo('atleta@rudosgym.com', 'rudo123')">CARGAR</button></td>
                            </tr>
                            <tr>
                                <td><strong>Nuevo Miembro (Ana)</strong></td>
                                <td>nuevo@rudosgym.com</td>
                                <td><code>rudo123</code></td>
                                <td><em class="texto-dorado">Atleta · Periodo de Prueba</em></td>
                                <td><button type="button" class="boton-pequeno" onclick="autocompletarLoginDemo('nuevo@rudosgym.com', 'rudo123')">CARGAR</button></td>
                            </tr>
                            <tr>
                                <td><strong>Coach Roberto</strong></td>
                                <td>coach@rudosgym.com</td>
                                <td><code>coach123</code></td>
                                <td><em class="texto-rojo">Coach · Panel Clientes y Rutinas</em></td>
                                <td><button type="button" class="boton-pequeno" onclick="autocompletarLoginDemo('coach@rudosgym.com', 'coach123')">CARGAR</button></td>
                            </tr>
                            <tr>
                                <td><strong>Dirección Admin</strong></td>
                                <td>admin@rudosgym.com</td>
                                <td><code>admin123</code></td>
                                <td><em class="texto-dorado">Admin · Inventario, Pagos y Check-in QR</em></td>
                                <td><button type="button" class="boton-pequeno boton-dorado" onclick="autocompletarLoginDemo('admin@rudosgym.com', 'admin123')">CARGAR</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>

            <aside class="motivacion">
                <p>“El dolor que sientes hoy es la fuerza que sentirás mañana. Inicia sesión, revisa tu plan y no dejes que nada te detenga.”</p>
                <p class="autor">— <strong>Comunidad Rudo's Gym</strong></p>
            </aside>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
