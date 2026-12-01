<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = obtenerConexion();
$paginaActiva = 'inicio';
$erroresContacto = [];
$oldContacto = ['nombre' => '', 'email' => '', 'mensaje' => ''];

// Procesar formulario de contacto (POST) con validación en servidor y PDO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'contacto') {
    $oldContacto['nombre']  = trim($_POST['nombre'] ?? '');
    $oldContacto['email']   = strtolower(trim($_POST['email'] ?? ''));
    $oldContacto['mensaje'] = trim($_POST['mensaje'] ?? '');

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $erroresContacto[] = 'Token de seguridad inválido. Recarga la página e intenta de nuevo.';
    }
    if ($oldContacto['nombre'] === '' || mb_strlen($oldContacto['nombre']) < 3) {
        $erroresContacto[] = 'Ingresa tu nombre completo (mínimo 3 caracteres).';
    }
    if ($oldContacto['email'] === '' || !filter_var($oldContacto['email'], FILTER_VALIDATE_EMAIL)) {
        $erroresContacto[] = 'Ingresa un correo electrónico con formato válido.';
    }
    if ($oldContacto['mensaje'] === '' || mb_strlen($oldContacto['mensaje']) < 10) {
        $erroresContacto[] = 'Escribe un mensaje de al menos 10 caracteres.';
    }

    if (empty($erroresContacto)) {
        $stmt = $pdo->prepare('INSERT INTO mensajes_contacto (nombre_completo, email, mensaje) VALUES (?, ?, ?)');
        $stmt->execute([$oldContacto['nombre'], $oldContacto['email'], $oldContacto['mensaje']]);
        setFlash('exito', '¡Gracias ' . $oldContacto['nombre'] . '! Tu mensaje fue registrado y te responderemos a ' . $oldContacto['email'] . '.');
        header('Location: index.php#contacto');
        exit;
    }
}

