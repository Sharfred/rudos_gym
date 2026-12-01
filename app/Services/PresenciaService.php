<?php
declare(strict_types=1);

/**
 * Servicio de Presencia, Mensajes Programados de Ausencia (con Cooldown)
 * y Botones Rápidos (Sistema Híbrido de Primer Contacto).
 */
class PresenciaService
{
    public const MINUTOS_EN_LINEA = 10;

    /**
     * Actualiza usuarios.ultima_actividad como máximo 1 vez cada 60 segundos por sesión (throttle).
     */
    public static function actualizarActividad(PDO $pdo, int $idUsuario): void
    {
        $ahora = time();
        $ultimoPing = (int)($_SESSION['ultimo_ping_actividad'] ?? 0);
        if (($ahora - $ultimoPing) < 60) {
            return;
        }
        try {
            $stmt = $pdo->prepare('UPDATE usuarios SET ultima_actividad = NOW() WHERE id_usuario = ?');
            $stmt->execute([$idUsuario]);
            $_SESSION['ultimo_ping_actividad'] = $ahora;
        } catch (Throwable $e) {
            error_log('Heartbeat error: ' . $e->getMessage());
        }
    }

    /**
     * Obtiene la configuración de ausencia de un usuario (o valores por defecto si aún no la configura).
     */
    public static function obtenerConfigAusencia(PDO $pdo, int $idUsuario): array
    {
        $stmt = $pdo->prepare('SELECT * FROM configuracion_ausencia WHERE id_usuario = ? LIMIT 1');
        $stmt->execute([$idUsuario]);
        $row = $stmt->fetch();

        if ($row) {
            return $row;
        }

        return [
            'id_usuario'           => $idUsuario,
            'ausencia_activa'      => 0,
            'mensaje_ausencia'     => 'Hola, en este momento no estoy disponible. Recibí tu mensaje y te responderé muy pronto.',
            'hora_inicio_atencion' => '07:00:00',
            'hora_fin_atencion'    => '21:00:00',
            'cooldown_minutos'     => 240,
        ];
    }

    /**
     * Guarda estado de disponibilidad y configuración de mensaje programado de ausencia.
     */
    public static function guardarConfigAusencia(
        PDO $pdo,
        int $idUsuario,
        string $disponibilidad,
        bool $ausenciaActiva,
        string $mensaje,
        string $horaInicio,
        string $horaFin,
        int $cooldownMinutos
    ): void {
        if (!in_array($disponibilidad, ['disponible', 'ocupado', 'ausente'], true)) {
            $disponibilidad = 'disponible';
        }
        $cooldownMinutos = max(5, min(1440, $cooldownMinutos));

        $pdo->prepare('UPDATE usuarios SET estado_disponibilidad = ?, ultima_actividad = NOW() WHERE id_usuario = ?')
            ->execute([$disponibilidad, $idUsuario]);

        $stmt = $pdo->prepare(
            'INSERT INTO configuracion_ausencia (id_usuario, ausencia_activa, mensaje_ausencia, hora_inicio_atencion, hora_fin_atencion, cooldown_minutos)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               ausencia_activa = VALUES(ausencia_activa),
               mensaje_ausencia = VALUES(mensaje_ausencia),
               hora_inicio_atencion = VALUES(hora_inicio_atencion),
               hora_fin_atencion = VALUES(hora_fin_atencion),
               cooldown_minutos = VALUES(cooldown_minutos)'
        );
        $stmt->execute([
            $idUsuario,
            $ausenciaActiva ? 1 : 0,
            $mensaje,
            $horaInicio,
            $horaFin,
            $cooldownMinutos,
        ]);
    }

