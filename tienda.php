<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requerirLogin();

$pdo = obtenerConexion();
$paginaActiva = 'tienda';
$idUsuario = (int)usuarioActual()['id_usuario'];
$errores = [];

if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Procesar acciones POST (Carrito en sesión + Crear Pedido + Cancelar/Eliminar Pedido)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad inválido.';
    } elseif ($accion === 'agregar_carrito') {
        $idProd = filter_var($_POST['id_producto'] ?? 0, FILTER_VALIDATE_INT);
        if ($idProd !== false && $idProd > 0) {
            $stmtP = $pdo->prepare('SELECT id_producto, nombre_producto, precio_unitario, stock FROM productos WHERE id_producto = ? LIMIT 1');
            $stmtP->execute([$idProd]);
            $prod = $stmtP->fetch();

            if ($prod && (int)$prod['stock'] > 0) {
                $actualEnCarrito = (int)($_SESSION['carrito'][$idProd]['cantidad'] ?? 0);
                if ($actualEnCarrito + 1 > (int)$prod['stock']) {
                    setFlash('aviso', 'No hay más existencias disponibles de "' . $prod['nombre_producto'] . '".');
                } else {
                    $_SESSION['carrito'][$idProd] = [
                        'id_producto'     => (int)$prod['id_producto'],
                        'nombre_producto' => $prod['nombre_producto'],
                        'precio_unitario' => (float)$prod['precio_unitario'],
                        'cantidad'        => $actualEnCarrito + 1,
                    ];
                    setFlash('exito', '🛒 "' . $prod['nombre_producto'] . '" agregado al carrito.');
                }
            } else {
                setFlash('error', 'Producto agotado o no disponible.');
            }
        }
        header('Location: tienda.php#carrito');
        exit;
    } elseif ($accion === 'quitar_item') {
        $idProd = filter_var($_POST['id_producto'] ?? 0, FILTER_VALIDATE_INT);
        if ($idProd !== false && isset($_SESSION['carrito'][$idProd])) {
            unset($_SESSION['carrito'][$idProd]);
            setFlash('exito', 'Artículo removido del carrito.');
        }
        header('Location: tienda.php#carrito');
        exit;
    } elseif ($accion === 'vaciar_carrito') {
        $_SESSION['carrito'] = [];
        setFlash('aviso', 'El carrito de compras fue vaciado.');
        header('Location: tienda.php#carrito');
        exit;
    } elseif ($accion === 'confirmar_pedido') {
        // CREATE: Guardar orden y detalle_pedidos en MySQL descontando stock
        $nombreEnvio    = trim($_POST['nombre_envio'] ?? '');
        $direccionEnvio = trim($_POST['direccion_envio'] ?? '');
        $telefonoEnvio  = trim($_POST['telefono_envio'] ?? '');
        $metodoEnvio    = trim($_POST['metodo_envio'] ?? 'gratis');

        if (empty($_SESSION['carrito'])) {
            $errores[] = 'Tu carrito está vacío. Agrega al menos un producto antes de confirmar.';
        }
        if ($nombreEnvio === '' || mb_strlen($nombreEnvio) < 3) {
            $errores[] = 'Ingresa el nombre completo de quien recibe el pedido.';
        }
        if ($direccionEnvio === '' || mb_strlen($direccionEnvio) < 8) {
            $errores[] = 'Ingresa una dirección de entrega válida.';
        }
        if ($telefonoEnvio === '' || strlen(preg_replace('/\D+/', '', $telefonoEnvio)) < 10) {
            $errores[] = 'Ingresa un teléfono de contacto válido (mínimo 10 dígitos).';
        }
        if (!in_array($metodoEnvio, ['gratis', 'local', 'nacional'], true)) {
            $errores[] = 'Selecciona un método de envío válido.';
        }

        if (empty($errores)) {
            $costoEnvio = 0.0;
            if ($metodoEnvio === 'local') {
                $costoEnvio = 50.0;
            } elseif ($metodoEnvio === 'nacional') {
                $costoEnvio = 120.0;
            }

            try {
                $pdo->beginTransaction();

                // Recalcular precios reales desde la base de datos y verificar stock
                $subtotalReal = 0.0;
                $itemsValidados = [];
                $stmtCheck = $pdo->prepare('SELECT id_producto, nombre_producto, precio_unitario, stock FROM productos WHERE id_producto = ? FOR UPDATE');

                foreach ($_SESSION['carrito'] as $item) {
                    $stmtCheck->execute([(int)$item['id_producto']]);
                    $dbProd = $stmtCheck->fetch();
                    $cant = (int)$item['cantidad'];

                    if (!$dbProd || (int)$dbProd['stock'] < $cant) {
                        throw new RuntimeException('Stock insuficiente para ' . ($item['nombre_producto'] ?? 'producto'));
                    }
                    $sub = (float)$dbProd['precio_unitario'] * $cant;
                    $subtotalReal += $sub;
                    $itemsValidados[] = [
                        'id_producto'     => (int)$dbProd['id_producto'],
                        'cantidad'        => $cant,
                        'precio_unitario' => (float)$dbProd['precio_unitario'],
                        'subtotal'        => $sub,
                    ];
                }

                $totalFinal = $subtotalReal + $costoEnvio;
                $folioOrden = '#RG-' . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

                $insPed = $pdo->prepare(
                    'INSERT INTO pedidos (id_usuario, folio_orden, fecha_pedido, direccion_entrega, telefono_contacto, metodo_envio, costo_envio, total_pedido, estado_pedido)
                     VALUES (?, ?, CURDATE(), ?, ?, ?, ?, ?, "en_proceso")'
                );
                $insPed->execute([$idUsuario, $folioOrden, $direccionEnvio, $telefonoEnvio, $metodoEnvio, $costoEnvio, $totalFinal]);
                $idPedidoNuevo = (int)$pdo->lastInsertId();

                $insDet = $pdo->prepare(
                    'INSERT INTO detalle_pedidos (id_pedido, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)'
                );
                $updStock = $pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id_producto = ?');

                foreach ($itemsValidados as $iv) {
                    $insDet->execute([$idPedidoNuevo, $iv['id_producto'], $iv['cantidad'], $iv['precio_unitario'], $iv['subtotal']]);
                    $updStock->execute([$iv['cantidad'], $iv['id_producto']]);
                }

                $pdo->commit();
                $_SESSION['carrito'] = [];
                setFlash('exito', '✓ ¡Pedido ' . $folioOrden . ' confirmado por $' . number_format($totalFinal, 2) . ' MXN! Se descontó el inventario automáticamente.');
                header('Location: tienda.php#mis-pedidos');
                exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errores[] = 'No se pudo confirmar el pedido: ' . $ex->getMessage();
            }
        }
    } elseif ($accion === 'cancelar_pedido') {
        // UPDATE: Cancelar pedido en proceso y devolver stock
        $idPed = filter_var($_POST['id_pedido'] ?? 0, FILTER_VALIDATE_INT);
        if ($idPed !== false && $idPed > 0) {
            try {
                $pdo->beginTransaction();
                $stmtP = $pdo->prepare('SELECT id_pedido FROM pedidos WHERE id_pedido = ? AND id_usuario = ? AND estado_pedido = "en_proceso" LIMIT 1');
                $stmtP->execute([$idPed, $idUsuario]);
                if ($stmtP->fetch()) {
                    $det = $pdo->prepare('SELECT id_producto, cantidad FROM detalle_pedidos WHERE id_pedido = ?');
                    $det->execute([$idPed]);
                    $updSt = $pdo->prepare('UPDATE productos SET stock = stock + ? WHERE id_producto = ?');
                    foreach ($det->fetchAll() as $d) {
                        $updSt->execute([(int)$d['cantidad'], (int)$d['id_producto']]);
                    }
                    $updPed = $pdo->prepare('UPDATE pedidos SET estado_pedido = "cancelado" WHERE id_pedido = ?');
                    $updPed->execute([$idPed]);
                    $pdo->commit();
                    setFlash('aviso', 'El pedido fue cancelado y los productos regresaron al inventario.');
                } else {
                    $pdo->rollBack();
                }
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            }
            header('Location: tienda.php#mis-pedidos');
            exit;
        }
    }
}

