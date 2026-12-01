-- ============================================================================
-- PROYECTO INTEGRADOR: RUDO'S GYM
-- SCRIPT DE BASE DE DATOS RELACIONAL Y NORMALIZADA (1FN, 2FN, 3FN)
-- Motor: MySQL / MariaDB
-- Indicadores cubiertos:
--   - Indicador 7: Sistema de acceso (tabla usuarios y roles)
--   - Indicador 8: Base de Datos Normalizada (1FN, 2FN, 3FN sin redundancia)
--   - Indicador 9: Manipulación de datos en el servidor (DDL y DML completos)
-- ============================================================================

-- ============================================================================
-- NOTA PARA HOSTING GRATUITO (InfinityFree, AwardSpace, ByetHost, etc.):
-- En el panel del hosting crea primero tu base de datos, ábrela en phpMyAdmin
-- y luego importa este archivo directamente en la pestaña "Importar".
-- (Si lo usas en MySQL local por consola sin seleccionar base de datos,
-- puedes descomentar las 2 líneas siguientes):
-- ============================================================================

CREATE DATABASE IF NOT EXISTS rudos_gym CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rudos_gym;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS notificaciones;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS configuracion_ausencia;
DROP TABLE IF EXISTS mensajes_contacto;
DROP TABLE IF EXISTS comentarios_progreso;
DROP TABLE IF EXISTS mensajes_chat;
DROP TABLE IF EXISTS detalle_pedidos;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias_producto;
DROP TABLE IF EXISTS metas_personales;
DROP TABLE IF EXISTS rachas_asistencia;
DROP TABLE IF EXISTS usuario_logros;
DROP TABLE IF EXISTS logros_catalogo;
DROP TABLE IF EXISTS registros_entrenamiento;
DROP TABLE IF EXISTS rutina_ejercicios;
DROP TABLE IF EXISTS rutinas;
DROP TABLE IF EXISTS ejercicios;
DROP TABLE IF EXISTS medidas_corporales;
DROP TABLE IF EXISTS pagos;
DROP TABLE IF EXISTS suscripciones;
DROP TABLE IF EXISTS planes_suscripcion;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. MÓDULO DE ACCESO Y PERFILES (3FN: Separación de Roles y Usuarios)
-- ============================================================================

CREATE TABLE roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(40) NOT NULL UNIQUE,
    descripcion VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    id_rol INT NOT NULL,
    id_coach_asignado INT NULL,
    nombre_completo VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_acceso VARCHAR(255) NOT NULL,
    telefono VARCHAR(25) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    genero ENUM('masculino', 'femenino', 'otro') NOT NULL,
    biografia TEXT NULL,
    avatar_url VARCHAR(255) NULL,
    codigo_qr VARCHAR(64) NULL UNIQUE,
    estado_cuenta ENUM('activo', 'prueba', 'vencido', 'inactivo') DEFAULT 'activo',
    estado_disponibilidad ENUM('disponible', 'ocupado', 'ausente') DEFAULT 'disponible',
    ultima_actividad DATETIME NULL,
    intentos_fallidos INT DEFAULT 0,
    bloqueado_hasta DATETIME NULL,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) REFERENCES roles(id_rol),
    CONSTRAINT fk_usuario_coach FOREIGN KEY (id_coach_asignado) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

