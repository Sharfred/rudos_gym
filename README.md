# 🏋️ Rudo's Gym — Aplicación Web Full-Stack (PHP + MySQL)

Aplicación web integral desarrollada para el gimnasio **Rudo's Gym** sin frameworks ni librerías externas. Integra **HTML5 semántico**, **CSS3 responsivo (Flexbox y Grid)**, **JavaScript nativo**, **PHP 8.2+ con sesiones y consultas preparadas PDO** y **MySQL normalizado (21 tablas en 3FN)**.

---

## Planteamiento del Problema y Objetivo

### Problema que Resuelve
En **Rudo's Gym**, el seguimiento de membresías, vencimientos de pagos, medidas corporales, rutinas de entrenamiento y comunicación entre coaches y clientes se llevaba de forma manual o dispersa en mensajes sueltos, provocando pérdida de historial físico, olvido de renovaciones y dificultad para supervisar el progreso de cada atleta.

### Objetivo General
Implementar una aplicación web completa y segura que centralice en una base de datos relacional la gestión de suscripciones y tickets, el seguimiento físico (IMC, medidas, pesos y gráfica de progreso), la gamificación (logros, rachas y metas), la tienda oficial y la comunicación directa coach-cliente con asignación de rutinas.

---

## Módulos y Funcionalidades (CRUD Completo)

| Módulo | Archivo | Operaciones PHP + MySQL |
| :--- | :--- | :--- |
| **Inicio y Contacto** | `index.php` | Consulta planes desde MySQL (`SELECT`), cotizador interactivo JS y registro de mensajes de contacto (`INSERT` en `mensajes_contacto`). |
| **Sistema de Acceso** | `login.php`, `registro.php`, `recuperar.php`, `logout.php` | Autenticación con `password_verify()`, **rate limiting** (bloqueo temporal tras 5 fallos), recuperación real con tokens SHA-256 (30 min), registro transaccional con QR único y cookies seguras (`HttpOnly`/`SameSite`/`Secure`). |
| **Perfil, QR y Alertas** | `perfil.php` | Estadísticas reales, **Pase QR de acceso** (SVG puro), **subida segura de avatar** (`finfo` MIME), bandeja de notificaciones y edición de perfil (`UPDATE`). |
| **Suscripción y Pagos** | `suscripcion.php` | Aviso automático de vencimiento, historial, consulta de tickets vía `GET`, **subida real de comprobantes (JPG/PNG/WEBP/PDF)** y renovación (`INSERT` + `UPDATE`). |
| **Seguimiento Físico** | `seguimiento.php` | Calculadora IMC en vivo, gráfica visual de peso/IMC, vista de cliente para Coach (`GET ?cliente=ID`), registro (`INSERT`) y eliminación (`DELETE`) de medidas y entrenamientos. |
| **Gamificación y Metas** | `logros.php` | Racha semanal con check-in diario (`UPDATE`), desbloqueo automático de logros en MySQL y CRUD completo de metas personales (`INSERT`, `SELECT`, `UPDATE`, `DELETE`). |
| **Tienda y Pedidos** | `tienda.php` | Filtro por categoría/búsqueda (`GET` + ciclo JS en vivo), carrito en sesión PHP, confirmación transaccional con descuento de stock (`INSERT` + `UPDATE`) y cancelación de pedidos (`UPDATE`). |
| **Chat Híbrido en Vivo** | `chat.php`, `api/chat_api.php` | Mensajería **asíncrona AJAX** (sin recargar) con **presencia en vivo**, doble check de lectura (`✓✓`), **mensaje programado de ausencia con cooldown anti-spam**, **botones rápidos híbridos** (*Ver rutina*, *Mi suscripción*, *Marcar urgente*) y **Panel del Coach** por rol. |
| **Panel de Administración** | `admin.php`, `cron/revisar_vencimientos.php` | KPIs financieros, **Check-In QR en recepción** (valida membresía y suma racha), aprobación de comprobantes de pago, CRUD de inventario de tienda, alta de coaches y **Cron Job** de vencimientos para Railway. |

---

## Estructura de Archivos y Carpetas

