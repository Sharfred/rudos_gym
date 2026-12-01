<?php
declare(strict_types=1);

/**
 * Servicio de Notificaciones y Revisión Automatizada de Vencimientos
 * (utilizado tanto por el Cron Job en producción como en los paneles web).
 */
class NotificacionService
{
    /**
     * Escanea suscripciones vencidas o por vencer en <= 7 días y genera avisos sin duplicar.
     * Retorna el número de notificaciones nuevas generadas.
     */
    public static function revisarVencimientosSuscripciones(PDO $pdo, ?int $soloUsuarioId = null): int
    {
        $sql = 'SELECT s.id_suscripcion, s.id_usuario, s.fecha_vencimiento, p.nombre_plan,
                       DATEDIFF(s.fecha_vencimiento, CURDATE()) AS dias_restantes
                FROM suscripciones s
                INNER JOIN planes_suscripcion p ON s.id_plan = p.id_plan
                WHERE DATEDIFF(s.fecha_vencimiento, CURDATE()) <= 7';
        $params = [];
        if ($soloUsuarioId !== null) {
            $sql .= ' AND s.id_usuario = ?';
            $params[] = $soloUsuarioId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $filas = $stmt->fetchAll();

        $creadas = 0;
        $chkDup = $pdo->prepare(
            'SELECT id_notificacion FROM notificaciones
             WHERE id_usuario = ? AND tipo = "suscripcion" AND fecha_creacion >= DATE_SUB(NOW(), INTERVAL 7 DAY)
             LIMIT 1'
        );
        $insNotif = $pdo->prepare(
            'INSERT INTO notificaciones (id_usuario, tipo, titulo, mensaje, leida) VALUES (?, "suscripcion", ?, ?, 0)'
        );
        $updEstadoSus = $pdo->prepare('UPDATE suscripciones SET estado_suscripcion = ? WHERE id_suscripcion = ?');

        foreach ($filas as $f) {
            $dias = (int)$f['dias_restantes'];
            $nuevoEstado = $dias < 0 ? 'vencida' : 'por_vencer';
            $updEstadoSus->execute([$nuevoEstado, (int)$f['id_suscripcion']]);

            $chkDup->execute([(int)$f['id_usuario']]);
            if ($chkDup->fetch()) {
                continue;
            }

            $fechaFmt = date('d/m/Y', strtotime($f['fecha_vencimiento']));
            if ($dias < 0) {
                $titulo = '⚠️ Tu membresía ha vencido';
                $msg = 'Tu ' . $f['nombre_plan'] . ' venció el ' . $fechaFmt . '. Renueva en Suscripción para mantener tu acceso y racha.';
            } else {
                $titulo = '⏰ Membresía próxima a vencer';
                $msg = 'Tu ' . $f['nombre_plan'] . ' vence en ' . $dias . ' día(s) (' . $fechaFmt . '). Renueva a tiempo para no perder tu racha.';
            }

            $insNotif->execute([(int)$f['id_usuario'], $titulo, $msg]);
            $creadas++;
        }

        return $creadas;
    }

    public static function contarNoLeidas(PDO $pdo, int $idUsuario): int
    {
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM notificaciones WHERE id_usuario = ? AND leida = 0');
            $stmt->execute([$idUsuario]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    public static function contarMensajesNoLeidos(PDO $pdo, int $idUsuario): int
    {
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM mensajes_chat WHERE id_destinatario = ? AND leido = 0');
            $stmt->execute([$idUsuario]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}
