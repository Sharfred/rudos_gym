<!-- =========================================================================
     PORTADA DEL PROYECTO FINAL — TERCER PARCIAL
     Completa tus datos personales (Integrantes, Grupo y Fecha) antes de exportar a PDF/Word.
     ========================================================================= -->

# PROYECTO DE APLICACIÓN WEB: RUDO'S GYM

| Campo | Información |
| :--- | :--- |
| **Nombre del Proyecto** | Sistema Web Integral para Clientes y Coaches de **Rudo's Gym** |
| **Materia** | Implementa Aplicaciones Web |
| **Docente** | Ing. Ernesto Palomo García |
| **Integrante(s) / Equipo** | *(Escribe aquí tu nombre completo y/o equipo)* |
| **Grupo / Semestre** | *(Escribe aquí tu grupo)* — 5.º Semestre |
| **Ciclo Escolar** | 2026 – 2027 |
| **Fecha de Entrega** | Noviembre de 2026 |

---

## 1. Descripción del Problema y Objetivo del Sistema

### 1.1 Planteamiento del Problema
En el gimnasio **Rudo's Gym**, los procesos de control de membresías, emisión de comprobantes de pago, seguimiento antropométrico (peso, medidas corporales e IMC), registro de cargas en rutinas y comunicación entre entrenadores y atletas se realizaban de manera manual o fragmentada. Esto generaba:
* Falta de avisos oportunos antes del vencimiento de la suscripción.
* Pérdida del historial de medidas y progresión de pesos levantados.
* Baja retención al no contar con incentivos visuales ni seguimiento continuo del coach.
* Descontrol en pedidos de artículos deportivos del gimnasio.

### 1.2 Objetivo General
Desarrollar e implementar una aplicación web full-stack con **HTML5, CSS3 responsivo, JavaScript nativo, PHP 8 y MySQL** (sin frameworks externos) que digitalice la gestión de clientes de Rudo's Gym con persistencia real de datos, control de acceso por roles y operaciones CRUD seguras.

---

## 2. Arquitectura y Estructura de Carpetas del Proyecto

```text
Proyecto Rudo's Gym/
├── app/Services/
│   ├── PresenciaService.php          # Heartbeat, presencia, away message con cooldown y quick replies
│   ├── ArchivoService.php            # Validación segura de archivos (MIME real con finfo, máx. 2 MB)
│   ├── NotificacionService.php       # Alertas de vencimiento y contadores de no leídos
│   └── QrService.php                 # Pase QR determinístico en SVG y Check-in de recepción
├── api/
│   └── chat_api.php                  # Endpoint JSON asíncrono (polling, doble check y acciones rápidas)
├── cron/
│   └── revisar_vencimientos.php      # Cron Job CLI para Railway (alertas automáticas de caducidad)
├── config/
│   └── conexion.php                  # Conexión PDO a MySQL (XAMPP local y Railway)
├── includes/
│   ├── auth.php                      # Sesiones HttpOnly/SameSite/Secure, roles, CSRF y XSS
│   ├── navbar.php                    # Menú responsivo con badges de mensajes/notificaciones y rol Admin
│   └── footer.php                    # Pie de página y carga de script JS
├── database/
│   ├── rudos_gym.sql                 # Creación de 24 tablas normalizadas + índices + datos iniciales
│   └── migrations/
│       └── 002_produccion_presencia_admin.sql
├── uploads/.htaccess                 # Bloquea ejecución de PHP en archivos subidos
├── css/styles.css                    # CSS3 externo (Flexbox, Grid y @media queries)
├── js/main.js                        # Validaciones, ciclos for, IMC y motor AJAX del chat
├── img/                              # Fotografía real del gimnasio y logotipo oficial
├── docs/                             # Documentación, lista de cotejo y casos de uso
├── index.php                         # Inicio, planes dinámicos y contacto (POST)
├── login.php                         # Inicio de sesión con password_verify() y rate limiting
├── registro.php                      # Alta transaccional de nuevos atletas con QR único
├── recuperar.php                     # Recuperación real con tokens SHA-256 (30 min)
├── logout.php                        # Cierre seguro de sesión
├── perfil.php                        # Perfil, pase QR, notificaciones y subida de avatar
├── suscripcion.php                   # Membresía, alertas, subida de comprobantes y tickets (GET)
├── seguimiento.php                   # IMC, gráfica, medidas y entrenamientos (CRUD)
├── logros.php                        # Racha, logros automáticos y metas (CRUD)
├── tienda.php                        # Catálogo filtrado (GET), carrito y pedidos (CRUD)
├── chat.php                          # Chat híbrido en vivo, ausencia con cooldown y Panel del Coach
├── admin.php                         # Panel Administrativo: QR Check-in, pagos, inventario y coaches
└── nixpacks.toml                     # Configuración de despliegue PHP 8.2 en Railway
```

---