```text
Proyecto Rudo's Gym/
├── config/
│   └── conexion.php                  ← Conexión PDO (compatible con XAMPP local y Railway)
├── includes/
│   ├── auth.php                      ← Sesiones, control de acceso, CSRF, XSS, IMC y logros
│   ├── navbar.php                    ← Barra de navegación responsiva (Flexbox + menú móvil)
│   └── footer.php                    ← Pie de página y carga de js/main.js
├── database/
│   └── rudos_gym.sql                 ← Esquema MySQL normalizado (21 tablas + datos demo)
├── css/
│   └── styles.css                    ← Estilos CSS3 puro (Flexbox, Grid y @media responsive)
├── js/
│   └── main.js                       ← Validaciones pre-envío, ciclos for, IMC y menú móvil
├── img/
│   ├── rudos-hero.jpg                ← Fotografía real del gimnasio
│   └── rudos-logo.png                ← Logotipo oficial de Rudo's Gym
├── docs/
│   ├── casos-de-uso.md               ← Análisis de 20 casos de uso
│   ├── reporte_final_proyecto.md     ← Documento formal de entrega con portada y diccionario BD
│   └── normalizacion_y_guia_exposicion.md
├── index.php                         ← Página principal (pública)
├── login.php                         ← Inicio de sesión (pública)
├── registro.php                      ← Registro de atletas (pública)
├── logout.php                        ← Cierre de sesión
├── perfil.php                        ← Perfil y estadísticas (protegida)
├── suscripcion.php                   ← Membresía, pagos y tickets (protegida)
├── seguimiento.php                   ← IMC, medidas, gráfica y rutinas (protegida)
├── logros.php                        ← Racha, logros y metas CRUD (protegida)
├── tienda.php                        ← Catálogo, carrito y pedidos (protegida)
├── chat.php                          ← Chat y Panel del Coach por rol (protegida)
├── nixpacks.toml                     ← Configuración de despliegue PHP 8.2 en Railway
└── README.md                         ← Documentación principal
```

---

## Cómo Instalar y Ejecutar el Proyecto

### Opción A: Entorno Local con XAMPP (Windows)
1. Inicia **Apache** y **MySQL** en el Panel de Control de XAMPP.
2. Abre `http://localhost/phpmyadmin`, crea una base de datos llamada **`rudos_gym`** e importa el archivo [`database/rudos_gym.sql`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/database/rudos_gym.sql).
3. Ejecuta el servidor PHP integrado desde la carpeta del proyecto (o copia la carpeta a `C:\xampp\htdocs\rudos-gym`):
   ```powershell
   & "C:\xampp\php\php.exe" -S localhost:8000
   ```
4. Abre en tu navegador: `http://localhost:8000/index.php`.

### Opción B: Despliegue en Railway (PHP + MySQL)
1. Sube el proyecto a un repositorio en **GitHub**.
2. En **Railway**, crea un nuevo proyecto y agrega dos servicios:
   * **Servicio 1 (Base de datos):** *Add Service → Database → MySQL*. Importa [`database/rudos_gym_railway.sql`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/database/rudos_gym_railway.sql) directamente en la base de datos `railway` (no incluye `CREATE DATABASE` ni `USE`).
   * **Servicio 2 (Aplicación Web):** *Add Service → GitHub Repo* seleccionando este repositorio. Railway detectará automáticamente [`nixpacks.toml`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/nixpacks.toml) y arrancará con [`router.php`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/router.php) (que bloquea acceso a carpetas internas).
3. En la pestaña **Variables** del servicio web, configura:
   * `MYSQL_URL=${{MySQL.MYSQL_URL}}`
   * `APP_TIMEZONE=America/Mexico_City`
4. Genera el dominio público en *Settings → Networking → Generate Domain*.

---

## Cuentas de Acceso (Datos de Prueba)

| Rol | Usuario | Correo Electrónico | Contraseña | Código QR |
| :--- | :--- | :--- | :--- | :--- |
| **Atleta (Membresía Activa)** | Carlos Mendoza | `atleta@rudosgym.com` | `rudo123` | `RG-QR-ATLETA003` |
| **Atleta (Periodo de Prueba)** | Ana García | `nuevo@rudosgym.com` | `rudo123` | `RG-QR-ATLETA004` |
| **Coach (Panel de Entrenador)** | Coach Roberto | `coach@rudosgym.com` | `coach123` | `RG-QR-COACH001` |
| **Administrador (Recepción/Admin)** | Dirección Admin | `admin@rudosgym.com` | `admin123` | `RG-QR-ADMIN007` |