// Consultar planes reales desde MySQL
$planes = $pdo->query('SELECT id_plan, nombre_plan, duracion_meses, precio, descripcion FROM planes_suscripcion ORDER BY duracion_meses ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rudo's Gym - Inicio</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <!-- Hero Section -->
    <header class="hero">
        <div class="contenedor">
            <img src="img/rudos-logo.png" alt="Rudo's Gym Logo" class="hero-logo">
            <h1><strong>RUDO'S</strong> <em class="rojo">GYM</em></h1>
            <p>Forja tu mejor versión. Entrena con la fuerza de un rudo.</p>
            <?php if (estaAutenticado()): ?>
                <a href="<?= esCoach() ? 'chat.php' : 'perfil.php' ?>"><button type="button">IR A MI PANEL</button></a>
            <?php else: ?>
                <a href="registro.php"><button type="button">COMIENZA HOY</button></a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <!-- Sección Características -->
        <section class="seccion texto-centro">
            <div class="contenedor">
                <h2>¿Por Qué Elegirnos?</h2>
                <hr class="hr-acento">
                <p class="texto-gris">Descubre las ventajas exclusivas que te ayudarán a superar cada uno de tus límites.</p>
                <div class="grid-tarjetas">
                    <article class="tarjeta">
                        <p class="icono-tarjeta">💪</p>
                        <h2>Entrenamiento Personalizado</h2>
                        <p>Rutinas diseñadas a tu medida por entrenadores certificados para alcanzar tu máximo potencial físico y mental.</p>
                    </article>
                    <article class="tarjeta">
                        <p class="icono-tarjeta">📊</p>
                        <h2>Seguimiento Completo</h2>
                        <p>Monitorea tu progreso diario, peso corporal, índice de masa corporal y cumplimiento de metas en tiempo real.</p>
                    </article>
                    <article class="tarjeta">
                        <p class="icono-tarjeta">🏆</p>
                        <h2>Gamificación Motivadora</h2>
                        <p>Gana insignias, desbloquea logros épicos y mantén tu racha de asistencia activa semana tras semana.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- Sección Planes y Precios (dinámicos desde MySQL) -->
        <section class="seccion seccion-oscura texto-centro" id="planes">
            <div class="contenedor">
                <h2>Planes y Precios</h2>
                <hr class="hr-acento">
                <p class="texto-gris">Selecciona el plan ideal para tu disciplina y metas de acondicionamiento.</p>
                <div class="grid-precios">
                    <?php foreach ($planes as $plan):
                        $destacado = ((int)$plan['duracion_meses'] === 3);
                        $costoMensual = (int)round((float)$plan['precio'] / max(1, (int)$plan['duracion_meses']));
                        $periodo = (int)$plan['duracion_meses'] === 1
                            ? '/mes'
                            : '/' . (int)$plan['duracion_meses'] . ' meses';
                    ?>
                    <article class="tarjeta-precio <?= $destacado ? 'plan-destacado' : '' ?>">
                        <h2><?= e($plan['nombre_plan']) ?></h2>
                        <p class="precio">$<?= number_format((float)$plan['precio'], 0) ?></p>
                        <p class="periodo"><?= e($periodo) ?> MXN</p>
                        <p class="texto-gris texto-pequeno"><?= e($plan['descripcion']) ?></p>
                        <div class="acciones-tarjeta">
                            <a href="<?= estaAutenticado() ? 'suscripcion.php' : 'registro.php' ?>">
                                <button type="button" class="<?= $destacado ? '' : 'boton-secundario' ?>">ELEGIR PLAN</button>
                            </a>
                            <button type="button" class="boton-pequeno <?= $destacado ? 'boton-dorado' : '' ?>"
                                onclick="cotizarPlanInteractivo('<?= e($plan['nombre_plan']) ?>', <?= $costoMensual ?>)">
                                COTIZAR MESES
                            </button>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Sección Sobre Nosotros -->
        <section class="seccion">
            <div class="contenedor">
                <div class="texto-centro">
                    <h2>Sobre Nosotros</h2>
                    <hr class="hr-acento">
                </div>
                <div class="grid-dos-columnas grid-60-40">
                    <div>
                        <p>En <strong>Rudo's Gym</strong> creemos firmemente que la disciplina vence al talento cuando el talento no se esfuerza. Nacimos en el corazón de la comunidad con un único propósito: ofrecer un espacio de alto rendimiento donde cada persona, sin importar su punto de partida, pueda descubrir la verdadera fuerza que lleva dentro.</p>
                        <p>Nuestras instalaciones cuentan con maquinaria de primer nivel, zonas de peso libre, áreas de acondicionamiento funcional y un equipo de instructores apasionados por guiar tu transformación día a día.</p>
                        <aside class="motivacion">
                            <p>“En <strong>Rudo's Gym</strong> no creemos en las excusas ni en los atajos. Creemos en el trabajo duro, en el sudor que quema y en la disciplina inquebrantable. Cada repetición es una batalla ganada contra la mediocridad. Aquí no solo construyes músculo; <em>forjas un espíritu indestructible</em> capaz de superar cualquier obstáculo dentro y fuera del gimnasio.”</p>
                            <p class="autor">— <strong>Rudo Mayor</strong>, Fundador y Entrenador Principal</p>
                        </aside>
                    </div>
                    <aside class="panel-info texto-centro">
                        <img src="img/rudos-logo.png" alt="Rudo Mayor Fundador de Rudo's Gym" class="avatar-circular">
                        <p class="texto-dorado"><strong>Rudo Mayor</strong></p>
                        <p class="texto-pequeno texto-gris">Master Coach y Fundador de Rudo's Gym con más de 15 años forjando atletas.</p>
                    </aside>
                </div>
            </div>
        </section>

        <!-- Sección Formulario de Contacto -->
        <section class="seccion seccion-media texto-centro" id="contacto">
            <div class="contenedor">
                <h2>Contáctanos</h2>
                <hr class="hr-acento">
                <p class="texto-gris">¿Tienes dudas o deseas una visita guiada? Envíanos tus datos y nos comunicaremos contigo.</p>

                <?= mostrarFlash() ?>

                <?php if (!empty($erroresContacto)): ?>
                    <div class="alerta alerta-error">
                        <?php foreach ($erroresContacto as $err): ?>
                            <p><?= e($err) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form class="formulario" id="form-contacto" action="index.php#contacto" method="post" novalidate>
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="contacto">

                    <label for="contacto-nombre">Nombre Completo</label>
                    <input type="text" id="contacto-nombre" name="nombre" value="<?= e($oldContacto['nombre']) ?>" placeholder="Ingresa tu nombre completo" required>

                    <label for="contacto-email">Correo Electrónico</label>
                    <input type="email" id="contacto-email" name="email" value="<?= e($oldContacto['email']) ?>" placeholder="correo@ejemplo.com" required>

                    <label for="contacto-mensaje">Mensaje</label>
                    <textarea id="contacto-mensaje" name="mensaje" placeholder="¿En qué podemos ayudarte?" required><?= e($oldContacto['mensaje']) ?></textarea>

                    <button type="submit">ENVIAR MENSAJE</button>
                </form>
                <div id="resultado-contacto"></div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