    /**
     * Evalúa el estado visual de presencia y si el destinatario debe disparar respuesta automática.
     */
    public static function evaluarEstadoContacto(array $usuario, ?array $config = null): array
    {
        $disp = $usuario['estado_disponibilidad'] ?? 'disponible';
        $ultima = $usuario['ultima_actividad'] ?? null;

        $minutosInactivo = 9999;
        if (!empty($ultima)) {
            $tsUltima = strtotime((string)$ultima);
            if ($tsUltima !== false) {
                $minutosInactivo = max(0, (int)floor((time() - $tsUltima) / 60));
            }
        }

        // Verificar horario laboral si hay configuración
        $fueraDeHorario = false;
        if ($config && !empty($config['hora_inicio_atencion']) && !empty($config['hora_fin_atencion'])) {
            $horaActual = date('H:i:s');
            $inicio = (string)$config['hora_inicio_atencion'];
            $fin    = (string)$config['hora_fin_atencion'];
            if ($inicio <= $fin) {
                $fueraDeHorario = ($horaActual < $inicio || $horaActual > $fin);
            }
        }

        $ausenciaManual = ($disp === 'ausente') || ($config && !empty($config['ausencia_activa']));
        $estaInactivo = $ausenciaManual || $fueraDeHorario || ($minutosInactivo > self::MINUTOS_EN_LINEA);

        if ($disp === 'ausente') {
            return [
                'codigo'      => 'ausente',
                'clase'       => 'estado-ausente',
                'etiqueta'    => 'Ausente (modo no disponible)',
                'inactivo'    => true,
                'fuera_hora'  => $fueraDeHorario,
            ];
        }
        if ($disp === 'ocupado' && $minutosInactivo <= self::MINUTOS_EN_LINEA) {
            return [
                'codigo'      => 'ocupado',
                'clase'       => 'estado-ocupado',
                'etiqueta'    => 'Ocupado en sesión',
                'inactivo'    => $estaInactivo,
                'fuera_hora'  => $fueraDeHorario,
            ];
        }
        if ($minutosInactivo <= self::MINUTOS_EN_LINEA && !$fueraDeHorario) {
            return [
                'codigo'      => 'en_linea',
                'clase'       => 'estado-en-linea',
                'etiqueta'    => 'En línea ahora',
                'inactivo'    => $ausenciaManual,
                'fuera_hora'  => false,
            ];
        }

        $textoTiempo = 'Desconectado';
        if ($minutosInactivo < 60) {
            $textoTiempo = 'Última vez hace ' . $minutosInactivo . ' min';
        } elseif ($minutosInactivo < 1440) {
            $textoTiempo = 'Última vez hace ' . (int)floor($minutosInactivo / 60) . ' h';
        } elseif ($minutosInactivo < 9000) {
            $textoTiempo = 'Última vez hace ' . (int)floor($minutosInactivo / 1440) . ' día(s)';
        }

        if ($fueraDeHorario) {
            $textoTiempo .= ' · Fuera de horario';
        }

        return [
            'codigo'      => 'desconectado',
            'clase'       => 'estado-desconectado',
            'etiqueta'    => $textoTiempo,
            'inactivo'    => true,
            'fuera_hora'  => $fueraDeHorario,
        ];
    }

    /**
     * Dispara el mensaje programado de ausencia respetando el cooldown anti-spam.
     * Devuelve el ID del mensaje automático insertado o null si no correspondía enviarlo.
     */
    public static function procesarRespuestaAutomaticaAusencia(PDO $pdo, int $idRemitente, int $idDestinatario): ?int
    {
        $stmtDest = $pdo->prepare('SELECT id_usuario, estado_disponibilidad, ultima_actividad FROM usuarios WHERE id_usuario = ? LIMIT 1');
        $stmtDest->execute([$idDestinatario]);
        $dest = $stmtDest->fetch();
        if (!$dest) {
            return null;
        }

        $config = self::obtenerConfigAusencia($pdo, $idDestinatario);
        $estado = self::evaluarEstadoContacto($dest, $config);

        // Solo dispara si el destinatario está inactivo/ausente Y tiene mensaje configurado (o modo ausencia activo)
        $tieneAutoHabilitado = !empty($config['ausencia_activa']) || $dest['estado_disponibilidad'] === 'ausente' || $estado['fuera_hora'];
        if (!$estado['inactivo'] || !$tieneAutoHabilitado || trim((string)$config['mensaje_ausencia']) === '') {
            return null;
        }

        // Control anti-spam (Cooldown): revisar si ya se envió un away message en esta conversación recientemente
        $cooldownMin = max(5, (int)($config['cooldown_minutos'] ?? 240));
        $stmtCool = $pdo->prepare(
            'SELECT id_mensaje FROM mensajes_chat
             WHERE id_remitente = ? AND id_destinatario = ? AND tipo_mensaje = "ausencia_auto"
               AND fecha_envio >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             LIMIT 1'
        );
        $stmtCool->execute([$idDestinatario, $idRemitente, $cooldownMin]);
        if ($stmtCool->fetch()) {
            return null;
        }

        // Insertar respuesta automática de ausencia
        $ins = $pdo->prepare(
            'INSERT INTO mensajes_chat (id_remitente, id_destinatario, contenido_mensaje, tipo_mensaje, prioridad, leido)
             VALUES (?, ?, ?, "ausencia_auto", "normal", 0)'
        );
        $ins->execute([$idDestinatario, $idRemitente, trim((string)$config['mensaje_ausencia'])]);
        return (int)$pdo->lastInsertId();
    }

