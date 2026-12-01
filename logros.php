<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requerirLogin();

$pdo = obtenerConexion();
$paginaActiva = 'logros';
$idUsuario = (int)usuarioActual()['id_usuario'];
$errores = [];

// Procesar acciones POST (CRUD: Registrar asistencia, Crear meta, Actualizar progreso, Eliminar meta)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad inválido.';
    } elseif ($accion === 'registrar_asistencia') {
        $hoy = date('Y-m-d');
        $stmtR = $pdo->prepare('SELECT * FROM rachas_asistencia WHERE id_usuario = ? LIMIT 1');
        $stmtR->execute([$idUsuario]);
        $racha = $stmtR->fetch();

        if ($racha && $racha['ultima_asistencia'] === $hoy) {
            setFlash('aviso', 'Ya registraste tu asistencia el día de hoy (' . date('d/m/Y') . '). ¡Sigue recuperando!');
            header('Location: logros.php');
            exit;
        }

        if ($racha) {
            $diasSem = (int)$racha['dias_asistidos_semana_actual'] + 1;
            $semanas = (int)$racha['semanas_actuales'];
            if ($diasSem > 7) {
                $diasSem = 1;
            }
            if ($diasSem === 3 || $diasSem === 6) {
                $semanas++;
            }
            $mejor = max((int)$racha['mejor_racha_semanas'], $semanas);

            $upd = $pdo->prepare(
                'UPDATE rachas_asistencia
                 SET semanas_actuales = ?, mejor_racha_semanas = ?, dias_asistidos_semana_actual = ?, ultima_asistencia = ?
                 WHERE id_usuario = ?'
            );
            $upd->execute([$semanas, $mejor, $diasSem, $hoy, $idUsuario]);
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO rachas_asistencia (id_usuario, semanas_actuales, mejor_racha_semanas, dias_asistidos_semana_actual, ultima_asistencia)
                 VALUES (?, 1, 1, 1, ?)'
            );
            $ins->execute([$idUsuario, $hoy]);
        }

        verificarDesbloqueoLogros($pdo, $idUsuario);
        setFlash('exito', '🔥 ¡Asistencia de hoy registrada en MySQL! Mantén tu constancia.');
        header('Location: logros.php');
        exit;
    } elseif ($accion === 'crear_meta') {
        // CREATE: Nueva meta personal
        $titulo      = trim($_POST['titulo_meta'] ?? '');
        $tipo        = trim($_POST['tipo_meta'] ?? '');
        $valInicial  = is_numeric($_POST['valor_inicial'] ?? '') ? (float)$_POST['valor_inicial'] : 0.0;
        $valActual   = is_numeric($_POST['valor_actual'] ?? '') ? (float)$_POST['valor_actual'] : $valInicial;
        $valObjetivo = is_numeric($_POST['valor_objetivo'] ?? '') ? (float)$_POST['valor_objetivo'] : 0.0;
        $fechaLim    = trim($_POST['fecha_limite'] ?? '');
        $descripcion = trim($_POST['descripcion_meta'] ?? '');

        if ($titulo === '' || mb_strlen($titulo) < 3) {
            $errores[] = 'Escribe un título para tu meta (mínimo 3 caracteres).';
        }
        if (!in_array($tipo, ['peso', 'fuerza', 'asistencia', 'medidas', 'otro'], true)) {
            $errores[] = 'Selecciona una categoría de meta válida.';
        }
        if ($valObjetivo <= 0) {
            $errores[] = 'El valor objetivo debe ser un número mayor a 0.';
        }
        if ($fechaLim === '') {
            $errores[] = 'Selecciona una fecha límite.';
        }

        if (empty($errores)) {
            $avance = calcularPorcentajeMeta($valInicial, $valActual, $valObjetivo);
            $completada = $avance >= 100 ? 1 : 0;

            $ins = $pdo->prepare(
                'INSERT INTO metas_personales
                 (id_usuario, titulo_meta, tipo_meta, valor_inicial, valor_actual, valor_objetivo, porcentaje_avance, fecha_limite, descripcion, completada)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $idUsuario, $titulo, $tipo, $valInicial, $valActual, $valObjetivo,
                $avance, $fechaLim,
                $descripcion !== '' ? $descripcion : 'Meta personal de superación en Rudo\'s Gym',
                $completada,
            ]);
            setFlash('exito', '🎯 Nueva meta "' . $titulo . '" creada correctamente.');
            header('Location: logros.php#mis-metas');
            exit;
        }
    } elseif ($accion === 'actualizar_meta') {
        // UPDATE: Actualizar avance de una meta personal
        $idMeta    = filter_var($_POST['id_meta'] ?? 0, FILTER_VALIDATE_INT);
        $nuevoVal  = is_numeric($_POST['nuevo_valor_actual'] ?? '') ? (float)$_POST['nuevo_valor_actual'] : null;

        if ($idMeta !== false && $idMeta > 0 && $nuevoVal !== null) {
            $stmtM = $pdo->prepare('SELECT valor_inicial, valor_objetivo FROM metas_personales WHERE id_meta = ? AND id_usuario = ? LIMIT 1');
            $stmtM->execute([$idMeta, $idUsuario]);
            $metaRow = $stmtM->fetch();

            if ($metaRow) {
                $porcentaje = calcularPorcentajeMeta((float)$metaRow['valor_inicial'], $nuevoVal, (float)$metaRow['valor_objetivo']);
                $completada = $porcentaje >= 100 ? 1 : 0;

                $upd = $pdo->prepare(
                    'UPDATE metas_personales SET valor_actual = ?, porcentaje_avance = ?, completada = ? WHERE id_meta = ? AND id_usuario = ?'
                );
                $upd->execute([$nuevoVal, $porcentaje, $completada, $idMeta, $idUsuario]);
                setFlash('exito', $completada ? '🏆 ¡Meta completada al 100%! Excelente trabajo.' : 'Progreso de meta actualizado al ' . $porcentaje . '%.');
                header('Location: logros.php#mis-metas');
                exit;
            }
        }
        $errores[] = 'No se pudo actualizar el progreso de la meta.';
    } elseif ($accion === 'eliminar_meta') {
        // DELETE: Eliminar meta personal
        $idMeta = filter_var($_POST['id_meta'] ?? 0, FILTER_VALIDATE_INT);
        if ($idMeta !== false && $idMeta > 0) {
            $del = $pdo->prepare('DELETE FROM metas_personales WHERE id_meta = ? AND id_usuario = ?');
            $del->execute([$idMeta, $idUsuario]);
            setFlash('exito', 'Meta personal eliminada correctamente.');
            header('Location: logros.php#mis-metas');
            exit;
        }
    }
}

