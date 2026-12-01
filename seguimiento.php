<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requerirLogin();

$pdo = obtenerConexion();
$paginaActiva = 'seguimiento';
$idUsuarioLogueado = (int)usuarioActual()['id_usuario'];
$errores = [];

// Permitir al Coach inspeccionar el seguimiento de un cliente vía GET (?cliente=ID)
$idObjetivo = $idUsuarioLogueado;
$viendoOtroCliente = false;
$nombreObjetivo = usuarioActual()['nombre_completo'];

if (esCoach() && isset($_GET['cliente'])) {
    $idGet = filter_var($_GET['cliente'], FILTER_VALIDATE_INT);
    if ($idGet !== false && $idGet > 0 && $idGet !== $idUsuarioLogueado) {
        $stmtCl = $pdo->prepare('SELECT id_usuario, nombre_completo FROM usuarios WHERE id_usuario = ? AND id_rol = 1 LIMIT 1');
        $stmtCl->execute([$idGet]);
        $cl = $stmtCl->fetch();
        if ($cl) {
            $idObjetivo = (int)$cl['id_usuario'];
            $nombreObjetivo = $cl['nombre_completo'];
            $viendoOtroCliente = true;
        }
    }
}

// Procesar acciones POST (solo sobre el propio usuario para proteger la integridad de datos)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$viendoOtroCliente) {
    $accion = $_POST['accion'] ?? '';

    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad inválido.';
    } elseif ($accion === 'guardar_medidas') {
        // CREATE: Guardar medidas corporales y calcular IMC en servidor
        $peso      = is_numeric($_POST['peso'] ?? '') ? (float)$_POST['peso'] : 0.0;
        $altura    = filter_var($_POST['altura'] ?? 180, FILTER_VALIDATE_INT);
        $pecho     = is_numeric($_POST['pecho'] ?? '') ? (float)$_POST['pecho'] : null;
        $cintura   = is_numeric($_POST['cintura'] ?? '') ? (float)$_POST['cintura'] : null;
        $cadera    = is_numeric($_POST['cadera'] ?? '') ? (float)$_POST['cadera'] : null;
        $bicepIzq  = is_numeric($_POST['bicep_izq'] ?? '') ? (float)$_POST['bicep_izq'] : null;
        $bicepDer  = is_numeric($_POST['bicep_der'] ?? '') ? (float)$_POST['bicep_der'] : null;
        $musloIzq  = is_numeric($_POST['muslo_izq'] ?? '') ? (float)$_POST['muslo_izq'] : null;
        $musloDer  = is_numeric($_POST['muslo_der'] ?? '') ? (float)$_POST['muslo_der'] : null;
        $obs       = trim($_POST['observaciones'] ?? '');

        if ($peso < 25.0 || $peso > 300.0) {
            $errores[] = 'Ingresa un peso corporal válido (entre 25 y 300 kg).';
        }
        if ($altura === false || $altura < 100 || $altura > 250) {
            $errores[] = 'Ingresa una altura válida en centímetros (entre 100 y 250 cm).';
        }

        if (empty($errores)) {
            $alturaM = $altura / 100.0;
            $imc = round($peso / ($alturaM * $alturaM), 1);

            $ins = $pdo->prepare(
                'INSERT INTO medidas_corporales
                 (id_usuario, fecha_registro, peso_kg, altura_cm, imc_calculado, pecho_cm, cintura_cm, cadera_cm, bicep_izq_cm, bicep_der_cm, muslo_izq_cm, muslo_der_cm, observaciones)
                 VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $idUsuarioLogueado, $peso, $altura, $imc,
                $pecho, $cintura, $cadera, $bicepIzq, $bicepDer, $musloIzq, $musloDer,
                $obs !== '' ? $obs : 'Control antropométrico registrado',
            ]);
            verificarDesbloqueoLogros($pdo, $idUsuarioLogueado);
            setFlash('exito', 'Medidas corporales guardadas correctamente. Tu IMC calculado es ' . $imc . '.');
            header('Location: seguimiento.php#historial-medidas');
            exit;
        }
    } elseif ($accion === 'eliminar_medida') {
        // DELETE: Eliminar registro de medida corporal propia
        $idMedida = filter_var($_POST['id_medida'] ?? 0, FILTER_VALIDATE_INT);
        if ($idMedida !== false && $idMedida > 0) {
            $del = $pdo->prepare('DELETE FROM medidas_corporales WHERE id_medida = ? AND id_usuario = ?');
            $del->execute([$idMedida, $idUsuarioLogueado]);
            setFlash('exito', 'Registro de medida corporal eliminado.');
            header('Location: seguimiento.php#historial-medidas');
            exit;
        }
    } elseif ($accion === 'registrar_entrenamiento') {
        // CREATE: Registrar sesión de ejercicio
        $idEjercicio = filter_var($_POST['id_ejercicio'] ?? 0, FILTER_VALIDATE_INT);
        $series      = filter_var($_POST['series_completadas'] ?? 0, FILTER_VALIDATE_INT);
        $reps        = filter_var($_POST['repeticiones'] ?? 0, FILTER_VALIDATE_INT);
        $pesoUsado   = is_numeric($_POST['peso_usado'] ?? '') ? (float)$_POST['peso_usado'] : -1.0;
        $notas       = trim($_POST['notas_entreno'] ?? '');

        if ($idEjercicio === false || $idEjercicio <= 0) {
            $errores[] = 'Selecciona un ejercicio válido.';
        }
        if ($series === false || $series < 1 || $series > 30) {
            $errores[] = 'Las series deben ser un número entero entre 1 y 30.';
        }
        if ($reps === false || $reps < 1 || $reps > 200) {
            $errores[] = 'Las repeticiones deben ser un número entero entre 1 y 200.';
        }
        if ($pesoUsado < 0 || $pesoUsado > 600) {
            $errores[] = 'El peso usado debe ser un número válido entre 0 y 600 kg.';
        }

        if (empty($errores)) {
            $ins = $pdo->prepare(
                'INSERT INTO registros_entrenamiento (id_usuario, id_ejercicio, fecha_sesion, series_completadas, repeticiones_promedio, peso_usado_kg, notas_sesion)
                 VALUES (?, ?, CURDATE(), ?, ?, ?, ?)'
            );
            $ins->execute([
                $idUsuarioLogueado, $idEjercicio, $series, $reps, $pesoUsado,
                $notas !== '' ? $notas : 'Sesión completada con buena técnica',
            ]);
            verificarDesbloqueoLogros($pdo, $idUsuarioLogueado);
            $volumen = round($series * $reps * $pesoUsado);
            setFlash('exito', 'Entrenamiento registrado en tu bitácora. Volumen total movido: ' . $volumen . ' kg.');
            header('Location: seguimiento.php#sesiones-registradas');
            exit;
        }
    } elseif ($accion === 'eliminar_entrenamiento') {
        // DELETE: Eliminar registro de entrenamiento propio
        $idEntreno = filter_var($_POST['id_entrenamiento'] ?? 0, FILTER_VALIDATE_INT);
        if ($idEntreno !== false && $idEntreno > 0) {
            $del = $pdo->prepare('DELETE FROM registros_entrenamiento WHERE id_entrenamiento = ? AND id_usuario = ?');
            $del->execute([$idEntreno, $idUsuarioLogueado]);
            setFlash('exito', 'Registro de entrenamiento eliminado.');
            header('Location: seguimiento.php#sesiones-registradas');
            exit;
        }
    }
}

