<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/app/Services/ArchivoService.php';
requerirLogin();

$pdo = obtenerConexion();
$paginaActiva = 'suscripcion';
$idUsuario = (int)usuarioActual()['id_usuario'];
$errores = [];

// Catálogo de planes
$planes = $pdo->query('SELECT id_plan, nombre_plan, duracion_meses, precio FROM planes_suscripcion ORDER BY duracion_meses ASC')->fetchAll();

// CREATE / UPDATE: Registrar nuevo pago con comprobante opcional (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'registrar_pago') {
    $idPlan      = filter_var($_POST['id_plan'] ?? 0, FILTER_VALIDATE_INT);
    $metodoPago  = trim($_POST['metodo_pago'] ?? '');
    $referencia  = strtoupper(trim($_POST['referencia'] ?? ''));
    $notas       = trim($_POST['notas'] ?? '');

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad inválido.';
    }
    if ($idPlan === false || $idPlan <= 0) {
        $errores[] = 'Selecciona un plan de suscripción válido.';
    }
    if (!in_array($metodoPago, ['transferencia', 'efectivo', 'tarjeta'], true)) {
        $errores[] = 'Selecciona un método de pago válido.';
    }
    if ($referencia === '' || mb_strlen($referencia) < 4) {
        $errores[] = 'Ingresa un número de referencia o folio de comprobante válido (mínimo 4 caracteres).';
    }

    $rutaComprobante = null;
    if (!empty($_FILES['comprobante']) && ($_FILES['comprobante']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $resUpload = ArchivoService::subirArchivo($_FILES['comprobante'], 'comprobantes', true);
        if ($resUpload['error'] !== null) {
            $errores[] = $resUpload['error'];
        } else {
            $rutaComprobante = $resUpload['ruta'];
        }
    }

    if (empty($errores)) {
        $stmtPlan = $pdo->prepare('SELECT id_plan, nombre_plan, duracion_meses, precio FROM planes_suscripcion WHERE id_plan = ? LIMIT 1');
        $stmtPlan->execute([$idPlan]);
        $planSel = $stmtPlan->fetch();

        if (!$planSel) {
            $errores[] = 'El plan seleccionado no existe.';
        } else {
            try {
                $pdo->beginTransaction();

                $hoy = new DateTimeImmutable('today');
                $nuevaFin = $hoy->modify('+' . (int)$planSel['duracion_meses'] . ' months');
                // Transferencias quedan pendientes (verificado = 0) y NO extienden vigencia hasta que Admin apruebe
                $verificadoInicial = ($metodoPago === 'transferencia') ? 0 : 1;

                $stmtEx = $pdo->prepare('SELECT id_suscripcion FROM suscripciones WHERE id_usuario = ? ORDER BY id_suscripcion DESC LIMIT 1');
                $stmtEx->execute([$idUsuario]);
                $idSusExistente = $stmtEx->fetchColumn();

                if ($verificadoInicial === 1) {
                    if ($idSusExistente) {
                        $pdo->prepare(
                            'UPDATE suscripciones SET id_plan = ?, fecha_inicio = ?, fecha_vencimiento = ?, estado_suscripcion = "activa" WHERE id_suscripcion = ?'
                        )->execute([(int)$planSel['id_plan'], $hoy->format('Y-m-d'), $nuevaFin->format('Y-m-d'), (int)$idSusExistente]);
                        $idSuscripcion = (int)$idSusExistente;
                    } else {
                        $pdo->prepare(
                            'INSERT INTO suscripciones (id_usuario, id_plan, fecha_inicio, fecha_vencimiento, estado_suscripcion) VALUES (?, ?, ?, ?, "activa")'
                        )->execute([$idUsuario, (int)$planSel['id_plan'], $hoy->format('Y-m-d'), $nuevaFin->format('Y-m-d')]);
                        $idSuscripcion = (int)$pdo->lastInsertId();
                    }

                    $pdo->prepare('UPDATE usuarios SET estado_cuenta = "activo" WHERE id_usuario = ?')->execute([$idUsuario]);
                    $_SESSION['usuario']['estado_cuenta'] = 'activo';
                } else {
                    // Transferencia pendiente: no renueva vigencia todavía; solo vincula a la suscripción existente o crea registro en espera
                    if ($idSusExistente) {
                        $idSuscripcion = (int)$idSusExistente;
                    } else {
                        $pdo->prepare(
                            'INSERT INTO suscripciones (id_usuario, id_plan, fecha_inicio, fecha_vencimiento, estado_suscripcion) VALUES (?, ?, ?, ?, "por_vencer")'
                        )->execute([$idUsuario, (int)$planSel['id_plan'], $hoy->format('Y-m-d'), $hoy->format('Y-m-d')]);
                        $idSuscripcion = (int)$pdo->lastInsertId();
                    }
                }

                $folioTicket = 'RG-' . date('Y') . '-' . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

                $pdo->prepare(
                    'INSERT INTO pagos (id_usuario, id_suscripcion, folio_ticket, concepto, monto, metodo_pago, referencia_bancaria, comprobante_archivo, notas, fecha_pago, verificado)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $idUsuario,
                    $idSuscripcion,
                    $folioTicket,
                    $planSel['nombre_plan'],
                    (float)$planSel['precio'],
                    $metodoPago,
                    $referencia,
                    $rutaComprobante,
                    $notas !== '' ? $notas : 'Renovación registrada desde la plataforma web',
                    $hoy->format('Y-m-d'),
                    $verificadoInicial,
                ]);

                $pdo->commit();
                $extraMsg = $verificadoInicial === 0
                    ? ' Tu transferencia quedó pendiente: la vigencia se renovará en cuanto Administración apruebe tu comprobante.'
                    : ' Pago verificado y membresía renovada hasta el ' . $nuevaFin->format('d/m/Y') . '.';
                setFlash($verificadoInicial === 0 ? 'aviso' : 'exito', '¡Pago registrado! Ticket #' . $folioTicket . '.' . $extraMsg);
                header('Location: suscripcion.php?ticket=' . urlencode($folioTicket) . '#ticket-detalle');
                exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Error al registrar pago: ' . $ex->getMessage());
                $errores[] = 'No fue posible registrar el pago. Intenta de nuevo.';
            }
        }
    }
}