function calcularPorcentajeMeta(float $inicial, float $actual, float $objetivo): int
{
    if (abs($objetivo - $inicial) < 0.0001) {
        return $actual >= $objetivo ? 100 : 0;
    }
    // Soporta tanto metas de subida (ej. fuerza 60 -> 100) como de bajada (ej. peso 82 -> 75)
    $ratio = ($actual - $inicial) / ($objetivo - $inicial);
    $pct = (int)round($ratio * 100);
    return max(0, min(100, $pct));
}

// READ: Racha de asistencia
$stmtRacha = $pdo->prepare('SELECT * FROM rachas_asistencia WHERE id_usuario = ? LIMIT 1');
$stmtRacha->execute([$idUsuario]);
$racha = $stmtRacha->fetch() ?: [
    'semanas_actuales' => 0,
    'mejor_racha_semanas' => 0,
    'dias_asistidos_semana_actual' => 0,
    'ultima_asistencia' => null,
];
$yaAsistioHoy = ($racha['ultima_asistencia'] === date('Y-m-d'));

// READ: Catálogo de logros con estado de desbloqueo del usuario
$stmtLogros = $pdo->prepare(
    'SELECT lc.id_logro, lc.nombre_logro, lc.descripcion, lc.criterio_desbloqueo, ul.fecha_desbloqueo
     FROM logros_catalogo lc
     LEFT JOIN usuario_logros ul ON lc.id_logro = ul.id_logro AND ul.id_usuario = ?
     ORDER BY (ul.fecha_desbloqueo IS NULL) ASC, lc.id_logro ASC'
);
$stmtLogros->execute([$idUsuario]);
$todosLogros = $stmtLogros->fetchAll();

$logrosDesbloqueados = [];
$logrosBloqueados = [];
foreach ($todosLogros as $lg) {
    if (!empty($lg['fecha_desbloqueo'])) {
        $logrosDesbloqueados[] = $lg;
    } else {
        $logrosBloqueados[] = $lg;
    }
}

$iconosLogro = [
    'Primera Sesión' => '💪',
    'En Llamas'      => '🔥',
    'Disciplinado'   => '📊',
    'Centurión'      => '🏋️',
    'Constancia'     => '⚡',
    'Leyenda'        => '👑',
];

// READ: Metas personales
$stmtMetas = $pdo->prepare('SELECT * FROM metas_personales WHERE id_usuario = ? ORDER BY completada ASC, id_meta DESC');
$stmtMetas->execute([$idUsuario]);
$metas = $stmtMetas->fetchAll();