// READ: Historial de medidas
$stmtMed = $pdo->prepare(
    'SELECT * FROM medidas_corporales WHERE id_usuario = ? ORDER BY fecha_registro DESC, id_medida DESC LIMIT 12'
);
$stmtMed->execute([$idObjetivo]);
$historialMedidas = $stmtMed->fetchAll();

$ultima = $historialMedidas[0] ?? null;
$pesoDef   = $ultima ? (float)$ultima['peso_kg'] : 75.0;
$alturaDef = $ultima ? (int)$ultima['altura_cm'] : 175;
$imcDef    = $ultima ? (float)$ultima['imc_calculado'] : round($pesoDef / (($alturaDef / 100) ** 2), 1);
$imcInfo   = clasificarIMC($imcDef);

// Edad real del usuario objetivo
$stmtNac = $pdo->prepare('SELECT fecha_nacimiento FROM usuarios WHERE id_usuario = ? LIMIT 1');
$stmtNac->execute([$idObjetivo]);
$fechaNac = $stmtNac->fetchColumn();
$edadDef = 25;
if ($fechaNac) {
    $edadDef = (int)(new DateTimeImmutable($fechaNac))->diff(new DateTimeImmutable('today'))->y;
}

// READ: Rutina activa y sus ejercicios
$stmtRut = $pdo->prepare(
    'SELECT r.*, c.nombre_completo AS coach_nombre
     FROM rutinas r
     INNER JOIN usuarios c ON r.id_usuario_coach = c.id_usuario
     WHERE r.id_usuario_cliente = ? AND r.activa = 1
     ORDER BY r.fecha_asignacion DESC, r.id_rutina DESC LIMIT 1'
);
$stmtRut->execute([$idObjetivo]);
$rutinaActiva = $stmtRut->fetch();

