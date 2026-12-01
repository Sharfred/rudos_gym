<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/app/Services/QrService.php';
requerirAdmin();

$pdo = obtenerConexion();
$paginaActiva = 'admin';
$errores = [];
$resultadoQr = null;

// Procesar acciones administrativas (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad inválido.';
    } elseif ($accion === 'checkin_qr') {
        $codigoQr = trim($_POST['codigo_qr'] ?? '');
        $resultadoQr = QrService::procesarCheckInRecepcion($pdo, $codigoQr);
    } elseif ($accion === 'aprobar_pago') {
        $idPago = filter_var($_POST['id_pago'] ?? 0, FILTER_VALIDATE_INT);
        if ($idPago !== false && $idPago > 0) {
            $stmtP = $pdo->prepare('SELECT id_usuario, id_suscripcion, folio_ticket, concepto FROM pagos WHERE id_pago = ? AND verificado = 0 LIMIT 1');
            $stmtP->execute([$idPago]);
            $pRow = $stmtP->fetch();
            if ($pRow) {
                try {
                    $pdo->beginTransaction();

                    // 1. Marcar pago como verificado
                    $pdo->prepare('UPDATE pagos SET verificado = 1 WHERE id_pago = ?')->execute([$idPago]);

                    // 2. Buscar el plan correspondiente para renovar la vigencia real al aprobar
                    $stmtPl = $pdo->prepare('SELECT id_plan, duracion_meses FROM planes_suscripcion WHERE nombre_plan = ? LIMIT 1');
                    $stmtPl->execute([$pRow['concepto']]);
                    $planDb = $stmtPl->fetch();
                    $duracionMeses = $planDb ? (int)$planDb['duracion_meses'] : 1;

                    $hoy = new DateTimeImmutable('today');
                    $nuevaFin = $hoy->modify('+' . $duracionMeses . ' months');

                    if ($planDb) {
                        $pdo->prepare(
                            'UPDATE suscripciones SET id_plan = ?, fecha_inicio = ?, fecha_vencimiento = ?, estado_suscripcion = "activa" WHERE id_suscripcion = ?'
                        )->execute([(int)$planDb['id_plan'], $hoy->format('Y-m-d'), $nuevaFin->format('Y-m-d'), (int)$pRow['id_suscripcion']]);
                    } else {
                        $pdo->prepare(
                            'UPDATE suscripciones SET fecha_inicio = ?, fecha_vencimiento = ?, estado_suscripcion = "activa" WHERE id_suscripcion = ?'
                        )->execute([$hoy->format('Y-m-d'), $nuevaFin->format('Y-m-d'), (int)$pRow['id_suscripcion']]);
                    }

                    // 3. Activar cuenta del usuario y notificar
                    $pdo->prepare('UPDATE usuarios SET estado_cuenta = "activo" WHERE id_usuario = ?')->execute([(int)$pRow['id_usuario']]);
                    $pdo->prepare(
                        'INSERT INTO notificaciones (id_usuario, tipo, titulo, mensaje, leida) VALUES (?, "suscripcion", ?, ?, 0)'
                    )->execute([
                        (int)$pRow['id_usuario'],
                        '✓ Pago verificado y membresía renovada',
                        'Tu pago #' . $pRow['folio_ticket'] . ' (' . $pRow['concepto'] . ') fue aprobado. Tu membresía quedó activa hasta el ' . $nuevaFin->format('d/m/Y') . '.'
                    ]);

                    $pdo->commit();
                    setFlash('exito', 'Pago #' . $pRow['folio_ticket'] . ' aprobado. Membresía renovada hasta el ' . $nuevaFin->format('d/m/Y') . ' y cliente notificado.');
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Error al aprobar pago: ' . $ex->getMessage());
                    setFlash('error', 'Ocurrió un error al aprobar el pago.');
                }
            }
        }
        header('Location: admin.php#pagos-pendientes');
        exit;
    } elseif ($accion === 'crear_producto') {
        $idCat   = filter_var($_POST['id_categoria'] ?? 0, FILTER_VALIDATE_INT);
        $nombre  = trim($_POST['nombre_producto'] ?? '');
        $desc    = trim($_POST['descripcion'] ?? '');
        $precio  = is_numeric($_POST['precio_unitario'] ?? '') ? (float)$_POST['precio_unitario'] : 0.0;
        $stock   = filter_var($_POST['stock'] ?? 0, FILTER_VALIDATE_INT);

        if ($idCat === false || $idCat <= 0 || $nombre === '' || $desc === '' || $precio <= 0 || $stock === false || $stock < 0) {
            $errores[] = 'Completa correctamente todos los datos del producto (precio > 0 y stock >= 0).';
        } else {
            $pdo->prepare(
                'INSERT INTO productos (id_categoria, nombre_producto, descripcion, precio_unitario, stock) VALUES (?, ?, ?, ?, ?)'
            )->execute([$idCat, $nombre, $desc, $precio, $stock]);
            setFlash('exito', 'Producto "' . $nombre . '" agregado al catálogo de la tienda.');
            header('Location: admin.php#inventario');
            exit;
        }
    } elseif ($accion === 'actualizar_producto') {
        $idProd = filter_var($_POST['id_producto'] ?? 0, FILTER_VALIDATE_INT);
        $precio = is_numeric($_POST['precio_unitario'] ?? '') ? (float)$_POST['precio_unitario'] : 0.0;
        $stock  = filter_var($_POST['stock'] ?? -1, FILTER_VALIDATE_INT);

        if ($idProd !== false && $idProd > 0 && $precio > 0 && $stock !== false && $stock >= 0) {
            $pdo->prepare('UPDATE productos SET precio_unitario = ?, stock = ? WHERE id_producto = ?')
                ->execute([$precio, $stock, $idProd]);
            setFlash('exito', 'Inventario y precio actualizados correctamente.');
            header('Location: admin.php#inventario');
            exit;
        }
        $errores[] = 'Valores de precio o stock inválidos.';
    } elseif ($accion === 'eliminar_producto') {
        $idProd = filter_var($_POST['id_producto'] ?? 0, FILTER_VALIDATE_INT);
        if ($idProd !== false && $idProd > 0) {
            try {
                $pdo->prepare('DELETE FROM productos WHERE id_producto = ?')->execute([$idProd]);
                setFlash('exito', 'Producto eliminado del inventario.');
            } catch (PDOException $e) {
                setFlash('aviso', 'No se puede eliminar este producto porque forma parte de pedidos históricos; pon su stock en 0 para ocultarlo.');
            }
            header('Location: admin.php#inventario');
            exit;
        }
    } elseif ($accion === 'crear_coach') {
        $nombre   = trim($_POST['nombre_coach'] ?? '');
        $email    = strtolower(trim($_POST['email_coach'] ?? ''));
        $telefono = trim($_POST['telefono_coach'] ?? '');
        $bio      = trim($_POST['bio_coach'] ?? '');
        $password = trim($_POST['password_coach'] ?? '');

        if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $errores[] = 'Ingresa nombre, correo válido y contraseña de mínimo 8 caracteres para el coach.';
        } else {
            $chk = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE email = ? LIMIT 1');
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $errores[] = 'Ya existe una cuenta registrada con ese correo electrónico.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare(
                    'INSERT INTO usuarios (id_rol, id_coach_asignado, nombre_completo, email, password_acceso, telefono, fecha_nacimiento, genero, biografia, estado_cuenta, estado_disponibilidad, ultima_actividad)
                     VALUES (2, NULL, ?, ?, ?, ?, "1990-01-01", "otro", ?, "activo", "disponible", NOW())'
                )->execute([$nombre, $email, $hash, $telefono !== '' ? $telefono : '+52 614 000 0000', $bio !== '' ? $bio : 'Coach certificado de Rudo\'s Gym']);
                $nuevoId = (int)$pdo->lastInsertId();
                $pdo->prepare('UPDATE usuarios SET codigo_qr = ? WHERE id_usuario = ?')->execute([generarCodigoQrUsuario($nuevoId), $nuevoId]);
                $pdo->prepare(
                    'INSERT INTO configuracion_ausencia (id_usuario, ausencia_activa, mensaje_ausencia, hora_inicio_atencion, hora_fin_atencion, cooldown_minutos)
                     VALUES (?, 1, "Hola, en este momento estoy en sesión de entrenamiento. Te respondo en cuanto me desocupe.", "07:00:00", "21:00:00", 240)'
                )->execute([$nuevoId]);

                setFlash('exito', 'Coach "' . $nombre . '" registrado exitosamente.');
                header('Location: admin.php#usuarios');
                exit;
            }
        }
    } elseif ($accion === 'cambiar_estado_usuario') {
        $idU    = filter_var($_POST['id_usuario'] ?? 0, FILTER_VALIDATE_INT);
        $estado = trim($_POST['nuevo_estado'] ?? '');
        if ($idU !== false && $idU > 0 && $idU !== (int)usuarioActual()['id_usuario'] && in_array($estado, ['activo', 'prueba', 'vencido', 'inactivo'], true)) {
            $pdo->prepare('UPDATE usuarios SET estado_cuenta = ?, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_usuario = ?')
                ->execute([$estado, $idU]);
            setFlash('exito', 'Estado de cuenta actualizado correctamente.');
            header('Location: admin.php#usuarios');
            exit;
        }
    } elseif ($accion === 'ejecutar_cron_vencimientos') {
        $generadas = NotificacionService::revisarVencimientosSuscripciones($pdo);
        setFlash('exito', 'Revisión automática ejecutada: se generaron ' . $generadas . ' notificación(es) nueva(s) de vencimiento.');
        header('Location: admin.php');
        exit;
    }
}

