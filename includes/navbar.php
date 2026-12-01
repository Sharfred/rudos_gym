<?php
/**
 * Barra de navegación responsiva compartida (Flexbox + Contadores en vivo + Rol Admin).
 */
$paginaActiva = $paginaActiva ?? '';
$uSesion = usuarioActual();
$cantidadCarritoNav = 0;
$mensajesNoLeidosNav = 0;
$notificacionesNoLeidasNav = 0;

if (!empty($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $itemNav) {
        $cantidadCarritoNav += (int)($itemNav['cantidad'] ?? 0);
    }
}

if ($uSesion) {
    $pdoNav = obtenerConexion();
    $mensajesNoLeidosNav = NotificacionService::contarMensajesNoLeidos($pdoNav, (int)$uSesion['id_usuario']);
    $notificacionesNoLeidasNav = NotificacionService::contarNoLeidas($pdoNav, (int)$uSesion['id_usuario']);
}
?>
<nav class="nav-fondo">
    <div class="nav-contenedor">
        <a href="index.php" class="nav-logo">
            <img src="img/rudos-logo.png" alt="Rudo's Gym Logo">
            <span><strong>RUDO'S</strong> <em class="rojo">GYM</em></span>
        </a>

        <button type="button" class="nav-toggle" id="btn-menu-movil" aria-label="Abrir menú de navegación">☰</button>

        <ul class="nav-links" id="nav-links-lista">
            <li class="<?= $paginaActiva === 'inicio' ? 'activo' : '' ?>"><a href="index.php">Inicio</a></li>
            <li class="<?= $paginaActiva === 'perfil' ? 'activo' : '' ?>">
                <a href="perfil.php">
                    Perfil<?php if ($notificacionesNoLeidasNav > 0): ?><span class="nav-badge"><?= $notificacionesNoLeidasNav ?></span><?php endif; ?>
                </a>
            </li>
            <li class="<?= $paginaActiva === 'suscripcion' ? 'activo' : '' ?>"><a href="suscripcion.php">Suscripción</a></li>
            <li class="<?= $paginaActiva === 'seguimiento' ? 'activo' : '' ?>"><a href="seguimiento.php">Seguimiento</a></li>
            <li class="<?= $paginaActiva === 'logros' ? 'activo' : '' ?>"><a href="logros.php">Logros</a></li>
            <li class="<?= $paginaActiva === 'tienda' ? 'activo' : '' ?>">
                <a href="tienda.php">Tienda<?= $cantidadCarritoNav > 0 ? ' (' . $cantidadCarritoNav . ')' : '' ?></a>
            </li>
            <li class="<?= $paginaActiva === 'chat' ? 'activo' : '' ?>">
                <a href="chat.php">
                    Chat<?php if ($mensajesNoLeidosNav > 0): ?><span class="nav-badge" id="nav-badge-chat"><?= $mensajesNoLeidosNav ?></span><?php endif; ?>
                </a>
            </li>
            <?php if (esAdmin()): ?>
                <li class="<?= $paginaActiva === 'admin' ? 'activo' : '' ?>"><a href="admin.php" class="texto-dorado">Admin</a></li>
            <?php endif; ?>
            <?php if ($uSesion): ?>
                <li class="nav-usuario-salir">
                    <a href="logout.php" class="nav-btn-salir" title="Cerrar sesión de <?= e($uSesion['nombre_completo']) ?>">
                        Salir (<?= e(explode(' ', $uSesion['nombre_completo'])[0]) ?>)
                    </a>
                </li>
            <?php else: ?>
                <li class="<?= $paginaActiva === 'login' ? 'activo' : '' ?>"><a href="login.php">Ingresar</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