    /**
     * Ejecuta una de las 4 opciones rápidas (Quick Replies) consultando MySQL en vivo.
     */
    public static function ejecutarOpcionRapida(PDO $pdo, int $idRemitente, int $idDestinatario, string $opcion): string
    {
        $respuesta = '';

        if ($opcion === 'rutina') {
            $stmt = $pdo->prepare(
                'SELECT r.id_rutina, r.nombre_rutina, r.nivel_dificultad, r.descripcion_general
                 FROM rutinas r
                 WHERE r.id_usuario_cliente = ? AND r.activa = 1
                 ORDER BY r.fecha_asignacion DESC LIMIT 1'
            );
            $stmt->execute([$idRemitente]);
            $rut = $stmt->fetch();

            if ($rut) {
                $stmtEj = $pdo->prepare(
                    'SELECT e.nombre_ejercicio, re.series_sugeridas, re.repeticiones_sugeridas, re.peso_sugerido_kg
                     FROM rutina_ejercicios re
                     INNER JOIN ejercicios e ON re.id_ejercicio = e.id_ejercicio
                     WHERE re.id_rutina = ? LIMIT 4'
                );
                $stmtEj->execute([(int)$rut['id_rutina']]);
                $ejs = $stmtEj->fetchAll();

                $respuesta = "⚡ Tu rutina activa es \"" . $rut['nombre_rutina'] . "\" (" . strtoupper($rut['nivel_dificultad']) . ").\n";
                if (!empty($ejs)) {
                    foreach ($ejs as $ej) {
                        $respuesta .= "• " . $ej['nombre_ejercicio'] . ": " . $ej['series_sugeridas'] . "x" . $ej['repeticiones_sugeridas'] . " (" . $ej['peso_sugerido_kg'] . " kg)\n";
                    }
                } else {
                    $respuesta .= $rut['descripcion_general'];
                }
                $respuesta .= "\nPuedes consultar y registrar tus series completas en el módulo de Seguimiento.";
            } else {
                $respuesta = "⚡ Aún no tienes una rutina activa registrada. Tu coach revisará tu mensaje para asignarte un programa personalizado.";
            }
        } elseif ($opcion === 'suscripcion') {
            $stmt = $pdo->prepare(
                'SELECT p.nombre_plan, s.fecha_vencimiento, DATEDIFF(s.fecha_vencimiento, CURDATE()) AS dias
                 FROM suscripciones s
                 INNER JOIN planes_suscripcion p ON s.id_plan = p.id_plan
                 WHERE s.id_usuario = ?
                 ORDER BY s.fecha_vencimiento DESC LIMIT 1'
            );
            $stmt->execute([$idRemitente]);
            $sus = $stmt->fetch();

            if ($sus) {
                $dias = (int)$sus['dias'];
                $vence = date('d/m/Y', strtotime($sus['fecha_vencimiento']));
                $estadoTxt = $dias < 0
                    ? "VENCIDA hace " . abs($dias) . " día(s)"
                    : "ACTIVA (restan " . $dias . " días)";
                $respuesta = "⚡ Estado de tu membresía:\n• Plan: " . $sus['nombre_plan'] . "\n• Vencimiento: " . $vence . "\n• Estatus: " . $estadoTxt . "\nPuedes renovar o descargar tu ticket en el módulo Suscripción.";
            } else {
                $respuesta = "⚡ No encontramos una suscripción activa en tu cuenta. Visita el módulo Suscripción para elegir tu plan.";
            }
        } elseif ($opcion === 'urgente') {
            // Marcar último mensaje humano como urgente y notificar al destinatario
            $stmtLast = $pdo->prepare(
                'SELECT id_mensaje FROM mensajes_chat
                 WHERE id_remitente = ? AND id_destinatario = ? AND tipo_mensaje = "humano"
                 ORDER BY id_mensaje DESC LIMIT 1'
            );
            $stmtLast->execute([$idRemitente, $idDestinatario]);
            $idUlt = $stmtLast->fetchColumn();
            if ($idUlt) {
                $pdo->prepare('UPDATE mensajes_chat SET prioridad = "urgente" WHERE id_mensaje = ?')->execute([(int)$idUlt]);
            }

            $stmtNom = $pdo->prepare('SELECT nombre_completo FROM usuarios WHERE id_usuario = ? LIMIT 1');
            $stmtNom->execute([$idRemitente]);
            $nomRem = (string)($stmtNom->fetchColumn() ?: 'Un atleta');

            $pdo->prepare(
                'INSERT INTO notificaciones (id_usuario, tipo, titulo, mensaje, leida)
                 VALUES (?, "chat_urgente", ?, ?, 0)'
            )->execute([
                $idDestinatario,
                '🚨 Consulta urgente en Chat',
                $nomRem . ' marcó su consulta como URGENTE (molestia física o duda prioritaria). Revísala en Chat.'
            ]);

            $respuesta = "🚨 Tu consulta quedó marcada con prioridad URGENTE y se envió una alerta prioritaria a tu coach. Si presentas dolor agudo, suspende el ejercicio de inmediato.";
        } else {
            $respuesta = "✓ Perfecto. Tu mensaje quedó guardado en la bandeja del coach para que te responda personalmente en cuanto regrese.";
        }

        $pdo->prepare(
            'INSERT INTO mensajes_chat (id_remitente, id_destinatario, contenido_mensaje, tipo_mensaje, prioridad, leido)
             VALUES (?, ?, ?, "asistente_rapido", ?, 0)'
        )->execute([$idDestinatario, $idRemitente, $respuesta, $opcion === 'urgente' ? 'urgente' : 'normal']);

        return $respuesta;
    }
}
