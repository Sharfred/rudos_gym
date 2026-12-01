<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (estaAutenticado()) {
    header('Location: perfil.php');
    exit;
}

$paginaActiva = 'login';
$errores = [];
$old = [
    'nombre'     => '',
    'email'      => '',
    'telefono'   => '',
    'nacimiento' => '',
    'genero'     => '',
    'peso'       => '',
    'altura'     => '',
    'objetivos'  => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nombre']     = trim($_POST['nombre'] ?? '');
    $old['email']      = strtolower(trim($_POST['email'] ?? ''));
    $old['telefono']   = trim($_POST['telefono'] ?? '');
    $old['nacimiento'] = trim($_POST['nacimiento'] ?? '');
    $old['genero']     = trim($_POST['genero'] ?? '');
    $old['peso']       = trim($_POST['peso'] ?? '');
    $old['altura']     = trim($_POST['altura'] ?? '');
    $old['objetivos']  = trim($_POST['objetivos'] ?? '');
    $password          = trim($_POST['password'] ?? '');
    $confirmar         = trim($_POST['confirmar_password'] ?? '');

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad inválido. Recarga la página.';
    }
    if ($old['nombre'] === '' || mb_strlen($old['nombre']) < 3) {
        $errores[] = 'El nombre completo debe tener al menos 3 caracteres.';
    }
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if ($old['telefono'] === '' || strlen(preg_replace('/\D+/', '', $old['telefono'])) < 10) {
        $errores[] = 'Ingresa un teléfono válido de al menos 10 dígitos.';
    }
    if ($old['nacimiento'] === '') {
        $errores[] = 'Selecciona tu fecha de nacimiento.';
    }
    if (!in_array($old['genero'], ['masculino', 'femenino', 'otro'], true)) {
        $errores[] = 'Selecciona un género válido.';
    }

    $pesoNum   = is_numeric($old['peso']) ? (float)$old['peso'] : 0.0;
    $alturaNum = filter_var($old['altura'], FILTER_VALIDATE_INT);
    if ($pesoNum < 30.0 || $pesoNum > 280.0) {
        $errores[] = 'Ingresa un peso corporal válido entre 30 y 280 kg.';
    }
    if ($alturaNum === false || $alturaNum < 100 || $alturaNum > 240) {
        $errores[] = 'La altura debe ser un número entero en centímetros (entre 100 y 240 cm).';
    }
    if (strlen($password) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    }
    if ($password !== $confirmar) {
        $errores[] = 'Las contraseñas ingresadas no coinciden.';
    }

    if (empty($errores)) {
        $pdo = obtenerConexion();

        // Verificar que el correo no esté registrado
        $check = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE email = ? LIMIT 1');
        $check->execute([$old['email']]);
        if ($check->fetch()) {
            $errores[] = 'Este correo electrónico ya está registrado. Intenta iniciar sesión.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $bio  = $old['objetivos'] !== '' ? $old['objetivos'] : 'Nuevo atleta comprometido en Rudo\'s Gym.';
            $alturaMetros = ((int)$alturaNum) / 100.0;
            $imcInicial   = round($pesoNum / ($alturaMetros * $alturaMetros), 1);

            // Buscar el primer coach disponible
            $idCoach = $pdo->query('SELECT id_usuario FROM usuarios WHERE id_rol = 2 ORDER BY id_usuario ASC LIMIT 1')->fetchColumn();
            $idCoachVal = $idCoach ? (int)$idCoach : null;

            try {
                $pdo->beginTransaction();

                // 1. Crear usuario (rol Atleta = 1) con presencia activa
                $insUsuario = $pdo->prepare(
                    'INSERT INTO usuarios (id_rol, id_coach_asignado, nombre_completo, email, password_acceso, telefono, fecha_nacimiento, genero, biografia, estado_cuenta, estado_disponibilidad, ultima_actividad)
                     VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, "prueba", "disponible", NOW())'
                );
                $insUsuario->execute([
                    $idCoachVal,
                    $old['nombre'],
                    $old['email'],
                    $hash,
                    $old['telefono'],
                    $old['nacimiento'],
                    $old['genero'],
                    $bio,
                ]);
                $nuevoId = (int)$pdo->lastInsertId();

                // Asignar código QR único de socio
                $codigoQr = generarCodigoQrUsuario($nuevoId);
                $pdo->prepare('UPDATE usuarios SET codigo_qr = ? WHERE id_usuario = ?')->execute([$codigoQr, $nuevoId]);

                // Configuración inicial de ausencia
                $pdo->prepare(
                    'INSERT INTO configuracion_ausencia (id_usuario, ausencia_activa, mensaje_ausencia, hora_inicio_atencion, hora_fin_atencion, cooldown_minutos)
                     VALUES (?, 0, "En este momento estoy entrenando, te respondo pronto.", "07:00:00", "21:00:00", 240)'
                )->execute([$nuevoId]);

                // 2. Registrar primera medida corporal con IMC inicial
                $insMedida = $pdo->prepare(
                    'INSERT INTO medidas_corporales (id_usuario, fecha_registro, peso_kg, altura_cm, imc_calculado, observaciones)
                     VALUES (?, CURDATE(), ?, ?, ?, ?)'
                );
                $insMedida->execute([$nuevoId, $pesoNum, (int)$alturaNum, $imcInicial, 'Registro antropométrico inicial al crear cuenta']);

                // 3. Inicializar racha de asistencia
                $insRacha = $pdo->prepare(
                    'INSERT INTO rachas_asistencia (id_usuario, semanas_actuales, mejor_racha_semanas, dias_asistidos_semana_actual, ultima_asistencia)
                     VALUES (?, 0, 0, 0, NULL)'
                );
                $insRacha->execute([$nuevoId]);

                // 4. Crear suscripción inicial (Plan Mensual por 30 días)
                $idPlanInicial = (int)$pdo->query('SELECT id_plan FROM planes_suscripcion ORDER BY duracion_meses ASC LIMIT 1')->fetchColumn();
                if ($idPlanInicial > 0) {
                    $insSus = $pdo->prepare(
                        'INSERT INTO suscripciones (id_usuario, id_plan, fecha_inicio, fecha_vencimiento, estado_suscripcion)
                         VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH), "activa")'
                    );
                    $insSus->execute([$nuevoId, $idPlanInicial]);
                }

                $pdo->commit();

                // Iniciar sesión automáticamente
                session_regenerate_id(true);
                $_SESSION['usuario'] = [
                    'id_usuario'        => $nuevoId,
                    'id_rol'            => 1,
                    'id_coach_asignado' => $idCoachVal,
                    'nombre_completo'   => $old['nombre'],
                    'email'             => $old['email'],
                    'nombre_rol'        => 'Atleta',
                    'estado_cuenta'     => 'prueba',
                ];

                setFlash('exito', '¡Cuenta creada con éxito! Bienvenido a Rudo\'s Gym, ' . $old['nombre'] . '. Tu IMC inicial es ' . $imcInicial . '.');
                header('Location: perfil.php');
                exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Error en registro de usuario: ' . $ex->getMessage());
                $errores[] = 'Ocurrió un error al registrar tu cuenta. Intenta de nuevo.';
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
    <title>Rudo's Gym - Crear Cuenta</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="auth-pagina">
        <section class="contenedor">
            <header>
                <p><img src="img/rudos-logo.png" alt="Logo Rudo's Gym" class="avatar-circular-sm"></p>
                <h1>Crear Cuenta</h1>
                <p>Únete a la familia Rudo's Gym</p>
                <hr class="hr-acento">
            </header>

            <?php if (!empty($errores)): ?>
                <div class="alerta alerta-error">
                    <?php foreach ($errores as $err): ?>
                        <p><?= e($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div id="resultado-registro"></div>

            <!-- Formulario de Registro -->
            <form class="formulario formulario-ancho" id="form-registro" action="registro.php" method="post" novalidate>
                <?= campoCsrf() ?>

                <label for="reg-nombre">Nombre Completo</label>
                <input type="text" id="reg-nombre" name="nombre" value="<?= e($old['nombre']) ?>" placeholder="Juan Pérez Rodríguez" required>

                <label for="reg-email">Correo Electrónico</label>
                <input type="email" id="reg-email" name="email" value="<?= e($old['email']) ?>" placeholder="tu.correo@ejemplo.com" required>

                <div class="grid-dos-columnas">
                    <div>
                        <label for="reg-telefono">Teléfono (10 dígitos)</label>
                        <input type="tel" id="reg-telefono" name="telefono" value="<?= e($old['telefono']) ?>" placeholder="+52 614 123 4567" required>
                    </div>
                    <div>
                        <label for="reg-nacimiento">Fecha de Nacimiento</label>
                        <input type="date" id="reg-nacimiento" name="nacimiento" value="<?= e($old['nacimiento']) ?>" required>
                    </div>
                </div>

                <div class="grid-tres-columnas">
                    <div>
                        <label for="reg-genero">Género</label>
                        <select id="reg-genero" name="genero" required>
                            <option value="">Selecciona...</option>
                            <option value="masculino" <?= $old['genero'] === 'masculino' ? 'selected' : '' ?>>Masculino</option>
                            <option value="femenino" <?= $old['genero'] === 'femenino' ? 'selected' : '' ?>>Femenino</option>
                            <option value="otro" <?= $old['genero'] === 'otro' ? 'selected' : '' ?>>Otro</option>
                        </select>
                    </div>
                    <div>
                        <label for="reg-peso">Peso Actual (kg)</label>
                        <input type="number" id="reg-peso" name="peso" value="<?= e($old['peso']) ?>" placeholder="75.5" step="0.1" required>
                    </div>
                    <div>
                        <label for="reg-altura">Altura (cm)</label>
                        <input type="number" id="reg-altura" name="altura" value="<?= e($old['altura']) ?>" placeholder="178" step="1" required>
                    </div>
                </div>

                <label for="reg-objetivos">¿Cuáles son tus objetivos?</label>
                <textarea id="reg-objetivos" name="objetivos" placeholder="Describe tus metas (ej. ganar masa muscular, perder grasa corporal, mejorar resistencia física...)"><?= e($old['objetivos']) ?></textarea>

                <div class="grid-dos-columnas">
                    <div>
                        <label for="reg-password">Contraseña (mín. 8 caracteres)</label>
                        <input type="password" id="reg-password" name="password" placeholder="Mínimo 8 caracteres" required>
                    </div>
                    <div>
                        <label for="reg-confirmar-password">Confirmar Contraseña</label>
                        <input type="password" id="reg-confirmar-password" name="confirmar_password" placeholder="Repite tu contraseña" required>
                    </div>
                </div>

                <button type="submit">CREAR CUENTA</button>
                <p class="margen-arriba-sm">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
            </form>

            <!-- Panel de Beneficios -->
            <article class="panel-info margen-arriba">
                <h2>¿Qué obtienes al registrarte?</h2>
                <hr class="hr-acento">
                <p class="texto-gris">Al formar parte de <strong>Rudo's Gym</strong>, tu camino hacia la superación física estará respaldado por tecnología y comunidad:</p>
                <ul>
                    <li><strong>Plan de Entrenamiento Personalizado:</strong> Diseñado acorde a tus medidas corporales y metas específicas.</li>
                    <li><strong>Seguimiento de Métricas:</strong> Registro histórico de peso, masa muscular e <em>Índice de Masa Corporal (IMC)</em>.</li>
                    <li><strong>Comunidad y Gamificación:</strong> Sistema de rachas semanales, insignias coleccionables y logros desbloqueables.</li>
                    <li><strong>Canal de Chat con Coaches:</strong> Asesoría directa y resolución de dudas sobre tus rutinas de acondicionamiento.</li>
                </ul>
            </article>

            <!-- Cita Motivacional -->
            <aside class="motivacion">
                <p>“El primer paso no te lleva a donde quieres ir, pero te saca de donde estás. Hoy empieza tu transformación en <strong>Rudo's Gym</strong>.”</p>
                <p class="autor">— <strong>Equipo Rudo's Gym</strong></p>
            </aside>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