// KPIs Financieros y Operativos
$totalAtletasActivos = (int)$pdo->query('SELECT COUNT(*) FROM usuarios WHERE id_rol = 1 AND estado_cuenta IN ("activo", "prueba")')->fetchColumn();
$ingresosVerificados = (float)($pdo->query('SELECT COALESCE(SUM(monto), 0) FROM pagos WHERE verificado = 1')->fetchColumn() ?: 0);
$pagosPendientesCnt  = (int)$pdo->query('SELECT COUNT(*) FROM pagos WHERE verificado = 0')->fetchColumn();
$stockBajoCnt        = (int)$pdo->query('SELECT COUNT(*) FROM productos WHERE stock <= 10')->fetchColumn();

// Pagos pendientes de validación
$pagosPendientes = $pdo->query(
    'SELECT p.*, u.nombre_completo
     FROM pagos p
     INNER JOIN usuarios u ON p.id_usuario = u.id_usuario
     WHERE p.verificado = 0
     ORDER BY p.fecha_pago DESC, p.id_pago DESC'
)->fetchAll();

// Inventario y categorías
$categorias = $pdo->query('SELECT * FROM categorias_producto ORDER BY nombre_categoria ASC')->fetchAll();
$productos = $pdo->query(
    'SELECT p.*, c.nombre_categoria FROM productos p INNER JOIN categorias_producto c ON p.id_categoria = c.id_categoria ORDER BY p.id_producto ASC'
)->fetchAll();

