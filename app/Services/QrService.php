<?php
declare(strict_types=1);

/**
 * Generador determinístico de Pase QR en SVG puro (cero librerías externas)
 * y lógica de Check-In de recepción para validar membresía y registrar asistencia.
 */
class QrService
{
    /**
     * Genera un SVG de matriz QR visual determinística a partir del código único del socio.
     */
    public static function renderSvgPaseQr(string $codigo): string
    {
        $hash = hash('sha256', $codigo);
        $size = 21;
        $cell = 7;
        $margin = 14;
        $total = $size * $cell + ($margin * 2);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $total . ' ' . $total . '" width="175" height="175" class="qr-svg" role="img" aria-label="Código QR de acceso ' . htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') . '">';
        $svg .= '<rect width="' . $total . '" height="' . $total . '" fill="#ffffff" rx="8"/>';

        // Tres patrones de posición clásicos en esquinas
        $finders = [[0, 0], [$size - 7, 0], [0, $size - 7]];
        foreach ($finders as [$fx, $fy]) {
            $x = $margin + $fx * $cell;
            $y = $margin + $fy * $cell;
            $svg .= '<rect x="' . $x . '" y="' . $y . '" width="' . (7 * $cell) . '" height="' . (7 * $cell) . '" fill="#0d0d0d"/>';
            $svg .= '<rect x="' . ($x + $cell) . '" y="' . ($y + $cell) . '" width="' . (5 * $cell) . '" height="' . (5 * $cell) . '" fill="#ffffff"/>';
            $svg .= '<rect x="' . ($x + 2 * $cell) . '" y="' . ($y + 2 * $cell) . '" width="' . (3 * $cell) . '" height="' . (3 * $cell) . '" fill="#c5282f"/>';
        }

        // Módulos determinísticos derivados del hash SHA-256
        $bitIdx = 0;
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                $enEsquina =
                    ($row < 8 && $col < 8) ||
                    ($row < 8 && $col >= $size - 8) ||
                    ($row >= $size - 8 && $col < 8);
                if ($enEsquina) {
                    continue;
                }
                $hexChar = $hash[$bitIdx % strlen($hash)];
                $val = hexdec($hexChar);
                $bitIdx++;
                if ((($val + $row * 3 + $col) % 2) === 0) {
                    $x = $margin + $col * $cell;
                    $y = $margin + $row * $cell;
                    $svg .= '<rect x="' . $x . '" y="' . $y . '" width="' . $cell . '" height="' . $cell . '" fill="#0d0d0d"/>';
                }
            }
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Valida un pase QR en recepción, verifica vigencia de suscripción y registra asistencia en rachas_asistencia.
     */
    public static function procesarCheckInRecepcion(PDO $pdo, string $codigoQr): array
    {
        $codigoLimpio = strtoupper(trim($codigoQr));
        if ($codigoLimpio === '') {
            return ['ok' => false, 'mensaje' => 'Ingresa o escanea un código QR válido.'];
        }

        $stmt = $pdo->prepare(
            'SELECT u.id_usuario, u.nombre_completo, u.estado_cuenta,
                    (SELECT s.fecha_vencimiento FROM suscripciones s WHERE s.id_usuario = u.id_usuario ORDER BY s.fecha_vencimiento DESC LIMIT 1) AS fecha_vencimiento,
                    (SELECT p.nombre_plan FROM suscripciones s INNER JOIN planes_suscripcion p ON s.id_plan = p.id_plan WHERE s.id_usuario = u.id_usuario ORDER BY s.fecha_vencimiento DESC LIMIT 1) AS nombre_plan
             FROM usuarios u
             WHERE u.codigo_qr = ? LIMIT 1'
        );
        $stmt->execute([$codigoLimpio]);
        $socio = $stmt->fetch();

        if (!$socio) {
            return ['ok' => false, 'mensaje' => 'Código QR no encontrado en Rudo\'s Gym (' . $codigoLimpio . ').'];
        }

        $hoy = date('Y-m-d');
        $vencida = empty($socio['fecha_vencimiento']) || ($socio['fecha_vencimiento'] < $hoy);

        // Registrar asistencia en rachas_asistencia si no se registró hoy
        $idUsuario = (int)$socio['id_usuario'];
        $stmtR = $pdo->prepare('SELECT * FROM rachas_asistencia WHERE id_usuario = ? LIMIT 1');
        $stmtR->execute([$idUsuario]);
        $racha = $stmtR->fetch();

        $yaRegistrado = ($racha && $racha['ultima_asistencia'] === $hoy);
        if (!$yaRegistrado) {
            if ($racha) {
                $dias = (int)$racha['dias_asistidos_semana_actual'] + 1;
                if ($dias > 7) {
                    $dias = 1;
                }
                $semanas = (int)$racha['semanas_actuales'];
                if ($dias === 3 || $dias === 6) {
                    $semanas++;
                }
                $mejor = max((int)$racha['mejor_racha_semanas'], $semanas);
                $pdo->prepare(
                    'UPDATE rachas_asistencia SET semanas_actuales = ?, mejor_racha_semanas = ?, dias_asistidos_semana_actual = ?, ultima_asistencia = ? WHERE id_usuario = ?'
                )->execute([$semanas, $mejor, $dias, $hoy, $idUsuario]);
            } else {
                $pdo->prepare(
                    'INSERT INTO rachas_asistencia (id_usuario, semanas_actuales, mejor_racha_semanas, dias_asistidos_semana_actual, ultima_asistencia) VALUES (?, 1, 1, 1, ?)'
                )->execute([$idUsuario, $hoy]);
            }
            verificarDesbloqueoLogros($pdo, $idUsuario);
        }

        $estadoMembresia = $vencida
            ? '⚠️ MEMBRESÍA VENCIDA (venció ' . ($socio['fecha_vencimiento'] ? date('d/m/Y', strtotime($socio['fecha_vencimiento'])) : 'sin registro') . ')'
            : '✓ MEMBRESÍA VIGENTE (' . $socio['nombre_plan'] . ' hasta ' . date('d/m/Y', strtotime($socio['fecha_vencimiento'])) . ')';

        $notaAsist = $yaRegistrado ? 'Ya había registrado entrada hoy.' : 'Asistencia y racha actualizadas automáticamente.';

        return [
            'ok'      => !$vencida,
            'mensaje' => 'Socio: ' . $socio['nombre_completo'] . ' — ' . $estadoMembresia . ' · ' . $notaAsist,
        ];
    }
}