## 3. Diseño de la Base de Datos MySQL (Normalizada en 1FN, 2FN y 3FN)

La base de datos **`rudos_gym`** cuenta con **24 tablas relacionales** bajo el motor `InnoDB` con índices compuestos de rendimiento, cumpliendo integridad referencial mediante llaves primarias (`PRIMARY KEY`) y foráneas (`FOREIGN KEY`).

### 3.1 Diagrama Entidad-Relación (Resumen de Relaciones)

```mermaid
erDiagram
    roles ||--o{ usuarios : "asigna"
    usuarios ||--o{ usuarios : "coach_asignado"
    planes_suscripcion ||--o{ suscripciones : "define"
    usuarios ||--o{ suscripciones : "contratada_por"
    suscripciones ||--o{ pagos : "genera"
    usuarios ||--o{ medidas_corporales : "registra"
    usuarios ||--o{ rutinas : "recibe_o_asigna"
    rutinas ||--o{ rutina_ejercicios : "contiene"
    ejercicios ||--o{ rutina_ejercicios : "detalle"
    ejercicios ||--o{ registros_entrenamiento : "ejecutado"
    usuarios ||--o{ registros_entrenamiento : "realiza"
    usuarios ||--o{ usuario_logros : "desbloquea"
    logros_catalogo ||--o{ usuario_logros : "catalogo"
    usuarios ||--|| rachas_asistencia : "mantiene"
    usuarios ||--o{ metas_personales : "define"
    categorias_producto ||--o{ productos : "clasifica"
    usuarios ||--o{ pedidos : "solicita"
    pedidos ||--o{ detalle_pedidos : "incluye"
    productos ||--o{ detalle_pedidos : "articulo"
    usuarios ||--o{ mensajes_chat : "intercambia"
    usuarios ||--o{ comentarios_progreso : "evalua"
```

### 3.2 Diccionario Resumido de Tablas

| # | Tabla | Clave Primaria | Claves Foráneas | Propósito |
| :-: | :--- | :--- | :--- | :--- |
| 1 | `roles` | `id_rol` | — | Catálogo de roles (`Atleta`, `Coach`, `Administrador`) — 3FN. |
| 2 | `usuarios` | `id_usuario` | `id_rol`, `id_coach_asignado` | Cuentas de acceso con contraseña cifrada (`bcrypt`), perfil y rol. |
| 3 | `planes_suscripcion` | `id_plan` | — | Catálogo de planes (Mensual, Trimestral, Semestral, Anual) — 3FN. |
| 4 | `suscripciones` | `id_suscripcion` | `id_usuario`, `id_plan` | Vigencia y estado de la membresía de cada cliente. |
| 5 | `pagos` | `id_pago` | `id_usuario`, `id_suscripcion` | Historial de pagos con `folio_ticket` único y método de pago. |
| 6 | `medidas_corporales` | `id_medida` | `id_usuario` | Peso, altura, IMC calculado y medidas antropométricas. |
| 7 | `ejercicios` | `id_ejercicio` | — | Catálogo de ejercicios y grupo muscular — 3FN. |
| 8 | `rutinas` | `id_rutina` | `id_usuario_cliente`, `id_usuario_coach` | Programas de entrenamiento asignados por coaches. |
| 9 | `rutina_ejercicios` | `id_rutina_ejercicio` | `id_rutina`, `id_ejercicio` | Relación 2FN de series, repeticiones y descanso por rutina. |
| 10 | `registros_entrenamiento` | `id_entrenamiento` | `id_usuario`, `id_ejercicio` | Bitácora diaria de pesos, series y repeticiones reales. |
| 11 | `logros_catalogo` | `id_logro` | — | Catálogo de insignias y criterios de desbloqueo — 3FN. |
| 12 | `usuario_logros` | `id_usuario_logro` | `id_usuario`, `id_logro` | Relación de logros desbloqueados con fecha (`UNIQUE`). |
| 13 | `rachas_asistencia` | `id_racha` | `id_usuario` | Conteo semanal de asistencia y mejor racha histórica. |
| 14 | `metas_personales` | `id_meta` | `id_usuario` | Metas individuales con valor inicial, actual, objetivo y avance (%). |
| 15 | `categorias_producto` | `id_categoria` | — | Catálogo de categorías de la tienda — 3FN. |
| 16 | `productos` | `id_producto` | `id_categoria` | Inventario, precios y descripciones de artículos oficiales. |
| 17 | `pedidos` | `id_pedido` | `id_usuario` | Cabecera de compras con dirección, envío, total y estado. |
| 18 | `detalle_pedidos` | `id_detalle_pedido` | `id_pedido`, `id_producto` | Relación 2FN de productos, cantidades y subtotales por pedido. |
| 19 | `mensajes_chat` | `id_mensaje` | `id_remitente`, `id_destinatario` | Mensajes persistentes entre coaches y clientes. |
| 20 | `comentarios_progreso` | `id_comentario` | `id_coach`, `id_cliente` | Retroalimentación estructurada por área evaluada. |
| 21 | `mensajes_contacto` | `id_contacto` | — | Consultas enviadas desde el formulario público de `index.php`. |
| 22 | `configuracion_ausencia` | `id_config` | `id_usuario` | Configuración 3FN de horario, mensaje programado y cooldown anti-spam. |
| 23 | `password_resets` | `id_reset` | `id_usuario` | Tokens SHA-256 de un solo uso con expiración (30 min) para recuperar acceso. |
| 24 | `notificaciones` | `id_notificacion` | `id_usuario` | Alertas automatizadas de caducidad, consultas urgentes y aprobación de pagos. |