$diasSemana = ['L', 'M', 'Mi', 'J', 'V', 'S', 'D'];
$diasActivos = (int)$racha['dias_asistidos_semana_actual'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rudo's Gym - Logros y Metas</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <header class="seccion contenedor texto-centro">
        <h1>Logros y Motivación</h1>
        <p>Tu esfuerzo tiene recompensa. Desbloquea logros, mantén tu racha y alcanza tus metas.</p>
        <hr class="hr-acento">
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

        <!-- Racha de Asistencia -->
        <section class="seccion seccion-oscura">
            <div class="contenedor texto-centro">
                <h2>🔥 Racha de Asistencia</h2>
                <article class="racha-contenedor">
                    <p class="racha-numero" id="racha-numero-actual"><?= (int)$racha['semanas_actuales'] ?></p>
                    <p><strong>semanas consecutivas</strong></p>
                    <p class="texto-gris texto-pequeno">Tu mejor racha: <?= (int)$racha['mejor_racha_semanas'] ?> semanas</p>
                </article>

                <div class="semana-flex">
                    <?php foreach ($diasSemana as $idx => $dia):
                        $numeroDia = $idx + 1;
                        $esActivo = $numeroDia <= $diasActivos;
                        $esSiguiente = $numeroDia === ($diasActivos + 1);
                    ?>
                        <div class="dia-pill <?= $esActivo ? 'dia-activo' : ($esSiguiente ? 'dia-hoy' : '') ?>">
                            <span><?= e($dia) ?></span>
                            <strong><?= $esActivo ? '✓' : ($esSiguiente ? 'HOY' : '-') ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="margen-arriba texto-gris" id="mensaje-estado-racha">
                    Llevas <strong><?= $diasActivos ?> día(s) asistidos esta semana</strong>.
                    Asiste al menos <strong>3 días por semana</strong> para sumar rachas.
                </p>

                <form action="logros.php" method="post" class="margen-arriba-sm">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="registrar_asistencia">
                    <button type="submit" <?= $yaAsistioHoy ? 'class="boton-secundario"' : '' ?>>
                        <?= $yaAsistioHoy ? '✓ ASISTENCIA DE HOY REGISTRADA' : 'REGISTRAR ASISTENCIA DE HOY' ?>
                    </button>
                </form>
            </div>
        </section>

        <!-- Catálogo de Logros (dinámico desde MySQL) -->
        <section class="seccion contenedor">
            <h2>🏆 Logros Desbloqueados</h2>
            <p>Has desbloqueado <strong><?= count($logrosDesbloqueados) ?> de <?= count($todosLogros) ?></strong> logros disponibles</p>

            <?php if (!empty($logrosDesbloqueados)): ?>
                <div class="grid-logros">
                    <?php foreach ($logrosDesbloqueados as $lg): ?>
                        <article class="logro-card">
                            <p class="logro-icono"><?= $iconosLogro[$lg['nombre_logro']] ?? '🏅' ?></p>
                            <h2><?= e($lg['nombre_logro']) ?></h2>
                            <p><?= e($lg['descripcion']) ?></p>
                            <p class="texto-pequeno texto-verde">✓ <?= e(date('d/m/Y', strtotime($lg['fecha_desbloqueo']))) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="texto-gris">Registra tu primer entrenamiento o asistencia para desbloquear tu primer logro.</p>
            <?php endif; ?>

            <hr>
            <h2>🔒 Logros por Desbloquear</h2>
            <div class="grid-logros">
                <?php foreach ($logrosBloqueados as $lg): ?>
                    <article class="logro-card logro-bloqueado">
                        <p class="logro-icono">🔒</p>
                        <h2><?= e($lg['nombre_logro']) ?></h2>
                        <p><?= e($lg['descripcion']) ?></p>
                        <p class="texto-pequeno"><?= e($lg['criterio_desbloqueo']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Metas Personales (CREATE, READ, UPDATE, DELETE) -->
        <section class="seccion seccion-media" id="mis-metas">
            <div class="contenedor">
                <h2>🎯 Mis Metas Personales</h2>
                <div id="contenedor-metas-lista">
                    <?php if (!empty($metas)): ?>
                        <?php foreach ($metas as $meta):
                            $pct = (int)$meta['porcentaje_avance'];
                            $completada = (bool)$meta['completada'];
                        ?>
                            <article class="meta-item">
                                <div class="meta-header-flex">
                                    <div>
                                        <h2 class="sin-margen-arriba"><?= e($meta['titulo_meta']) ?></h2>
                                        <p>
                                            Categoría: <strong><?= e(strtoupper($meta['tipo_meta'])) ?></strong> ·
                                            Inicio: <?= number_format((float)$meta['valor_inicial'], 1) ?> ·
                                            Actual: <strong><?= number_format((float)$meta['valor_actual'], 1) ?></strong> ·
                                            Meta: <?= number_format((float)$meta['valor_objetivo'], 1) ?> ·
                                            Límite: <?= e(date('d/m/Y', strtotime($meta['fecha_limite']))) ?>
                                        </p>
                                        <?php if (!empty($meta['descripcion'])): ?>
                                            <p class="texto-pequeno texto-gris"><?= e($meta['descripcion']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="meta-porcentaje">
                                        <strong class="<?= $completada ? 'texto-verde' : 'texto-dorado' ?> texto-xl"><?= $pct ?>%</strong>
                                        <?php if ($completada): ?>
                                            <p class="texto-pequeno texto-verde">¡Completada!</p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="meta-barra-fondo">
                                    <div class="meta-barra-progreso <?= $completada ? 'meta-barra-100' : '' ?>" style="width: <?= max(4, $pct) ?>%;"></div>
                                </div>

                                <!-- Controles UPDATE y DELETE de la meta -->
                                <div class="meta-acciones">
                                    <form action="logros.php" method="post" class="meta-form-update">
                                        <?= campoCsrf() ?>
                                        <input type="hidden" name="accion" value="actualizar_meta">
                                        <input type="hidden" name="id_meta" value="<?= (int)$meta['id_meta'] ?>">
                                        <label for="upd-meta-<?= (int)$meta['id_meta'] ?>" class="texto-pequeno">Avance actual:</label>
                                        <input type="number" step="0.1" id="upd-meta-<?= (int)$meta['id_meta'] ?>" name="nuevo_valor_actual" value="<?= e((string)$meta['valor_actual']) ?>" required>
                                        <button type="submit" class="boton-pequeno boton-dorado">ACTUALIZAR</button>
                                    </form>
                                    <form action="logros.php" method="post" class="form-inline" onsubmit="return confirmarAccion('¿Seguro que deseas eliminar esta meta?');">
                                        <?= campoCsrf() ?>
                                        <input type="hidden" name="accion" value="eliminar_meta">
                                        <input type="hidden" name="id_meta" value="<?= (int)$meta['id_meta'] ?>">
                                        <button type="submit" class="boton-secundario boton-pequeno">ELIMINAR</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="texto-gris">Todavía no has creado metas personales. ¡Agrega tu primera meta abajo!</p>
                    <?php endif; ?>
                </div>

                <hr>
                <h2 class="texto-centro">Agregar Nueva Meta</h2>
                <form class="formulario formulario-ancho" id="form-meta" action="logros.php" method="post" novalidate>
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="crear_meta">

                    <label for="titulo-meta">Título de la meta:</label>
                    <input type="text" id="titulo-meta" name="titulo_meta" placeholder="Ej. Sentadillas con 120kg" required>

                    <div class="grid-dos-columnas">
                        <div>
                            <label for="tipo-meta">Tipo de meta:</label>
                            <select id="tipo-meta" name="tipo_meta">
                                <option value="peso">Peso corporal</option>
                                <option value="fuerza">Fuerza</option>
                                <option value="asistencia">Asistencia</option>
                                <option value="medidas">Medidas</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div>
                            <label for="fecha-limite">Fecha límite:</label>
                            <input type="date" id="fecha-limite" name="fecha_limite" required>
                        </div>
                    </div>

                    <div class="grid-tres-columnas">
                        <div>
                            <label for="valor-inicial">Valor inicial:</label>
                            <input type="number" id="valor-inicial" name="valor_inicial" value="0" step="0.1" required>
                        </div>
                        <div>
                            <label for="valor-actual">Valor actual:</label>
                            <input type="number" id="valor-actual" name="valor_actual" value="0" step="0.1" required>
                        </div>
                        <div>
                            <label for="valor-objetivo">Valor objetivo:</label>
                            <input type="number" id="valor-objetivo" name="valor_objetivo" placeholder="Ej. 120" step="0.1" required>
                        </div>
                    </div>

                    <label for="descripcion-meta">Descripción:</label>
                    <textarea id="descripcion-meta" name="descripcion_meta" placeholder="Describe los pasos y entrenamiento previsto..."></textarea>

                    <button type="submit">CREAR META</button>
                </form>
            </div>
        </section>

        <aside class="contenedor">
            <div class="motivacion">
                <p>El dolor que sientes hoy será la fuerza que sentirás mañana. Cada repetición cuenta, cada gota de sudor te acerca a tu mejor versión.</p>
                <p class="autor">— <em>Rudo's Gym</em></p>
            </div>
        </aside>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