// READ: Consultar suscripción actual
$stmtSus = $pdo->prepare(
    'SELECT s.id_suscripcion, s.fecha_inicio, s.fecha_vencimiento, s.estado_suscripcion,
            p.nombre_plan, p.precio, p.duracion_meses,
            DATEDIFF(s.fecha_vencimiento, CURDATE()) AS dias_restantes
     FROM suscripciones s
     INNER JOIN planes_suscripcion p ON s.id_plan = p.id_plan
     WHERE s.id_usuario = ?
     ORDER BY s.fecha_vencimiento DESC LIMIT 1'
);
$stmtSus->execute([$idUsuario]);
$suscripcion = $stmtSus->fetch();

// READ: Historial de pagos
$stmtPagos = $pdo->prepare(
    'SELECT id_pago, folio_ticket, concepto, monto, metodo_pago, referencia_bancaria, comprobante_archivo, notas, fecha_pago, verificado
     FROM pagos
     WHERE id_usuario = ?
     ORDER BY fecha_pago DESC, id_pago DESC'
);
$stmtPagos->execute([$idUsuario]);
$historialPagos = $stmtPagos->fetchAll();

// READ por GET: Ticket seleccionado
$folioSolicitado = trim($_GET['ticket'] ?? '');
$ticketActivo = null;
if ($folioSolicitado !== '') {
    $stmtT = $pdo->prepare(
        'SELECT p.*, s.fecha_inicio, s.fecha_vencimiento
         FROM pagos p
         INNER JOIN suscripciones s ON p.id_suscripcion = s.id_suscripcion
         WHERE p.folio_ticket = ? AND p.id_usuario = ? LIMIT 1'
    );
    $stmtT->execute([$folioSolicitado, $idUsuario]);
    $ticketActivo = $stmtT->fetch() ?: null;
}
if (!$ticketActivo && !empty($historialPagos)) {
    $primerPago = $historialPagos[0];
    $stmtT = $pdo->prepare(
        'SELECT p.*, s.fecha_inicio, s.fecha_vencimiento
         FROM pagos p
         INNER JOIN suscripciones s ON p.id_suscripcion = s.id_suscripcion
         WHERE p.id_pago = ? LIMIT 1'
    );
    $stmtT->execute([(int)$primerPago['id_pago']]);
    $ticketActivo = $stmtT->fetch() ?: null;
}