### 3.3 Código SQL de Creación
El código SQL completo de creación, inserción de datos iniciales y consultas de verificación se encuentra en [`database/rudos_gym.sql`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/database/rudos_gym.sql).

---

## 4. Medidas de Seguridad Implementadas

1. **Consultas Preparadas con PDO:** Todas las sentencias SQL en PHP utilizan `$pdo->prepare()` y `execute()` con `PDO::ATTR_EMULATE_PREPARES => false`, eliminando el riesgo de Inyección SQL.
2. **Contraseñas Cifradas:** Uso de `password_hash(..., PASSWORD_DEFAULT)` (bcrypt) en el registro y `password_verify()` en el inicio de sesión; nunca se almacenan ni muestran contraseñas en texto plano.
3. **Protección de Sesiones y Control de Acceso:** `requerirLogin()` bloquea el acceso a páginas privadas sin sesión activa, `session_regenerate_id(true)` evita fijación de sesión y `esCoach()` restringe el Panel del Coach y la asignación de rutinas exclusivamente a entrenadores.
4. **Prevención de XSS y CSRF:** Toda salida impresa en HTML pasa por `htmlspecialchars()` (`e()`) y todos los formularios `POST` validan un token CSRF único por sesión (`validarCsrf()`).
5. **Doble Validación (Cliente y Servidor):** JavaScript valida formatos y campos obligatorios antes del envío (`js/main.js`), y PHP vuelve a validar todos los datos en el servidor antes de tocar MySQL.

---

## 5. Instalación, Ejecución y Acceso al Sistema

### 5.1 Ejecución Local (XAMPP)
1. Abrir **XAMPP Control Panel** e iniciar **MySQL** (y Apache si se usa `htdocs`).
2. Entrar a `http://localhost/phpmyadmin`, crear la base de datos **`rudos_gym`** e importar [`database/rudos_gym.sql`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/database/rudos_gym.sql).
3. En PowerShell dentro de la carpeta del proyecto ejecutar:
   ```powershell
   & "C:\xampp\php\php.exe" -S localhost:8000
   ```
4. Abrir en el navegador `http://localhost:8000/index.php`.

### 5.2 Despliegue en Railway
1. Subir el proyecto a GitHub y crear un proyecto en **Railway** con los servicios **MySQL** + **GitHub Repo**.
2. Importar `database/rudos_gym.sql` en la base de datos MySQL de Railway.
3. Vincular `MYSQL_URL=${{MySQL.MYSQL_URL}}` en las variables del servicio PHP y generar el dominio público.

### 5.3 Credenciales de Acceso de Prueba
* **Atleta (Carlos Mendoza):** `atleta@rudosgym.com` / `rudo123` (QR: `RG-QR-ATLETA003`)
* **Atleta Nuevo (Ana García):** `nuevo@rudosgym.com` / `rudo123` (QR: `RG-QR-ATLETA004`)
* **Coach Principal (Roberto):** `coach@rudosgym.com` / `coach123` (QR: `RG-QR-COACH001`)
* **Administrador (Recepción/Finanzas):** `admin@rudosgym.com` / `admin123` (QR: `RG-QR-ADMIN007`)

---

## 6. Evidencia Fotográfica (Capturas de Pantalla)

*(Inserta aquí tus capturas de pantalla después de probar el sistema en el navegador en modo escritorio y móvil)*:

1. **Página de Inicio (`index.php`) — Vista Escritorio y Vista Celular (Responsive)**
2. **Inicio de Sesión (`login.php`) y Registro de Usuario (`registro.php`)**
3. **Perfil Personal y Actualización de Datos (`perfil.php`)**
4. **Suscripción, Registro de Pago y Ticket Dinámico (`suscripcion.php`)**
5. **Seguimiento Físico, Calculadora IMC y Gráfica de Evolución (`seguimiento.php`)**
6. **Logros, Racha y CRUD de Metas Personales (`logros.php`)**
7. **Tienda, Filtros, Carrito y Pedidos (`tienda.php`)**
8. **Chat Coach-Cliente y Panel Exclusivo del Coach (`chat.php`)**
9. **Base de Datos `rudos_gym` en phpMyAdmin / Railway**
