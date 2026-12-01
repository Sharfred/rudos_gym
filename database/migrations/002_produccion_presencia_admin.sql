-- ============================================================================
-- MIGRACIÓN INCREMENTAL 002: PRODUCCIÓN, PRESENCIA, AWAY MESSAGE, QR Y ADMIN
-- Ejecutar esta migración si ya tenías importada la versión anterior de rudos_gym
-- y quieres actualizar tu BD sin perder registros existentes.
-- ============================================================================

USE rudos_gym;

ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS avatar_url VARCHAR(255) NULL AFTER biografia,
    ADD COLUMN IF NOT EXISTS codigo_qr VARCHAR(64) NULL UNIQUE AFTER avatar_url,
    ADD COLUMN IF NOT EXISTS estado_disponibilidad ENUM('disponible', 'ocupado', 'ausente') DEFAULT 'disponible' AFTER estado_cuenta,
    ADD COLUMN IF NOT EXISTS ultima_actividad DATETIME NULL AFTER estado_disponibilidad,
    ADD COLUMN IF NOT EXISTS intentos_fallidos INT DEFAULT 0 AFTER ultima_actividad,
    ADD COLUMN IF NOT EXISTS bloqueado_hasta DATETIME NULL AFTER intentos_fallidos;

ALTER TABLE pagos
    ADD COLUMN IF NOT EXISTS comprobante_archivo VARCHAR(255) NULL AFTER referencia_bancaria;

ALTER TABLE mensajes_chat
    ADD COLUMN IF NOT EXISTS tipo_mensaje ENUM('humano', 'ausencia_auto', 'asistente_rapido') DEFAULT 'humano' AFTER contenido_mensaje,
    ADD COLUMN IF NOT EXISTS prioridad ENUM('normal', 'urgente') DEFAULT 'normal' AFTER tipo_mensaje,
    ADD COLUMN IF NOT EXISTS leido BOOLEAN DEFAULT FALSE AFTER prioridad;

CREATE TABLE IF NOT EXISTS configuracion_ausencia (
    id_config INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL UNIQUE,
    ausencia_activa BOOLEAN DEFAULT FALSE,
    mensaje_ausencia VARCHAR(300) NOT NULL,
    hora_inicio_atencion TIME DEFAULT '07:00:00',
    hora_fin_atencion TIME DEFAULT '21:00:00',
    cooldown_minutos INT DEFAULT 240,
    CONSTRAINT fk_mig_ausencia_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
    id_reset INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expira_en DATETIME NOT NULL,
    usado BOOLEAN DEFAULT FALSE,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reset_token (token_hash),
    CONSTRAINT fk_mig_reset_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notificaciones (
    id_notificacion INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    tipo ENUM('suscripcion', 'chat_urgente', 'sistema') DEFAULT 'sistema',
    titulo VARCHAR(120) NOT NULL,
    mensaje VARCHAR(300) NOT NULL,
    leida BOOLEAN DEFAULT FALSE,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notif_usuario (id_usuario, leida, fecha_creacion),
    CONSTRAINT fk_mig_notif_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Índices de rendimiento (ignorar si ya existen)
CREATE INDEX idx_chat_conversacion ON mensajes_chat (id_remitente, id_destinatario, fecha_envio);
CREATE INDEX idx_chat_no_leidos ON mensajes_chat (id_destinatario, leido);
CREATE INDEX idx_medidas_usuario_fecha ON medidas_corporales (id_usuario, fecha_registro);
CREATE INDEX idx_suscripciones_vencimiento ON suscripciones (id_usuario, fecha_vencimiento);
CREATE INDEX idx_pagos_verificado ON pagos (verificado, fecha_pago);

-- Asignar códigos QR únicos a usuarios existentes sin código
UPDATE usuarios SET codigo_qr = CONCAT('RG-QR-USR', LPAD(id_usuario, 4, '0')) WHERE codigo_qr IS NULL;

-- Insertar cuenta de Administrador si no existe
INSERT IGNORE INTO usuarios (id_rol, id_coach_asignado, nombre_completo, email, password_acceso, telefono, fecha_nacimiento, genero, biografia, codigo_qr, estado_cuenta, estado_disponibilidad, ultima_actividad)
VALUES (3, NULL, 'Dirección Rudo''s Gym (Admin)', 'admin@rudosgym.com', '$2y$10$Bg6Q3OJvpWzdRIgCv.02SeEzItTC1KC/vMD5tPtZ6ALW6ubQnLK4.', '+52 614 800 0001', '1985-05-10', 'masculino', 'Administración general, recepción y control financiero de Rudo''s Gym.', 'RG-QR-ADMIN007', 'activo', 'disponible', NOW());

-- Configuración de ausencia por defecto para coaches
INSERT IGNORE INTO configuracion_ausencia (id_usuario, ausencia_activa, mensaje_ausencia, hora_inicio_atencion, hora_fin_atencion, cooldown_minutos) VALUES
(1, TRUE, '¡Hola! En este momento estoy en piso entrenando a un atleta o fuera de mi horario (07:00 - 21:00). Recibí tu mensaje y te respondo en cuanto me desocupe. Mientras tanto puedes usar los botones rápidos aquí abajo.', '07:00:00', '21:00:00', 240),
(2, TRUE, 'Hola, actualmente me encuentro en consulta nutricional o fuera de turno (08:00 - 20:00). Te responderé personalmente muy pronto; si es urgente marca la opción correspondiente abajo.', '08:00:00', '20:00:00', 240);