$ejerciciosRutina = [];
if ($rutinaActiva) {
    $stmtEjRut = $pdo->prepare(
        'SELECT e.nombre_ejercicio, re.series_sugeridas, re.repeticiones_sugeridas, re.peso_sugerido_kg, re.descanso_segundos
         FROM rutina_ejercicios re
         INNER JOIN ejercicios e ON re.id_ejercicio = e.id_ejercicio
         WHERE re.id_rutina = ?
         ORDER BY re.id_rutina_ejercicio ASC'
    );
    $stmtEjRut->execute([(int)$rutinaActiva['id_rutina']]);
    $ejerciciosRutina = $stmtEjRut->fetchAll();
}

// Catálogo de ejercicios para el select
$catalogoEjercicios = $pdo->query('SELECT id_ejercicio, nombre_ejercicio, grupo_muscular FROM ejercicios ORDER BY nombre_ejercicio ASC')->fetchAll();

// READ: Entrenamientos registrados
$stmtEnt = $pdo->prepare(
    'SELECT re.id_entrenamiento, re.fecha_sesion, re.series_completadas, re.repeticiones_promedio, re.peso_usado_kg, re.notas_sesion, e.nombre_ejercicio
     FROM registros_entrenamiento re
     INNER JOIN ejercicios e ON re.id_ejercicio = e.id_ejercicio
     WHERE re.id_usuario = ?
     ORDER BY re.fecha_sesion DESC, re.id_entrenamiento DESC LIMIT 15'
);
$stmtEnt->execute([$idObjetivo]);
$sesionesRegistradas = $stmtEnt->fetchAll();