$diasRestantes = $suscripcion ? (int)$suscripcion['dias_restantes'] : -1;
$claseEstadoBox = '';
$claseBadgeSus  = 'badge-activo';
$textoEstadoSus = 'ACTIVA';
if ($suscripcion) {
    if ($diasRestantes < 0) {
        $claseEstadoBox = 'estado-vencida';
        $claseBadgeSus  = 'badge-vencido';
        $textoEstadoSus = 'VENCIDA';
    } elseif ($diasRestantes <= 7) {
        $claseEstadoBox = 'estado-por-vencer';
        $claseBadgeSus  = 'badge-pendiente';
        $textoEstadoSus = 'PRÓXIMA A VENCER';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rudo's Gym - Mi Suscripción</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main>
        <section class="seccion contenedor">
            <header>
                <h1>Mi Suscripción</h1>
                <p>Gestiona tu membresía, adjunta comprobantes de pago y descarga tus tickets</p>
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

            <!-- Tarjeta de Suscripción Actual -->
            <?php if ($suscripcion): ?>
                <article class="estado-suscripcion <?= $claseEstadoBox ?>" id="estado-suscripcion-actual">
                    <h2><?= e($suscripcion['nombre_plan']) ?></h2>
                    <p><strong>Estado: </strong><strong class="badge <?= $claseBadgeSus ?>"><?= e($textoEstadoSus) ?></strong></p>
                    <p><strong>Inicio:</strong> <?= e(date('d/m/Y', strtotime($suscripcion['fecha_inicio']))) ?></p>
                    <p><strong>Vencimiento:</strong> <?= e(date('d/m/Y', strtotime($suscripcion['fecha_vencimiento']))) ?></p>
                    <p><strong>Precio:</strong> <em>$<?= number_format((float)$suscripcion['precio'], 2) ?> MXN</em></p>
                    <?php if ($diasRestantes > 7): ?>
                        <p class="texto-pequeno texto-verde">Te quedan <?= $diasRestantes ?> días de membresía activa.</p>
                    <?php elseif ($diasRestantes >= 0): ?>
                        <p class="texto-pequeno texto-dorado">Tu suscripción vence en <?= $diasRestantes ?> día(s).</p>
                    <?php else: ?>
                        <p class="texto-pequeno texto-rojo">Tu suscripción venció hace <?= abs($diasRestantes) ?> día(s).</p>
                    <?php endif; ?>
                </article>

                <?php if ($diasRestantes <= 7): ?>
                    <aside class="motivacion" id="alerta-vencimiento">
                        <p>
                            ⚠️ <?= $diasRestantes < 0
                                ? 'Tu suscripción se encuentra vencida. Renueva hoy mismo para reactivar todos tus beneficios y mantener tu racha.'
                                : 'Tu suscripción está próxima a vencer (' . $diasRestantes . ' días restantes). Renueva antes del ' . date('d/m/Y', strtotime($suscripcion['fecha_vencimiento'])) . ' para no perder tu racha.' ?>
                        </p>
                    </aside>
                <?php endif; ?>
            <?php else: ?>
                <aside class="motivacion">
                    <p>⚠️ Aún no cuentas con una suscripción registrada. Registra tu primer pago en el formulario de abajo.</p>
                </aside>
            <?php endif; ?>

            <!-- Historial de Pagos -->
            <h2>Historial de Pagos</h2>
            <?php if (!empty($historialPagos)): ?>
                <div class="tabla-responsive">
                    <table class="tabla-datos" id="tabla-historial-pagos">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Folio</th>
                                <th>Concepto</th>
                                <th>Monto</th>
                                <th>Método</th>
                                <th>Validación</th>
                                <th>Ticket</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historialPagos as $pago): ?>
                                <tr>
                                    <td><?= e(date('d/m/Y', strtotime($pago['fecha_pago']))) ?></td>
                                    <td><code><?= e($pago['folio_ticket']) ?></code></td>
                                    <td><?= e($pago['concepto']) ?></td>
                                    <td><strong>$<?= number_format((float)$pago['monto'], 2) ?></strong></td>
                                    <td><?= e(ucfirst($pago['metodo_pago'])) ?></td>
                                    <td>
                                        <?php if (!empty($pago['verificado'])): ?>
                                            <span class="badge badge-activo">VERIFICADO</span>
                                        <?php else: ?>
                                            <span class="badge badge-pendiente">EN REVISIÓN</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="suscripcion.php?ticket=<?= urlencode($pago['folio_ticket']) ?>#ticket-detalle">
                                            Ver ticket
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="texto-gris">Todavía no hay pagos registrados en tu historial.</p>
            <?php endif; ?>
        </section>

        <!-- Registro de Nuevo Pago con Carga Segura de Comprobante (POST) -->
        <section class="seccion seccion-media">
            <div class="contenedor texto-centro">
                <h2>Registrar Pago / Renovar Plan</h2>
                <p class="texto-gris">Registra tu pago y adjunta tu comprobante (JPG, PNG, WEBP o PDF · máx. 2 MB)</p>
                <hr class="hr-acento">

                <form class="formulario" id="form-pago" action="suscripcion.php" method="post" enctype="multipart/form-data" novalidate>
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="registrar_pago">

                    <label for="tipo-plan">Tipo de Plan</label>
                    <select id="tipo-plan" name="id_plan">
                        <?php foreach ($planes as $pl): ?>
                            <option value="<?= (int)$pl['id_plan'] ?>" <?= (int)$pl['duracion_meses'] === 3 ? 'selected' : '' ?>>
                                <?= e($pl['nombre_plan']) ?> — $<?= number_format((float)$pl['precio'], 2) ?> MXN
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="metodo-pago">Método de Pago</label>
                    <select id="metodo-pago" name="metodo_pago">
                        <option value="transferencia">Transferencia bancaria SPEI (requiere validación)</option>
                        <option value="efectivo">Efectivo en recepción</option>
                        <option value="tarjeta">Tarjeta de crédito / débito</option>
                    </select>

                    <label for="referencia">Número de Referencia</label>
                    <input type="text" id="referencia" name="referencia" placeholder="Ej. SPEI-98347102" required>

                    <label for="comprobante">Comprobante de Pago (Opcional · JPG/PNG/PDF)</label>
                    <input type="file" id="comprobante" name="comprobante" accept="image/jpeg,image/png,image/webp,application/pdf">

                    <label for="notas">Notas Adicionales</label>
                    <textarea id="notas" name="notas" placeholder="Detalles u observaciones sobre el pago realizado..."></textarea>

                    <button type="submit">REGISTRAR PAGO</button>
                </form>
            </div>
        </section>

        <!-- Ticket de Pago Visual -->
        <section class="seccion contenedor">
            <?php if ($ticketActivo): ?>
                <article class="ticket" id="ticket-detalle">
                    <h2>🎫 Ticket de Pago</h2>
                    <hr>
                    <p><strong>Rudo's Gym</strong></p>
                    <p>Ticket #<?= e($ticketActivo['folio_ticket']) ?></p>
                    <?php if (!empty($ticketActivo['referencia_bancaria'])): ?>
                        <p class="texto-pequeno texto-gris">Ref: <?= e($ticketActivo['referencia_bancaria']) ?></p>
                    <?php endif; ?>
                    <hr>
                    <p><strong>Cliente:</strong> <?= e(usuarioActual()['nombre_completo']) ?></p>
                    <p><strong>Concepto:</strong> <?= e($ticketActivo['concepto']) ?></p>
                    <p><strong>Monto:</strong> <em>$<?= number_format((float)$ticketActivo['monto'], 2) ?> MXN</em></p>
                    <p><strong>Método:</strong> <?= e(ucfirst($ticketActivo['metodo_pago'])) ?></p>
                    <p><strong>Fecha:</strong> <?= e(date('d/m/Y', strtotime($ticketActivo['fecha_pago']))) ?></p>
                    <?php if (!empty($ticketActivo['comprobante_archivo'])): ?>
                        <p class="texto-pequeno">
                            <a href="<?= e($ticketActivo['comprobante_archivo']) ?>" target="_blank" rel="noopener">📎 Ver comprobante adjunto</a>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($ticketActivo['notas'])): ?>
                        <p class="texto-pequeno"><strong>Notas:</strong> <?= e($ticketActivo['notas']) ?></p>
                    <?php endif; ?>
                    <hr>
                    <p class="texto-pequeno texto-gris">
                        Vigencia: <?= e(date('d/m/Y', strtotime($ticketActivo['fecha_inicio']))) ?> -
                        <?= e(date('d/m/Y', strtotime($ticketActivo['fecha_vencimiento']))) ?>
                    </p>
                    <?php if (!empty($ticketActivo['verificado'])): ?>
                        <p class="texto-pequeno texto-verde">✓ Pago verificado por Rudo's Gym</p>
                    <?php else: ?>
                        <p class="texto-pequeno texto-dorado">⏳ Pendiente de verificación en Administración</p>
                    <?php endif; ?>
                </article>
            <?php else: ?>
                <article class="ticket" id="ticket-detalle">
                    <h2>🎫 Ticket de Pago</h2>
                    <hr>
                    <p class="texto-gris">Cuando registres un pago aparecerá aquí tu comprobante oficial.</p>
                </article>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