CREATE TABLE configuracion_ausencia (
    id_config INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL UNIQUE,
    ausencia_activa BOOLEAN DEFAULT FALSE,
    mensaje_ausencia VARCHAR(300) NOT NULL,
    hora_inicio_atencion TIME DEFAULT '07:00:00',
    hora_fin_atencion TIME DEFAULT '21:00:00',
    cooldown_minutos INT DEFAULT 240,
    CONSTRAINT fk_ausencia_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
    id_reset INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expira_en DATETIME NOT NULL,
    usado BOOLEAN DEFAULT FALSE,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reset_token (token_hash),
    CONSTRAINT fk_reset_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notificaciones (
    id_notificacion INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    tipo ENUM('suscripcion', 'chat_urgente', 'sistema') DEFAULT 'sistema',
    titulo VARCHAR(120) NOT NULL,
    mensaje VARCHAR(300) NOT NULL,
    leida BOOLEAN DEFAULT FALSE,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notif_usuario (id_usuario, leida, fecha_creacion),
    CONSTRAINT fk_notif_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 2. MÓDULO DE GESTIÓN DE SUSCRIPCIONES Y PAGOS (3FN: Catálogo de Planes)
-- ============================================================================

CREATE TABLE planes_suscripcion (
    id_plan INT AUTO_INCREMENT PRIMARY KEY,
    nombre_plan VARCHAR(50) NOT NULL UNIQUE,
    duracion_meses INT NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    descripcion VARCHAR(200) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE suscripciones (
    id_suscripcion INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_plan INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_vencimiento DATE NOT NULL,
    estado_suscripcion ENUM('activa', 'por_vencer', 'vencida', 'cancelada') DEFAULT 'activa',
    CONSTRAINT fk_suscripcion_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_suscripcion_plan FOREIGN KEY (id_plan) REFERENCES planes_suscripcion(id_plan)
) ENGINE=InnoDB;

CREATE TABLE pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_suscripcion INT NOT NULL,
    folio_ticket VARCHAR(30) NOT NULL UNIQUE,
    concepto VARCHAR(100) NOT NULL,
    monto DECIMAL(10, 2) NOT NULL,
    metodo_pago ENUM('transferencia', 'efectivo', 'tarjeta') NOT NULL,
    referencia_bancaria VARCHAR(60) NULL,
    comprobante_archivo VARCHAR(255) NULL,
    notas TEXT NULL,
    fecha_pago DATE NOT NULL,
    verificado BOOLEAN DEFAULT TRUE,
    INDEX idx_pagos_verificado (verificado, fecha_pago),
    CONSTRAINT fk_pago_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_pago_suscripcion FOREIGN KEY (id_suscripcion) REFERENCES suscripciones(id_suscripcion)
) ENGINE=InnoDB;

-- ============================================================================
-- 3. MÓDULO DE SEGUIMIENTO FÍSICO, IMC, RUTINAS Y PESOS (2FN y 3FN)
-- ============================================================================

CREATE TABLE medidas_corporales (
    id_medida INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    fecha_registro DATE NOT NULL,
    peso_kg DECIMAL(5, 2) NOT NULL,
    altura_cm INT NOT NULL,
    imc_calculado DECIMAL(4, 1) NOT NULL,
    pecho_cm DECIMAL(5, 2) NULL,
    cintura_cm DECIMAL(5, 2) NULL,
    cadera_cm DECIMAL(5, 2) NULL,
    bicep_izq_cm DECIMAL(5, 2) NULL,
    bicep_der_cm DECIMAL(5, 2) NULL,
    muslo_izq_cm DECIMAL(5, 2) NULL,
    muslo_der_cm DECIMAL(5, 2) NULL,
    observaciones TEXT NULL,
    CONSTRAINT fk_medidas_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ejercicios (
    id_ejercicio INT AUTO_INCREMENT PRIMARY KEY,
    nombre_ejercicio VARCHAR(100) NOT NULL UNIQUE,
    grupo_muscular VARCHAR(50) NOT NULL,
    equipo_requerido VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE rutinas (
    id_rutina INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario_cliente INT NOT NULL,
    id_usuario_coach INT NOT NULL,
    nombre_rutina VARCHAR(100) NOT NULL,
    nivel_dificultad ENUM('principiante', 'intermedia', 'avanzada') DEFAULT 'intermedia',
    descripcion_general TEXT NULL,
    fecha_asignacion DATE NOT NULL,
    activa BOOLEAN DEFAULT TRUE,
    CONSTRAINT fk_rutina_cliente FOREIGN KEY (id_usuario_cliente) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_rutina_coach FOREIGN KEY (id_usuario_coach) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

-- Tabla puente 2FN/3FN para desglosar los ejercicios de cada rutina
CREATE TABLE rutina_ejercicios (
    id_rutina_ejercicio INT AUTO_INCREMENT PRIMARY KEY,
    id_rutina INT NOT NULL,
    id_ejercicio INT NOT NULL,
    series_sugeridas INT NOT NULL,
    repeticiones_sugeridas INT NOT NULL,
    peso_sugerido_kg DECIMAL(5, 2) NOT NULL,
    descanso_segundos INT NOT NULL,
    CONSTRAINT fk_re_rutina FOREIGN KEY (id_rutina) REFERENCES rutinas(id_rutina) ON DELETE CASCADE,
    CONSTRAINT fk_re_ejercicio FOREIGN KEY (id_ejercicio) REFERENCES ejercicios(id_ejercicio)
) ENGINE=InnoDB;

CREATE TABLE registros_entrenamiento (
    id_entrenamiento INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_ejercicio INT NOT NULL,
    fecha_sesion DATE NOT NULL,
    series_completadas INT NOT NULL,
    repeticiones_promedio INT NOT NULL,
    peso_usado_kg DECIMAL(5, 2) NOT NULL,
    notas_sesion TEXT NULL,
    CONSTRAINT fk_entreno_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_entreno_ejercicio FOREIGN KEY (id_ejercicio) REFERENCES ejercicios(id_ejercicio)
) ENGINE=InnoDB;

-- ============================================================================
-- 4. MÓDULO DE GAMIFICACIÓN: LOGROS, RACHAS Y METAS (2FN y 3FN)
-- ============================================================================

CREATE TABLE logros_catalogo (
    id_logro INT AUTO_INCREMENT PRIMARY KEY,
    nombre_logro VARCHAR(80) NOT NULL UNIQUE,
    descripcion VARCHAR(150) NOT NULL,
    criterio_desbloqueo VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE usuario_logros (
    id_usuario_logro INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_logro INT NOT NULL,
    fecha_desbloqueo DATE NOT NULL,
    UNIQUE KEY uk_usuario_logro (id_usuario, id_logro),
    CONSTRAINT fk_ul_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_ul_logro FOREIGN KEY (id_logro) REFERENCES logros_catalogo(id_logro)
) ENGINE=InnoDB;

CREATE TABLE rachas_asistencia (
    id_racha INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL UNIQUE,
    semanas_actuales INT DEFAULT 0,
    mejor_racha_semanas INT DEFAULT 0,
    dias_asistidos_semana_actual INT DEFAULT 0,
    ultima_asistencia DATE NULL,
    CONSTRAINT fk_racha_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE metas_personales (
    id_meta INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    titulo_meta VARCHAR(100) NOT NULL,
    tipo_meta ENUM('peso', 'fuerza', 'asistencia', 'medidas', 'otro') NOT NULL,
    valor_inicial DECIMAL(6, 2) NOT NULL,
    valor_actual DECIMAL(6, 2) NOT NULL,
    valor_objetivo DECIMAL(6, 2) NOT NULL,
    porcentaje_avance INT DEFAULT 0,
    fecha_limite DATE NOT NULL,
    descripcion TEXT NULL,
    completada BOOLEAN DEFAULT FALSE,
    CONSTRAINT fk_meta_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 5. MÓDULO DE TIENDA Y PEDIDOS (2FN y 3FN: Separación de Cabecera y Detalle)
-- ============================================================================

CREATE TABLE categorias_producto (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre_categoria VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    id_categoria INT NOT NULL,
    nombre_producto VARCHAR(100) NOT NULL,
    descripcion VARCHAR(200) NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 10,
    CONSTRAINT fk_producto_categoria FOREIGN KEY (id_categoria) REFERENCES categorias_producto(id_categoria)
) ENGINE=InnoDB;

CREATE TABLE pedidos (
    id_pedido INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    folio_orden VARCHAR(25) NOT NULL UNIQUE,
    fecha_pedido DATE NOT NULL,
    direccion_entrega VARCHAR(200) NOT NULL,
    telefono_contacto VARCHAR(25) NOT NULL,
    metodo_envio ENUM('gratis', 'local', 'nacional') DEFAULT 'gratis',
    costo_envio DECIMAL(10, 2) DEFAULT 0.00,
    total_pedido DECIMAL(10, 2) NOT NULL,
    estado_pedido ENUM('en_proceso', 'entregado', 'cancelado') DEFAULT 'en_proceso',
    CONSTRAINT fk_pedido_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

CREATE TABLE detalle_pedidos (
    id_detalle_pedido INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    CONSTRAINT fk_dp_pedido FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE,
    CONSTRAINT fk_dp_producto FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
) ENGINE=InnoDB;

-- ============================================================================
-- 6. MÓDULO DE COMUNICACIÓN COACH-CLIENTE (Chat y Retroalimentación)
-- ============================================================================

CREATE TABLE mensajes_chat (
    id_mensaje INT AUTO_INCREMENT PRIMARY KEY,
    id_remitente INT NOT NULL,
    id_destinatario INT NOT NULL,
    contenido_mensaje TEXT NOT NULL,
    tipo_mensaje ENUM('humano', 'ausencia_auto', 'asistente_rapido') DEFAULT 'humano',
    prioridad ENUM('normal', 'urgente') DEFAULT 'normal',
    leido BOOLEAN DEFAULT FALSE,
    fecha_envio DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_chat_conversacion (id_remitente, id_destinatario, fecha_envio),
    INDEX idx_chat_no_leidos (id_destinatario, leido),
    CONSTRAINT fk_msg_remitente FOREIGN KEY (id_remitente) REFERENCES usuarios(id_usuario),
    CONSTRAINT fk_msg_destinatario FOREIGN KEY (id_destinatario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

CREATE TABLE comentarios_progreso (
    id_comentario INT AUTO_INCREMENT PRIMARY KEY,
    id_coach INT NOT NULL,
    id_cliente INT NOT NULL,
    area_evaluada ENUM('medidas', 'rendimiento', 'asistencia', 'general') NOT NULL,
    comentario TEXT NOT NULL,
    fecha_comentario DATE NOT NULL,
    CONSTRAINT fk_com_coach FOREIGN KEY (id_coach) REFERENCES usuarios(id_usuario),
    CONSTRAINT fk_com_cliente FOREIGN KEY (id_cliente) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mensajes_contacto (
    id_contacto INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    mensaje TEXT NOT NULL,
    fecha_envio DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================================
-- ÍNDICES DE RENDIMIENTO PARA PRODUCCIÓN
-- ============================================================================
CREATE INDEX idx_medidas_usuario_fecha ON medidas_corporales (id_usuario, fecha_registro);
CREATE INDEX idx_suscripciones_vencimiento ON suscripciones (id_usuario, fecha_vencimiento);

-- ============================================================================
-- INSERCIÓN DE DATOS INICIALES (POBLACIÓN DE LA BASE DE DATOS)
-- Contraseñas protegidas con bcrypt (password_hash de PHP):
--   - Administrador (admin@rudosgym.com): admin123
--   - Cuentas de coach (coach@rudosgym.com, maria@rudosgym.com): coach123
--   - Cuentas de atleta (atleta@rudosgym.com, nuevo@rudosgym.com, etc.): rudo123
-- ============================================================================

INSERT INTO roles (nombre_rol, descripcion) VALUES
('Atleta', 'Cliente miembro del gimnasio con acceso a seguimiento, tienda y chat'),
('Coach', 'Entrenador certificado con permisos para asignar rutinas y evaluar progreso'),
('Administrador', 'Control total del gimnasio, planes y usuarios');

INSERT INTO usuarios (id_rol, id_coach_asignado, nombre_completo, email, password_acceso, telefono, fecha_nacimiento, genero, biografia, codigo_qr, estado_cuenta, estado_disponibilidad, ultima_actividad) VALUES
(2, NULL, 'Roberto Hernández (Coach Roberto)', 'coach@rudosgym.com', '$2y$10$HGQStRG97fcKiHpaOb0KXuW.lwxWVEZGrpLJmS1mTnAamH.DF8GRS', '+52 614 900 1122', '1988-04-12', 'masculino', 'Entrenador principal especialista en hipertrofia y fuerza.', 'RG-QR-COACH001', 'activo', 'disponible', DATE_SUB(NOW(), INTERVAL 45 MINUTE)),
(2, NULL, 'María Fernanda Gómez (Coach María)', 'maria@rudosgym.com', '$2y$10$HGQStRG97fcKiHpaOb0KXuW.lwxWVEZGrpLJmS1mTnAamH.DF8GRS', '+52 614 900 3344', '1992-08-25', 'femenino', 'Especialista en nutrición deportiva y recomposición corporal.', 'RG-QR-COACH002', 'activo', 'ausente', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(1, 1, 'Carlos Mendoza', 'atleta@rudosgym.com', '$2y$10$e9Wp7GLCF.AECEJ9NIALm.U1gww6xL6Sd9.Bta0hi/fJo1/AyAKOq', '+52 614 123 4567', '1998-03-15', 'masculino', 'Entrenando desde hace 2 años enfocado en el desarrollo de fuerza e hipertrofia muscular.', 'RG-QR-ATLETA003', 'activo', 'disponible', NOW()),
(1, 1, 'Ana García', 'nuevo@rudosgym.com', '$2y$10$e9Wp7GLCF.AECEJ9NIALm.U1gww6xL6Sd9.Bta0hi/fJo1/AyAKOq', '+52 614 234 5678', '2001-07-20', 'femenino', 'Enfocada en resistencia y tonificación.', 'RG-QR-ATLETA004', 'prueba', 'disponible', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(1, 1, 'Miguel Torres', 'miguel@rudosgym.com', '$2y$10$e9Wp7GLCF.AECEJ9NIALm.U1gww6xL6Sd9.Bta0hi/fJo1/AyAKOq', '+52 614 345 6789', '1995-11-05', 'masculino', 'Meta de pérdida de peso y ganancia de fuerza.', 'RG-QR-ATLETA005', 'activo', 'ocupado', DATE_SUB(NOW(), INTERVAL 25 MINUTE)),
(1, 2, 'Laura Díaz', 'laura@rudosgym.com', '$2y$10$e9Wp7GLCF.AECEJ9NIALm.U1gww6xL6Sd9.Bta0hi/fJo1/AyAKOq', '+52 614 456 7890', '1999-01-30', 'femenino', 'Preparación física integral y acondicionamiento.', 'RG-QR-ATLETA006', 'activo', 'disponible', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, NULL, 'Dirección Rudo''s Gym (Admin)', 'admin@rudosgym.com', '$2y$10$Bg6Q3OJvpWzdRIgCv.02SeEzItTC1KC/vMD5tPtZ6ALW6ubQnLK4.', '+52 614 800 0001', '1985-05-10', 'masculino', 'Administración general, recepción y control financiero de Rudo''s Gym.', 'RG-QR-ADMIN007', 'activo', 'disponible', NOW());

INSERT INTO configuracion_ausencia (id_usuario, ausencia_activa, mensaje_ausencia, hora_inicio_atencion, hora_fin_atencion, cooldown_minutos) VALUES
(1, TRUE, '¡Hola! En este momento estoy en piso entrenando a un atleta o fuera de mi horario (07:00 - 21:00). Recibí tu mensaje y te respondo en cuanto me desocupe. Mientras tanto puedes usar los botones rápidos aquí abajo.', '07:00:00', '21:00:00', 240),
(2, TRUE, 'Hola, actualmente me encuentro en consulta nutricional o fuera de turno (08:00 - 20:00). Te responderé personalmente muy pronto; si es urgente marca la opción correspondiente abajo.', '08:00:00', '20:00:00', 240),
(3, FALSE, 'En este momento estoy entrenando en Rudo''s Gym, te respondo al terminar mi rutina.', '06:00:00', '22:00:00', 180);

INSERT INTO notificaciones (id_usuario, tipo, titulo, mensaje, leida) VALUES
(3, 'suscripcion', 'Aviso de renovación próxima', 'Tu Plan Trimestral requiere renovación para mantener tu acceso y racha activa.', FALSE),
(1, 'sistema', 'Sistema híbrido de ausencia activo', 'Tu mensaje programado de ausencia está activo con cooldown de 240 minutos.', FALSE);

INSERT INTO planes_suscripcion (nombre_plan, duracion_meses, precio, descripcion) VALUES
('Plan Mensual', 1, 500.00, 'Acceso completo a instalaciones, casillero y evaluación inicial'),
('Plan Trimestral', 3, 1200.00, 'Incluye coach personal asignado, seguimiento en app y plan nutricional'),
('Plan Semestral', 6, 2100.00, 'Incluye todo el plan trimestral con descuento preferencial'),
('Plan Anual', 12, 3600.00, 'Acceso VIP 24/7, 20% descuento en tienda y kit de bienvenida');

INSERT INTO suscripciones (id_usuario, id_plan, fecha_inicio, fecha_vencimiento, estado_suscripcion) VALUES
(3, 2, '2026-07-01', '2026-10-01', 'por_vencer'),
(4, 1, '2026-09-01', '2026-10-01', 'activa'),
(5, 4, '2026-01-15', '2027-01-15', 'activa'),
(6, 2, '2026-08-01', '2026-11-01', 'activa');

INSERT INTO pagos (id_usuario, id_suscripcion, folio_ticket, concepto, monto, metodo_pago, referencia_bancaria, fecha_pago) VALUES
(3, 1, 'RG-2026-0847', 'Plan Trimestral', 1200.00, 'transferencia', 'SPEI-994821', '2026-07-01'),
(3, 1, 'RG-2026-0612', 'Plan Trimestral', 1200.00, 'efectivo', 'RECIBO-402', '2026-04-01'),
(3, 1, 'RG-2026-0198', 'Plan Trimestral', 1200.00, 'transferencia', 'SPEI-112094', '2026-01-01');

INSERT INTO medidas_corporales (id_usuario, fecha_registro, peso_kg, altura_cm, imc_calculado, pecho_cm, cintura_cm, cadera_cm, bicep_izq_cm, bicep_der_cm, muslo_izq_cm, muslo_der_cm, observaciones) VALUES
(3, '2026-06-24', 83.00, 180, 25.6, 98.0, 88.0, 102.0, 36.0, 36.5, 57.5, 58.0, 'Inicio de etapa de recomposición corporal'),
(3, '2026-07-24', 81.20, 180, 25.1, 100.5, 86.0, 100.0, 36.5, 37.0, 58.0, 58.5, 'Buena adaptación al volumen de entrenamiento'),
(3, '2026-08-24', 79.80, 180, 24.6, 102.0, 84.0, 99.0, 37.0, 37.5, 58.5, 59.0, 'Reducción constante de cintura'),
(3, '2026-09-24', 78.50, 180, 24.2, 103.0, 82.0, 98.0, 37.5, 38.0, 59.0, 59.5, 'Excelente nivel de energía y recuperación');

INSERT INTO ejercicios (nombre_ejercicio, grupo_muscular, equipo_requerido) VALUES
('Press banca plano con barra', 'Pecho', 'Barra olímpica y banco plano'),
('Sentadilla trasera profunda', 'Pierna', 'Rack de potencia y barra olímpica'),
('Peso muerto rumano con mancuernas', 'Femoral y Glúteo', 'Mancuernas pesadas'),
('Press militar con mancuernas sentado', 'Hombro', 'Banco con respaldo y mancuernas'),
('Remo con barra inclinada agarre prono', 'Espalda', 'Barra olímpica'),
('Fondos en barras paralelas', 'Tríceps y Pecho', 'Barras paralelas y cinturón de lastre');

INSERT INTO rutinas (id_usuario_cliente, id_usuario_coach, nombre_rutina, nivel_dificultad, descripcion_general, fecha_asignacion) VALUES
(3, 1, 'Hipertrofia Fase 2', 'intermedia', 'Enfoque en sobrecarga progresiva en ejercicios básicos y control excéntrico.', '2026-09-01');

INSERT INTO rutina_ejercicios (id_rutina, id_ejercicio, series_sugeridas, repeticiones_sugeridas, peso_sugerido_kg, descanso_segundos) VALUES
(1, 1, 4, 12, 80.00, 90),
(1, 2, 4, 10, 100.00, 120),
(1, 3, 4, 10, 90.00, 90),
(1, 4, 3, 12, 24.00, 60),
(1, 5, 4, 12, 70.00, 90),
(1, 6, 3, 12, 15.00, 60);

INSERT INTO registros_entrenamiento (id_usuario, id_ejercicio, fecha_sesion, series_completadas, repeticiones_promedio, peso_usado_kg, notas_sesion) VALUES
(3, 1, '2026-09-24', 4, 12, 80.00, 'Buena técnica y control en las 4 series'),
(3, 2, '2026-09-24', 4, 10, 100.00, 'Profundidad completa rompiendo paralelo');

INSERT INTO logros_catalogo (nombre_logro, descripcion, criterio_desbloqueo) VALUES
('Primera Sesión', 'Completa tu primer entrenamiento', '1 entrenamiento registrado'),
('En Llamas', 'Racha de 4 semanas consecutivas', '4 semanas de asistencia'),
('Disciplinado', 'Registra medidas corporales 10 veces', '10 registros antropométricos'),
('Centurión', 'Levanta 100kg en press banca o sentadilla', 'Carga de 100kg registrada'),
('Constancia', 'Racha de 8 semanas consecutivas', '8 semanas de asistencia'),
('Leyenda', 'Racha de 52 semanas consecutivas', '52 semanas de asistencia');

INSERT INTO usuario_logros (id_usuario, id_logro, fecha_desbloqueo) VALUES
(3, 1, '2026-01-05'),
(3, 2, '2026-02-05'),
(3, 4, '2026-06-18'),
(3, 5, '2026-08-10');

INSERT INTO rachas_asistencia (id_usuario, semanas_actuales, mejor_racha_semanas, dias_asistidos_semana_actual, ultima_asistencia) VALUES
(3, 12, 15, 5, '2026-09-25'),
(4, 5, 5, 4, '2026-09-24'),
(5, 3, 7, 3, '2026-09-20'),
(6, 8, 10, 5, '2026-09-24');

INSERT INTO metas_personales (id_usuario, titulo_meta, tipo_meta, valor_inicial, valor_actual, valor_objetivo, porcentaje_avance, fecha_limite, descripcion, completada) VALUES
(3, 'Llegar a 75 kg', 'peso', 82.00, 78.50, 75.00, 50, '2026-12-15', 'Definición manteniendo masa muscular', FALSE),
(3, 'Press banca 100kg', 'fuerza', 60.00, 80.00, 100.00, 75, '2026-12-31', 'Fuerza máxima en press plano', FALSE),
(3, 'Racha de 16 semanas', 'asistencia', 0.00, 12.00, 16.00, 75, '2026-11-30', 'Asistir mínimo 4 días por semana', FALSE),
(3, 'Correr 5km sin parar', 'otro', 1.00, 5.00, 5.00, 100, '2026-08-30', 'Resistencia cardiovascular', TRUE);

INSERT INTO categorias_producto (nombre_categoria) VALUES
('Accesorios de Entrenamiento'),
('Ropa Oficial Rudo''s'),
('Hidratación y Suplementos');

INSERT INTO productos (id_categoria, nombre_producto, descripcion, precio_unitario, stock) VALUES
(1, 'Guantes de Box', 'Guantes profesionales de piel', 350.00, 15),
(2, 'Camiseta Rudo''s', 'Algodón premium con logo bordado', 280.00, 30),
(3, 'Shaker Rudo''s', 'Mezclador de 750ml libre de BPA', 150.00, 40),
(1, 'Toalla Gym', 'Microfibra absorbente deportiva', 120.00, 25),
(1, 'Muñequeras Elásticas', 'Soporte para levantamiento pesado', 95.00, 20),
(1, 'Cinturón Lumbar', 'Cuero genuino para cargas pesadas', 450.00, 10),
(1, 'Chalk / Magnesio', 'Bloque de agarre antideslizante', 80.00, 50),
(2, 'Mochila Gym', 'Compartimento para calzado y ropa', 520.00, 12);

INSERT INTO pedidos (id_usuario, folio_orden, fecha_pedido, direccion_entrega, telefono_contacto, metodo_envio, costo_envio, total_pedido, estado_pedido) VALUES
(3, '#RG-0125', '2026-09-15', 'Av. Universidad 450, Col. Centro', '+52 614 123 4567', 'gratis', 0.00, 630.00, 'entregado'),
(3, '#RG-0142', '2026-09-24', 'Av. Universidad 450, Col. Centro', '+52 614 123 4567', 'gratis', 0.00, 930.00, 'en_proceso');

INSERT INTO detalle_pedidos (id_pedido, id_producto, cantidad, precio_unitario, subtotal) VALUES
(1, 1, 1, 350.00, 350.00),
(1, 2, 1, 280.00, 280.00),
(2, 1, 1, 350.00, 350.00),
(2, 3, 2, 150.00, 300.00),
(2, 2, 1, 280.00, 280.00);

INSERT INTO mensajes_chat (id_remitente, id_destinatario, contenido_mensaje) VALUES
(1, 3, '¡Buenos días Carlos! ¿Cómo te sentiste con la rutina de ayer? Vi que registraste buenas cifras en press banca.'),
(3, 1, '¡Muy bien coach! Pude subir a 82.5kg en la última serie. Aunque sentí un poco de molestia en el hombro derecho.'),
(1, 3, 'Ten cuidado con eso. Te voy a ajustar la rutina para que no fuerces tanto el deltoides.');

INSERT INTO comentarios_progreso (id_coach, id_cliente, area_evaluada, comentario, fecha_comentario) VALUES
(1, 3, 'medidas', 'Excelente progreso en la reducción de cintura. Has bajado 3cm en el último mes. Sigamos con el plan de definición.', '2026-09-21'),
(1, 4, 'rendimiento', 'Gran mejora en sentadilla. Pasaste de 40kg a 55kg en 6 semanas. Vamos a subir la intensidad la próxima semana.', '2026-09-17');

-- ============================================================================
-- CONSULTAS DE EJEMPLO (DESCOMENTAR PARA EJECUTAR MANUALMENTE EN PHPMYADMIN/RAILWAY)
-- ============================================================================

-- A) CONSULTA (SELECT con INNER JOIN): Ver atletas con su plan activo y racha
-- SELECT u.nombre_completo AS atleta, u.email, p.nombre_plan AS plan, s.fecha_vencimiento, r.semanas_actuales AS racha_semanas
-- FROM usuarios u
-- INNER JOIN suscripciones s ON u.id_usuario = s.id_usuario
-- INNER JOIN planes_suscripcion p ON s.id_plan = p.id_plan
-- INNER JOIN rachas_asistencia r ON u.id_usuario = r.id_usuario;

-- B) CONSULTA (SELECT): Ver evolución de medidas e IMC de Carlos Mendoza
-- SELECT fecha_registro, peso_kg, cintura_cm, bicep_der_cm, imc_calculado
-- FROM medidas_corporales WHERE id_usuario = 3 ORDER BY fecha_registro DESC;

-- C) ACTUALIZACIÓN (UPDATE): Incrementar la racha semanal de un atleta
-- UPDATE rachas_asistencia SET semanas_actuales = semanas_actuales + 1, dias_asistidos_semana_actual = dias_asistidos_semana_actual + 1 WHERE id_usuario = 3;

-- D) ELIMINACIÓN SEGURA (DELETE): Eliminar una meta por su ID
-- DELETE FROM metas_personales WHERE id_meta = 4;