// READ por GET: Categorías y filtro de catálogo (?categoria=ID&buscar=TEXTO)
$categorias = $pdo->query('SELECT id_categoria, nombre_categoria FROM categorias_producto ORDER BY nombre_categoria ASC')->fetchAll();
$catFiltro = filter_var($_GET['categoria'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$busqueda  = trim($_GET['buscar'] ?? '');

$sqlProd = 'SELECT p.*, c.nombre_categoria
            FROM productos p
            INNER JOIN categorias_producto c ON p.id_categoria = c.id_categoria
            WHERE 1=1';
$paramsProd = [];

if ($catFiltro > 0) {
    $sqlProd .= ' AND p.id_categoria = ?';
    $paramsProd[] = $catFiltro;
}
if ($busqueda !== '') {
    $sqlProd .= ' AND (p.nombre_producto LIKE ? OR p.descripcion LIKE ?)';
    $paramsProd[] = '%' . $busqueda . '%';
    $paramsProd[] = '%' . $busqueda . '%';
}
$sqlProd .= ' ORDER BY p.id_producto ASC';

$stmtProductos = $pdo->prepare($sqlProd);
$stmtProductos->execute($paramsProd);
$productos = $stmtProductos->fetchAll();

// Calcular subtotal del carrito actual
$subtotalCarrito = 0.0;
$totalPiezas = 0;
foreach ($_SESSION['carrito'] as $ci) {
    $subtotalCarrito += (float)$ci['precio_unitario'] * (int)$ci['cantidad'];
    $totalPiezas += (int)$ci['cantidad'];
}

// READ: Historial de pedidos del usuario
$stmtPedidos = $pdo->prepare(
    'SELECT p.id_pedido, p.folio_orden, p.fecha_pedido, p.total_pedido, p.estado_pedido,
            GROUP_CONCAT(CONCAT(pr.nombre_producto, " x", dp.cantidad) SEPARATOR ", ") AS resumen_productos
     FROM pedidos p
     LEFT JOIN detalle_pedidos dp ON p.id_pedido = dp.id_pedido
     LEFT JOIN productos pr ON dp.id_producto = pr.id_producto
     WHERE p.id_usuario = ?
     GROUP BY p.id_pedido
     ORDER BY p.fecha_pedido DESC, p.id_pedido DESC'
);
$stmtPedidos->execute([$idUsuario]);
$misPedidos = $stmtPedidos->fetchAll();

// Datos de usuario para prellenar envío
$stmtU = $pdo->prepare('SELECT nombre_completo, telefono FROM usuarios WHERE id_usuario = ? LIMIT 1');
$stmtU->execute([$idUsuario]);
$uDatos = $stmtU->fetch();

$iconosProd = ['🥊', '👕', '🥤', '🧺', '🩹', '🏋️', '🧱', '🎒'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rudo's Gym - Tienda Oficial</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main>
        <section class="seccion contenedor">
            <header>
                <h1>Tienda Rudo's Gym</h1>
                <p>Equípate con lo mejor. Artículos oficiales conectados a inventario real en MySQL.</p>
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

            <!-- Filtros por GET + Búsqueda en vivo con ciclo JS -->
            <form action="tienda.php" method="get" class="barra-filtros">
                <input type="text" id="filtro-buscar-tienda" name="buscar" value="<?= e($busqueda) ?>" placeholder="Buscar producto (ej. Guantes, Shaker, Cinturón)...">
                <select name="categoria" aria-label="Filtrar por categoría">
                    <option value="0">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int)$cat['id_categoria'] ?>" <?= $catFiltro === (int)$cat['id_categoria'] ? 'selected' : '' ?>>
                            <?= e($cat['nombre_categoria']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="boton-pequeno">FILTRAR</button>
                <?php if ($catFiltro > 0 || $busqueda !== ''): ?>
                    <a href="tienda.php"><button type="button" class="boton-secundario boton-pequeno">LIMPIAR</button></a>
                <?php endif; ?>
            </form>

            <!-- Catálogo con CSS Grid -->
            <div class="grid-productos" id="catalogo-productos">
                <?php if (!empty($productos)): ?>
                    <?php foreach ($productos as $idx => $p): ?>
                        <article class="producto-card" data-nombre="<?= e(strtolower($p['nombre_producto'] . ' ' . $p['descripcion'])) ?>">
                            <div class="producto-icono-box"><?= $iconosProd[$idx % count($iconosProd)] ?></div>
                            <p class="texto-pequeno texto-gris"><?= e($p['nombre_categoria']) ?></p>
                            <h2><?= e($p['nombre_producto']) ?></h2>
                            <p><?= e($p['descripcion']) ?></p>
                            <p class="producto-precio">$<?= number_format((float)$p['precio_unitario'], 2) ?></p>
                            <p class="texto-pequeno <?= (int)$p['stock'] > 0 ? 'texto-verde' : 'texto-rojo' ?>">
                                <?= (int)$p['stock'] > 0 ? 'Disponibles: ' . (int)$p['stock'] : 'Agotado' ?>
                            </p>
                            <form action="tienda.php" method="post">
                                <?= campoCsrf() ?>
                                <input type="hidden" name="accion" value="agregar_carrito">
                                <input type="hidden" name="id_producto" value="<?= (int)$p['id_producto'] ?>">
                                <button class="boton-pequeno ancho-completo" type="submit" <?= (int)$p['stock'] <= 0 ? 'disabled' : '' ?>>
                                    <?= (int)$p['stock'] > 0 ? 'AGREGAR' : 'AGOTADO' ?>
                                </button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="texto-gris">No se encontraron productos con ese criterio.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Carrito de Compras en Sesión PHP -->
        <section class="seccion seccion-oscura" id="carrito">
            <div class="contenedor">
                <h2>🛒 Tu Carrito</h2>
                <?php if (!empty($_SESSION['carrito'])): ?>
                    <div class="tabla-responsive">
                        <table class="tabla-datos" id="tabla-carrito-items">
                            <thead>
                                <tr><th>Producto</th><th>Cantidad</th><th>Precio Unitario</th><th>Subtotal</th><th>Acción</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_SESSION['carrito'] as $ci):
                                    $subItem = (float)$ci['precio_unitario'] * (int)$ci['cantidad'];
                                ?>
                                    <tr>
                                        <td><?= e($ci['nombre_producto']) ?></td>
                                        <td><?= (int)$ci['cantidad'] ?></td>
                                        <td>$<?= number_format((float)$ci['precio_unitario'], 2) ?></td>
                                        <td><strong>$<?= number_format($subItem, 2) ?></strong></td>
                                        <td>
                                            <form action="tienda.php" method="post" class="form-inline">
                                                <?= campoCsrf() ?>
                                                <input type="hidden" name="accion" value="quitar_item">
                                                <input type="hidden" name="id_producto" value="<?= (int)$ci['id_producto'] ?>">
                                                <button type="submit" class="boton-secundario boton-xs">Quitar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <article class="carrito-resumen" data-subtotal="<?= e((string)$subtotalCarrito) ?>" id="resumen-carrito-box">
                        <p id="carrito-subtotal-texto">
                            <strong>Subtotal (<?= $totalPiezas ?> artículo(s)):</strong> $<?= number_format($subtotalCarrito, 2) ?> MXN |
                            <strong>Envío:</strong> $0.00 MXN
                        </p>
                        <p class="carrito-total" id="carrito-total-texto">Total: $<?= number_format($subtotalCarrito, 2) ?> MXN</p>
                        <div class="acciones-inline margen-arriba-sm">
                            <a href="#seccion-envio"><button type="button">PROCEDER AL PAGO</button></a>
                            <form action="tienda.php" method="post" class="form-inline" onsubmit="return confirmarAccion('¿Vaciar todo tu carrito de compras?');">
                                <?= campoCsrf() ?>
                                <input type="hidden" name="accion" value="vaciar_carrito">
                                <button class="boton-secundario" type="submit">VACIAR CARRITO</button>
                            </form>
                        </div>
                    </article>
                <?php else: ?>
                    <p class="texto-gris">Tu carrito está vacío. Selecciona artículos del catálogo arriba para comenzar.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Información de Envío y Confirmación (CREATE) -->
        <section class="seccion contenedor" id="seccion-envio">
            <h2>Información de Envío</h2>
            <form class="formulario formulario-ancho" id="form-pedido" action="tienda.php" method="post" novalidate>
                <?= campoCsrf() ?>
                <input type="hidden" name="accion" value="confirmar_pedido">

                <label for="nombre-envio">Nombre completo:</label>
                <input type="text" id="nombre-envio" name="nombre_envio" value="<?= e($uDatos['nombre_completo'] ?? '') ?>" placeholder="Ingresa tu nombre y apellidos" required>

                <label for="direccion-envio">Dirección de entrega:</label>
                <input type="text" id="direccion-envio" name="direccion_envio" placeholder="Calle, número, colonia y código postal" required>

                <div class="grid-dos-columnas">
                    <div>
                        <label for="telefono-envio">Teléfono:</label>
                        <input type="tel" id="telefono-envio" name="telefono_envio" value="<?= e($uDatos['telefono'] ?? '') ?>" placeholder="10 dígitos numéricos" required>
                    </div>
                    <div>
                        <label for="metodo-envio">Método de envío:</label>
                        <select id="metodo-envio" name="metodo_envio" onchange="actualizarTotalesCarritoDOM()">
                            <option value="gratis">Recoger en gimnasio - Gratis</option>
                            <option value="local">Envío local - $50.00</option>
                            <option value="nacional">Envío nacional - $120.00</option>
                        </select>
                    </div>
                </div>

                <button class="boton-dorado" type="submit">CONFIRMAR PEDIDO</button>
            </form>

            <aside class="panel-info margen-arriba">
                <h2>Beneficios Exclusivos de Tienda</h2>
                <ul>
                    <li><strong>Descuento para socios:</strong> Miembros con membresía semestral o anual reciben <em>beneficios preferenciales</em>.</li>
                    <li><strong>Retiro inmediato:</strong> Pagos confirmados pueden recogerse el mismo día en mostrador de recepción.</li>
                    <li><strong>Garantía de durabilidad:</strong> Todos los accesorios cuentan con cambio directo por defecto de fábrica en 30 días.</li>
                </ul>
            </aside>
        </section>

        <!-- Historial de Pedidos (READ + UPDATE cancelar) -->
        <section class="seccion seccion-media" id="mis-pedidos">
            <div class="contenedor">
                <h2>Mis Pedidos</h2>
                <?php if (!empty($misPedidos)): ?>
                    <div class="tabla-responsive">
                        <table class="tabla-datos" id="tabla-mis-pedidos">
                            <thead>
                                <tr><th># Orden</th><th>Fecha</th><th>Productos</th><th>Total</th><th>Estado</th><th>Acción</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($misPedidos as $ped):
                                    $badgeP = 'badge-pendiente';
                                    if ($ped['estado_pedido'] === 'entregado') {
                                        $badgeP = 'badge-completado';
                                    } elseif ($ped['estado_pedido'] === 'cancelado') {
                                        $badgeP = 'badge-vencido';
                                    }
                                ?>
                                    <tr>
                                        <td><strong><?= e($ped['folio_orden']) ?></strong></td>
                                        <td><?= e(date('d/m/Y', strtotime($ped['fecha_pedido']))) ?></td>
                                        <td><?= e($ped['resumen_productos'] ?: 'Artículos Rudo\'s Gym') ?></td>
                                        <td><strong>$<?= number_format((float)$ped['total_pedido'], 2) ?></strong></td>
                                        <td><strong class="badge <?= $badgeP ?>"><?= e(strtoupper(str_replace('_', ' ', $ped['estado_pedido']))) ?></strong></td>
                                        <td>
                                            <?php if ($ped['estado_pedido'] === 'en_proceso'): ?>
                                                <form action="tienda.php" method="post" class="form-inline" onsubmit="return confirmarAccion('¿Cancelar este pedido y devolver artículos al stock?');">
                                                    <?= campoCsrf() ?>
                                                    <input type="hidden" name="accion" value="cancelar_pedido">
                                                    <input type="hidden" name="id_pedido" value="<?= (int)$ped['id_pedido'] ?>">
                                                    <button type="submit" class="boton-secundario boton-xs">Cancelar</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="texto-gris texto-pequeno">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="texto-gris">Aún no has realizado pedidos en la tienda.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