// Usuarios del sistema
$usuariosLista = $pdo->query(
    'SELECT u.id_usuario, u.nombre_completo, u.email, u.codigo_qr, u.estado_cuenta, u.intentos_fallidos, r.nombre_rol
     FROM usuarios u
     INNER JOIN roles r ON u.id_rol = r.id_rol
     ORDER BY u.id_rol DESC, u.nombre_completo ASC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rudo's Gym - Panel de Administración</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <header class="seccion contenedor">
        <h1>🛡️ Panel de Administración — Rudo's Gym</h1>
        <p>Control de recepción por QR, aprobación de pagos, inventario de tienda, alta de coaches y alertas automatizadas.</p>
        <hr>
    </header>

    <main>
        <div class="contenedor">
            <?= mostrarFlash() ?>
            <?php if (!empty($errores)): ?>
                <div class="alerta alerta-error">
                    <?php foreach ($errores as $err): ?>
                        <p><?= e($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- KPIs Financieros y Operativos -->
        <section class="seccion contenedor texto-centro">
            <div class="grid-stats">
                <article class="stat-card">
                    <p class="stat-numero"><?= $totalAtletasActivos ?></p>
                    <p class="stat-label">SOCIOS ACTIVOS</p>
                </article>
                <article class="stat-card">
                    <p class="stat-numero">$<?= number_format($ingresosVerificados, 0) ?></p>
                    <p class="stat-label">INGRESOS VERIFICADOS</p>
                </article>
                <article class="stat-card">
                    <p class="stat-numero"><?= $pagosPendientesCnt ?></p>
                    <p class="stat-label">PAGOS POR VALIDAR</p>
                </article>
                <article class="stat-card">
                    <p class="stat-numero"><?= $stockBajoCnt ?></p>
                    <p class="stat-label">STOCK BAJO (&le;10)</p>
                </article>
            </div>

            <form action="admin.php" method="post" class="margen-arriba-sm">
                <?= campoCsrf() ?>
                <input type="hidden" name="accion" value="ejecutar_cron_vencimientos">
                <button type="submit" class="boton-dorado boton-pequeno">⏰ EJECUTAR REVISIÓN DE VENCIMIENTOS (CRON)</button>
            </form>
        </section>

        <!-- Check-In por Código QR en Recepción -->
        <section class="seccion seccion-oscura">
            <div class="contenedor">
                <h2>📱 Check-In de Recepción por Código QR</h2>
                <p class="texto-gris">Escanea o ingresa el código QR del socio (ej. <code>RG-QR-ATLETA003</code>) para validar su vigencia y sumar asistencia automáticamente.</p>

                <?php if ($resultadoQr !== null): ?>
                    <div class="alerta <?= $resultadoQr['ok'] ? 'alerta-exito' : 'alerta-aviso' ?>">
                        <p><strong><?= e($resultadoQr['mensaje']) ?></strong></p>
                    </div>
                <?php endif; ?>

                <form action="admin.php" method="post" class="barra-filtros">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="checkin_qr">
                    <input type="text" name="codigo_qr" placeholder="Ej. RG-QR-ATLETA003" required>
                    <button type="submit" class="boton-pequeno">VALIDAR ACCESO Y ASISTENCIA</button>
                </form>
            </div>
        </section>

        <!-- Cola de Validación de Pagos -->
        <section class="seccion contenedor" id="pagos-pendientes">
            <h2>💳 Comprobantes de Pago Pendientes de Verificación</h2>
            <?php if (!empty($pagosPendientes)): ?>
                <div class="tabla-responsive">
                    <table class="tabla-datos">
                        <thead>
                            <tr><th>Fecha</th><th>Folio</th><th>Cliente</th><th>Concepto</th><th>Monto</th><th>Ref / Comprobante</th><th>Acción</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pagosPendientes as $pp): ?>
                                <tr>
                                    <td><?= e(date('d/m/Y', strtotime($pp['fecha_pago']))) ?></td>
                                    <td><code><?= e($pp['folio_ticket']) ?></code></td>
                                    <td><strong><?= e($pp['nombre_completo']) ?></strong></td>
                                    <td><?= e($pp['concepto']) ?></td>
                                    <td><strong>$<?= number_format((float)$pp['monto'], 2) ?></strong></td>
                                    <td>
                                        <?= e($pp['referencia_bancaria'] ?? '—') ?>
                                        <?php if (!empty($pp['comprobante_archivo'])): ?>
                                            <br><a href="<?= e($pp['comprobante_archivo']) ?>" target="_blank" rel="noopener">📎 Ver archivo</a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form action="admin.php" method="post" class="form-inline">
                                            <?= campoCsrf() ?>
                                            <input type="hidden" name="accion" value="aprobar_pago">
                                            <input type="hidden" name="id_pago" value="<?= (int)$pp['id_pago'] ?>">
                                            <button type="submit" class="boton-dorado boton-xs">✓ Aprobar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="texto-verde">✓ Todos los pagos registrados se encuentran verificados.</p>
            <?php endif; ?>
        </section>

        <!-- CRUD Inventario de Tienda -->
        <section class="seccion seccion-media" id="inventario">
            <div class="contenedor">
                <h2>🛒 Gestión de Inventario de Tienda (CRUD)</h2>
                <div class="tabla-responsive">
                    <table class="tabla-datos">
                        <thead>
                            <tr><th>Producto</th><th>Categoría</th><th>Precio (MXN)</th><th>Stock</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productos as $pr): ?>
                                <tr>
                                    <td><strong><?= e($pr['nombre_producto']) ?></strong></td>
                                    <td><?= e($pr['nombre_categoria']) ?></td>
                                    <td colspan="2">
                                        <form action="admin.php" method="post" class="meta-form-update">
                                            <?= campoCsrf() ?>
                                            <input type="hidden" name="accion" value="actualizar_producto">
                                            <input type="hidden" name="id_producto" value="<?= (int)$pr['id_producto'] ?>">
                                            <input type="number" step="0.01" name="precio_unitario" value="<?= e((string)$pr['precio_unitario']) ?>" aria-label="Precio" required>
                                            <input type="number" step="1" min="0" name="stock" value="<?= (int)$pr['stock'] ?>" aria-label="Stock" required>
                                            <button type="submit" class="boton-dorado boton-xs">Guardar</button>
                                        </form>
                                    </td>
                                    <td>
                                        <form action="admin.php" method="post" class="form-inline" onsubmit="return confirmarAccion('¿Eliminar este producto del catálogo?');">
                                            <?= campoCsrf() ?>
                                            <input type="hidden" name="accion" value="eliminar_producto">
                                            <input type="hidden" name="id_producto" value="<?= (int)$pr['id_producto'] ?>">
                                            <button type="submit" class="boton-secundario boton-xs">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <h2 class="margen-arriba">Agregar Nuevo Producto</h2>
                <form class="formulario formulario-ancho" action="admin.php" method="post">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="crear_producto">
                    <div class="grid-dos-columnas">
                        <div>
                            <label for="adm-prod-nombre">Nombre del Producto</label>
                            <input type="text" id="adm-prod-nombre" name="nombre_producto" placeholder="Ej. Creatina Monohidratada 300g" required>
                        </div>
                        <div>
                            <label for="adm-prod-cat">Categoría</label>
                            <select id="adm-prod-cat" name="id_categoria">
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?= (int)$c['id_categoria'] ?>"><?= e($c['nombre_categoria']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid-dos-columnas">
                        <div>
                            <label for="adm-prod-precio">Precio Unitario (MXN)</label>
                            <input type="number" step="0.01" id="adm-prod-precio" name="precio_unitario" placeholder="490.00" required>
                        </div>
                        <div>
                            <label for="adm-prod-stock">Stock Inicial</label>
                            <input type="number" step="1" min="0" id="adm-prod-stock" name="stock" value="20" required>
                        </div>
                    </div>
                    <label for="adm-prod-desc">Descripción</label>
                    <input type="text" id="adm-prod-desc" name="descripcion" placeholder="Descripción breve del artículo" required>
                    <button type="submit">AGREGAR PRODUCTO</button>
                </form>
            </div>
        </section>

        <!-- Alta de Coaches y Control de Usuarios -->
        <section class="seccion contenedor" id="usuarios">
            <h2>👥 Usuarios, Roles y Alta de Coaches</h2>
            <div class="tabla-responsive">
                <table class="tabla-datos">
                    <thead>
                        <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Código QR</th><th>Estado</th><th>Cambiar Estado</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuariosLista as $ul): ?>
                            <tr>
                                <td><strong><?= e($ul['nombre_completo']) ?></strong></td>
                                <td><?= e($ul['email']) ?></td>
                                <td><?= e($ul['nombre_rol']) ?></td>
                                <td><code><?= e($ul['codigo_qr'] ?? '—') ?></code></td>
                                <td><span class="badge <?= $ul['estado_cuenta'] === 'activo' ? 'badge-activo' : ($ul['estado_cuenta'] === 'inactivo' ? 'badge-vencido' : 'badge-pendiente') ?>"><?= e(strtoupper($ul['estado_cuenta'])) ?></span></td>
                                <td>
                                    <?php if ((int)$ul['id_usuario'] !== (int)usuarioActual()['id_usuario']): ?>
                                        <form action="admin.php" method="post" class="meta-form-update">
                                            <?= campoCsrf() ?>
                                            <input type="hidden" name="accion" value="cambiar_estado_usuario">
                                            <input type="hidden" name="id_usuario" value="<?= (int)$ul['id_usuario'] ?>">
                                            <select name="nuevo_estado" aria-label="Estado">
                                                <option value="activo" <?= $ul['estado_cuenta'] === 'activo' ? 'selected' : '' ?>>Activo</option>
                                                <option value="prueba" <?= $ul['estado_cuenta'] === 'prueba' ? 'selected' : '' ?>>Prueba</option>
                                                <option value="vencido" <?= $ul['estado_cuenta'] === 'vencido' ? 'selected' : '' ?>>Vencido</option>
                                                <option value="inactivo" <?= $ul['estado_cuenta'] === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                                            </select>
                                            <button type="submit" class="boton-secundario boton-xs">Aplicar</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="texto-gris texto-pequeno">Tu cuenta</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h2 class="margen-arriba">Registrar Nuevo Coach</h2>
            <form class="formulario formulario-ancho" action="admin.php" method="post">
                <?= campoCsrf() ?>
                <input type="hidden" name="accion" value="crear_coach">
                <div class="grid-dos-columnas">
                    <div>
                        <label for="coach-nombre">Nombre del Coach</label>
                        <input type="text" id="coach-nombre" name="nombre_coach" placeholder="Ej. Coach Alejandro Ruiz" required>
                    </div>
                    <div>
                        <label for="coach-email">Correo Electrónico</label>
                        <input type="email" id="coach-email" name="email_coach" placeholder="alejandro@rudosgym.com" required>
                    </div>
                </div>
                <div class="grid-dos-columnas">
                    <div>
                        <label for="coach-tel">Teléfono</label>
                        <input type="tel" id="coach-tel" name="telefono_coach" placeholder="+52 614 900 5566">
                    </div>
                    <div>
                        <label for="coach-pass">Contraseña Inicial (mín. 8 caracteres)</label>
                        <input type="password" id="coach-pass" name="password_coach" placeholder="Mínimo 8 caracteres" required>
                    </div>
                </div>
                <label for="coach-bio">Especialidad / Biografía</label>
                <input type="text" id="coach-bio" name="bio_coach" placeholder="Especialista en powerlifting y acondicionamiento funcional">
                <button type="submit">DAR DE ALTA COACH</button>
            </form>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