// Datos para gráfica de barras CSS (orden cronológico ascendente)
$medidasGrafica = array_reverse(array_slice($historialMedidas, 0, 6));
$maxPesoGrafica = 1.0;
foreach ($medidasGrafica as $mg) {
    if ((float)$mg['peso_kg'] > $maxPesoGrafica) {
        $maxPesoGrafica = (float)$mg['peso_kg'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rudo's Gym - Seguimiento Físico</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <header class="seccion contenedor">
        <h1>Seguimiento Físico<?= $viendoOtroCliente ? ' — ' . e($nombreObjetivo) : '' ?></h1>
        <p>
            <?= $viendoOtroCliente
                ? 'Vista de supervisión del Coach. Revisa medidas, evolución e historial de entrenamientos del atleta.'
                : 'Registra tus medidas, entrenamientos y observa tu progreso continuo en tiempo real' ?>
        </p>
        <?php if ($viendoOtroCliente): ?>
            <p><a href="chat.php?con=<?= $idObjetivo ?>">← Volver al Panel del Coach y Chat</a></p>
        <?php endif; ?>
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

        <!-- Calculadora de IMC Interactiva -->
        <section class="seccion-media seccion">
            <div class="contenedor">
                <div class="grid-dos-columnas">
                    <div>
                        <h2>Calculadora de IMC</h2>
                        <form class="formulario ancho-completo" action="#" method="post">
                            <label for="imc-peso">Peso Corporal (kg)</label>
                            <input type="number" id="imc-peso" name="imc_peso" value="<?= e((string)$pesoDef) ?>" step="0.1">

                            <label for="imc-altura">Altura (cm)</label>
                            <input type="number" id="imc-altura" name="imc_altura" value="<?= e((string)$alturaDef) ?>">

                            <label for="imc-edad">Edad (años)</label>
                            <input type="number" id="imc-edad" name="imc_edad" value="<?= e((string)$edadDef) ?>">

                            <button type="button" onclick="calcularIMCUsuario()">CALCULAR IMC</button>
                        </form>
                    </div>
                    <article class="imc-resultado">
                        <p class="imc-numero" id="imc-numero-resultado"><?= number_format($imcDef, 1) ?></p>
                        <p class="imc-categoria <?= $imcInfo['clase'] ?>" id="imc-categoria-resultado"><?= e($imcInfo['categoria']) ?></p>
                        <hr>
                        <p id="imc-explicacion-resultado"><?= e($imcInfo['descripcion']) ?></p>
                        <p class="texto-pequeno texto-gris">IMC = peso(kg) / altura(m)²</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- Gráfica Visual de Progreso (CSS puro, sin librerías externas) -->
        <?php if (!empty($medidasGrafica)): ?>
        <section class="seccion contenedor">
            <h2>📊 Gráfica de Evolución de Peso e IMC</h2>
            <p class="texto-gris">Visualización automática con los últimos <?= count($medidasGrafica) ?> registros guardados en MySQL</p>
            <div class="grafica-contenedor">
                <?php foreach ($medidasGrafica as $mg):
                    $ancho = (int)round(((float)$mg['peso_kg'] / $maxPesoGrafica) * 100);
                ?>
                <div class="grafica-fila">
                    <span class="grafica-etiqueta"><?= e(date('d/m/y', strtotime($mg['fecha_registro']))) ?></span>
                    <div class="grafica-barra-fondo">
                        <div class="grafica-barra-valor" style="width: <?= max(15, $ancho) ?>%;">
                            <?= number_format((float)$mg['peso_kg'], 1) ?> kg · IMC <?= number_format((float)$mg['imc_calculado'], 1) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Registro de Medidas Corporales (CREATE) -->
        <?php if (!$viendoOtroCliente): ?>
        <section class="seccion contenedor">
            <h2>Registrar Medidas Corporales</h2>
            <p>Fecha de registro: <strong><?= date('d/m/Y') ?></strong></p>
            <hr class="hr-acento">

            <form class="formulario formulario-ancho" id="form-medidas" action="seguimiento.php" method="post" novalidate>
                <?= campoCsrf() ?>
                <input type="hidden" name="accion" value="guardar_medidas">

                <div class="grid-dos-columnas">
                    <div>
                        <label for="med-peso">Peso (kg)</label>
                        <input type="number" id="med-peso" name="peso" value="<?= e((string)$pesoDef) ?>" step="0.1" required>
                    </div>
                    <div>
                        <label for="med-altura">Altura (cm)</label>
                        <input type="number" id="med-altura" name="altura" value="<?= e((string)$alturaDef) ?>" step="1" required>
                    </div>
                    <div>
                        <label for="med-pecho">Pecho (cm)</label>
                        <input type="number" id="med-pecho" name="pecho" value="<?= e((string)($ultima['pecho_cm'] ?? '100.0')) ?>" step="0.5">
                    </div>
                    <div>
                        <label for="med-cintura">Cintura (cm)</label>
                        <input type="number" id="med-cintura" name="cintura" value="<?= e((string)($ultima['cintura_cm'] ?? '82.0')) ?>" step="0.5">
                    </div>
                    <div>
                        <label for="med-cadera">Cadera (cm)</label>
                        <input type="number" id="med-cadera" name="cadera" value="<?= e((string)($ultima['cadera_cm'] ?? '98.0')) ?>" step="0.5">
                    </div>
                    <div>
                        <label for="med-bicep-izq">Bícep Izquierdo (cm)</label>
                        <input type="number" id="med-bicep-izq" name="bicep_izq" value="<?= e((string)($ultima['bicep_izq_cm'] ?? '37.0')) ?>" step="0.5">
                    </div>
                    <div>
                        <label for="med-bicep-der">Bícep Derecho (cm)</label>
                        <input type="number" id="med-bicep-der" name="bicep_der" value="<?= e((string)($ultima['bicep_der_cm'] ?? '37.5')) ?>" step="0.5">
                    </div>
                    <div>
                        <label for="med-muslo-izq">Muslo Izquierdo (cm)</label>
                        <input type="number" id="med-muslo-izq" name="muslo_izq" value="<?= e((string)($ultima['muslo_izq_cm'] ?? '58.0')) ?>" step="0.5">
                    </div>
                    <div>
                        <label for="med-muslo-der">Muslo Derecho (cm)</label>
                        <input type="number" id="med-muslo-der" name="muslo_der" value="<?= e((string)($ultima['muslo_der_cm'] ?? '58.5')) ?>" step="0.5">
                    </div>
                </div>

                <label for="observaciones">Observaciones y Sensaciones</label>
                <textarea id="observaciones" name="observaciones" placeholder="Anotaciones sobre recuperación, descanso, nutrición o nivel de fatiga..."></textarea>

                <button type="submit">GUARDAR MEDIDAS</button>
            </form>
        </section>
        <?php endif; ?>

        <!-- Historial de Medidas Corporales (READ + DELETE) -->
        <section class="seccion seccion-oscura" id="historial-medidas">
            <div class="contenedor">
                <h2>Historial de Medidas</h2>
                <p class="texto-gris">Evolución antropométrica almacenada en MySQL</p>
                <?php if (!empty($historialMedidas)): ?>
                    <div class="tabla-responsive">
                        <table class="tabla-datos" id="tabla-historial-medidas">
                            <thead>
                                <tr>
                                    <th>Fecha</th><th>Peso</th><th>Pecho</th><th>Cintura</th><th>Cadera</th><th>Bícep Der.</th><th>IMC</th>
                                    <?php if (!$viendoOtroCliente): ?><th>Acción</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historialMedidas as $med): ?>
                                    <tr>
                                        <td><?= e(date('d/m/Y', strtotime($med['fecha_registro']))) ?></td>
                                        <td><?= number_format((float)$med['peso_kg'], 1) ?> kg</td>
                                        <td><?= $med['pecho_cm'] !== null ? number_format((float)$med['pecho_cm'], 1) . ' cm' : '—' ?></td>
                                        <td><?= $med['cintura_cm'] !== null ? number_format((float)$med['cintura_cm'], 1) . ' cm' : '—' ?></td>
                                        <td><?= $med['cadera_cm'] !== null ? number_format((float)$med['cadera_cm'], 1) . ' cm' : '—' ?></td>
                                        <td><?= $med['bicep_der_cm'] !== null ? number_format((float)$med['bicep_der_cm'], 1) . ' cm' : '—' ?></td>
                                        <td><strong><?= number_format((float)$med['imc_calculado'], 1) ?></strong></td>
                                        <?php if (!$viendoOtroCliente): ?>
                                        <td>
                                            <form action="seguimiento.php" method="post" class="form-inline" onsubmit="return confirmarAccion('¿Eliminar este registro de medidas?');">
                                                <?= campoCsrf() ?>
                                                <input type="hidden" name="accion" value="eliminar_medida">
                                                <input type="hidden" name="id_medida" value="<?= (int)$med['id_medida'] ?>">
                                                <button type="submit" class="boton-secundario boton-xs">Eliminar</button>
                                            </form>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="texto-gris">Aún no existen registros de medidas corporales.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Rutina Actual y Registro de Entrenamiento -->
        <section class="seccion contenedor">
            <h2>Mi Rutina Actual<?= $rutinaActiva ? ' — <em>' . e($rutinaActiva['nombre_rutina']) . '</em>' : '' ?></h2>
            <?php if ($rutinaActiva): ?>
                <p>
                    Asignada por: <strong><?= e($rutinaActiva['coach_nombre']) ?></strong> ·
                    Dificultad: <em><?= e(ucfirst($rutinaActiva['nivel_dificultad'])) ?></em>
                </p>
                <p class="texto-gris"><?= e($rutinaActiva['descripcion_general']) ?></p>

                <?php if (!empty($ejerciciosRutina)): ?>
                    <div class="tabla-responsive">
                        <table class="tabla-datos">
                            <thead>
                                <tr>
                                    <th>Ejercicio</th><th>Series</th><th>Repeticiones</th><th>Peso (kg)</th><th>Descanso</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ejerciciosRutina as $er): ?>
                                    <tr>
                                        <td><?= e($er['nombre_ejercicio']) ?></td>
                                        <td><?= (int)$er['series_sugeridas'] ?></td>
                                        <td><?= (int)$er['repeticiones_sugeridas'] ?></td>
                                        <td><?= number_format((float)$er['peso_sugerido_kg'], 1) ?></td>
                                        <td><?= (int)$er['descanso_segundos'] ?>s</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="texto-gris">No hay una rutina activa asignada actualmente.</p>
            <?php endif; ?>

            <aside class="panel-info">
                <h2>Recomendaciones de Entrenamiento</h2>
                <ol>
                    <li>Completar 10 minutos de movilidad articular dinámica antes de las series pesadas.</li>
                    <li>Mantener una cadencia controlada: 2 segundos en fase excéntrica y 1 en concéntrica.</li>
                    <li>Hidratarse con al menos 1 litro de agua con electrolitos a lo largo del entrenamiento.</li>
                </ol>
            </aside>

            <?php if (!$viendoOtroCliente): ?>
                <h2>Registro de Entrenamiento de Hoy</h2>
                <form class="formulario formulario-ancho" id="form-entrenamiento" action="seguimiento.php" method="post" novalidate>
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="registrar_entrenamiento">

                    <label for="ejercicio">Ejercicio</label>
                    <select id="ejercicio" name="id_ejercicio">
                        <?php foreach ($catalogoEjercicios as $ej): ?>
                            <option value="<?= (int)$ej['id_ejercicio'] ?>">
                                <?= e($ej['nombre_ejercicio']) ?> (<?= e($ej['grupo_muscular']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="grid-tres-columnas">
                        <div>
                            <label for="series-comp">Series Completadas</label>
                            <input type="number" id="series-comp" name="series_completadas" value="4" min="1" required>
                        </div>
                        <div>
                            <label for="reps-comp">Repeticiones Promedio</label>
                            <input type="number" id="reps-comp" name="repeticiones" value="12" min="1" required>
                        </div>
                        <div>
                            <label for="peso-usado">Peso Usado (kg)</label>
                            <input type="number" id="peso-usado" name="peso_usado" value="80" step="0.5" min="0" required>
                        </div>
                    </div>

                    <label for="notas-entreno">Notas de la Sesión</label>
                    <textarea id="notas-entreno" name="notas_entreno" placeholder="Sensaciones en las series efectivas, RPE alcanzado, peso añadido..."></textarea>

                    <button type="submit">REGISTRAR ENTRENAMIENTO</button>
                </form>
            <?php endif; ?>

            <h2 class="margen-arriba" id="sesiones-registradas">Bitácora de Entrenamientos</h2>
            <?php if (!empty($sesionesRegistradas)): ?>
                <div class="tabla-responsive">
                    <table class="tabla-datos" id="tabla-sesiones-hoy">
                        <thead>
                            <tr>
                                <th>Fecha</th><th>Ejercicio</th><th>Series</th><th>Reps</th><th>Peso</th><th>Volumen y Notas</th>
                                <?php if (!$viendoOtroCliente): ?><th>Acción</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sesionesRegistradas as $ses):
                                $vol = round((int)$ses['series_completadas'] * (int)$ses['repeticiones_promedio'] * (float)$ses['peso_usado_kg']);
                            ?>
                                <tr>
                                    <td><?= e(date('d/m/Y', strtotime($ses['fecha_sesion']))) ?></td>
                                    <td><strong><?= e($ses['nombre_ejercicio']) ?></strong></td>
                                    <td><?= (int)$ses['series_completadas'] ?></td>
                                    <td><?= (int)$ses['repeticiones_promedio'] ?></td>
                                    <td><?= number_format((float)$ses['peso_usado_kg'], 1) ?> kg</td>
                                    <td><strong><?= number_format($vol, 0) ?> kg</strong> — <?= e($ses['notas_sesion']) ?></td>
                                    <?php if (!$viendoOtroCliente): ?>
                                    <td>
                                        <form action="seguimiento.php" method="post" class="form-inline" onsubmit="return confirmarAccion('¿Eliminar esta sesión de entrenamiento?');">
                                            <?= campoCsrf() ?>
                                            <input type="hidden" name="accion" value="eliminar_entrenamiento">
                                            <input type="hidden" name="id_entrenamiento" value="<?= (int)$ses['id_entrenamiento'] ?>">
                                            <button type="submit" class="boton-secundario boton-xs">Eliminar</button>
                                        </form>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="texto-gris">Aún no hay entrenamientos registrados.</p>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
