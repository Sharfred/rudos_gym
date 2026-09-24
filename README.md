# 🏋️ Rudo's Gym — Aplicación Web para Clientes

## Objetivo General del Proyecto

Desarrollar una aplicación web integral para los clientes del gimnasio **Rudo's Gym** que permita gestionar suscripciones, dar seguimiento al progreso físico, motivar a los usuarios mediante gamificación, ofrecer una tienda de artículos y facilitar la comunicación directa entre coaches y clientes.

**Restricción técnica clave:** Cero uso de frameworks y librerías externas. El proyecto se desarrolla con **HTML, CSS y JavaScript puros**.

---

## Requerimientos Funcionales

### RF-01: Gestión de Suscripción
- El sistema debe permitir registrar pagos detallados (monto, método, fecha).
- El sistema debe generar tickets de pago visuales para cada transacción.
- El sistema debe mostrar avisos automáticos cuando la suscripción esté próxima a caducar (7 días antes).

### RF-02: Seguimiento Físico del Usuario
- El sistema debe permitir registrar medidas corporales (pecho, cintura, cadera, bíceps, muslos).
- El sistema debe permitir registrar rutinas de ejercicios.
- El sistema debe permitir registrar los pesos usados, series y repeticiones en cada ejercicio.
- El sistema debe calcular automáticamente el IMC a partir del peso, altura y edad del usuario.

### RF-03: Gamificación y Motivación
- El sistema debe contar con un catálogo de logros desbloqueables dentro del gimnasio.
- El sistema debe rastrear la racha de asistencia semanal del usuario.
- El sistema debe permitir definir metas personales con barras de progreso y mensajes de motivación.

### RF-04: Visualización de Datos
- El sistema debe mostrar gráficas variadas del progreso del usuario (peso, medidas, asistencia).

### RF-05: Tienda
- El sistema debe mostrar un catálogo de artículos del gimnasio con precios e imágenes.
- El sistema debe permitir agregar productos a un carrito de compras.
- El sistema debe mostrar un historial de pedidos con estados.

### RF-06: Perfil Personal
- El sistema debe permitir a cada usuario personalizar su perfil (avatar, bio, información personal).
- El perfil debe integrar estadísticas, logros, metas y rutinas.

### RF-07: Comunicación Coach-Cliente *(Funcionalidad más importante)*
- Los coaches deben poder chatear en tiempo real con sus clientes.
- Los coaches deben poder asignar rutinas personalizadas a cada cliente.
- Los coaches deben poder ver el progreso de sus clientes (medidas, entrenamientos, asistencia).
- Los coaches deben poder comentar y dar retroalimentación sobre el progreso.

---

## Análisis Orientado a Objetos — Casos de Uso

### Actores del Sistema
| Actor | Descripción |
|-------|------------|
| **Cliente** | Usuario registrado que asiste al gimnasio |
| **Coach** | Entrenador personal que guía a los clientes |
| **Administrador** | Gestiona el sistema, usuarios, productos y suscripciones |

### Casos de Uso Principales

| ID | Caso de Uso | Actor(es) | Descripción |
|----|------------|-----------|-------------|
| CU-01 | Registrarse | Cliente | El usuario crea una cuenta proporcionando datos personales |
| CU-02 | Iniciar Sesión | Cliente, Coach, Admin | Autenticación con correo y contraseña |
| CU-03 | Ver/Editar Perfil | Cliente, Coach | Visualizar y modificar datos personales, avatar, bio |
| CU-04 | Registrar Pago | Cliente, Admin | Registrar un pago de suscripción con comprobante |
| CU-05 | Ver Ticket de Pago | Cliente | Visualizar ticket detallado de un pago |
| CU-06 | Recibir Aviso de Vencimiento | Cliente | Notificación automática de suscripción próxima a vencer |
| CU-07 | Registrar Medidas Corporales | Cliente | Ingresar medidas de pecho, cintura, cadera, bíceps, muslos |
| CU-08 | Calcular IMC | Cliente | Cálculo automático basado en peso y altura |
| CU-09 | Registrar Entrenamiento | Cliente | Registrar ejercicios realizados con peso, series, repeticiones |
| CU-10 | Ver Rutina Asignada | Cliente | Consultar la rutina asignada por su coach |
| CU-11 | Ver Progreso (Gráficas) | Cliente, Coach | Visualizar gráficas de evolución |
| CU-12 | Registrar Asistencia | Cliente | Check-in diario en el gimnasio |
| CU-13 | Ver Racha | Cliente | Consultar racha de asistencia semanal |
| CU-14 | Desbloquear Logro | Cliente | Obtener logro al cumplir criterios |
| CU-15 | Crear/Ver Metas | Cliente | Definir metas personales con objetivo numérico |
| CU-16 | Navegar Tienda | Cliente | Explorar catálogo de productos |
| CU-17 | Comprar Producto | Cliente | Agregar al carrito y realizar pedido |
| CU-18 | Chatear con Coach | Cliente, Coach | Enviar y recibir mensajes en tiempo real |
| CU-19 | Asignar Rutina | Coach | Crear y asignar rutina personalizada a un cliente |
| CU-20 | Comentar Progreso | Coach | Dar retroalimentación sobre medidas o rendimiento del cliente |

---

## Responsabilidades de Desarrollo por Módulo

| Módulo | Páginas HTML | Prioridad | Descripción |
|--------|-------------|-----------|-------------|
| **Autenticación** | login.html, registro.html | Alta | Login, registro, manejo de sesiones |
| **Perfil** | perfil.html | Alta | Datos personales, avatar, estadísticas |
| **Suscripciones** | suscripcion.html | Alta | Planes, pagos, tickets, avisos de vencimiento |
| **Seguimiento Físico** | seguimiento.html | Alta | Medidas, IMC, rutinas, registro de entrenamientos |
| **Gamificación** | logros.html | Media | Logros, rachas, metas personales, motivación |
| **Tienda** | tienda.html | Media | Catálogo, carrito, pedidos |
| **Chat Coach-Cliente** | chat.html | **Crítica** | Chat en tiempo real, panel de coach, asignación de rutinas |
| **Página Principal** | index.html | Media | Landing page, precios, contacto |

---

## Stack Tecnológico

| Capa | Tecnología | Fase |
|------|-----------|------|
| Frontend | HTML5 + CSS3 + JavaScript (vanilla) | Actual (Entrega 1) |
| Backend | PHP 8.2+ (puro, sin frameworks) | Futuro (Entrega 2+) |
| Base de Datos | MySQL 8.0+ | Futuro (Entrega 2+) |
| Chat Tiempo Real | Server-Sent Events (SSE) | Futuro (Entrega 2+) |
| Despliegue | Netlify (frontend) / Railway (full stack) | Actual / Futuro |

---

## Estructura de Archivos (Entrega 1)

```
rudos-gym/
├── index.html              ← Página principal (landing)
├── login.html              ← Inicio de sesión
├── registro.html           ← Registro de usuario
├── perfil.html             ← Perfil del usuario
├── suscripcion.html        ← Suscripción y pagos
├── seguimiento.html        ← Seguimiento físico
├── logros.html             ← Logros y gamificación
├── tienda.html             ← Tienda del gimnasio
├── chat.html               ← Chat coach-cliente
├── css/
│   └── styles.css          ← Hoja de estilos principal
├── docs/
│   └── casos-de-uso.md     ← Análisis de casos de uso
├── README.md               ← Este archivo
├── .gitignore              ← Archivos ignorados por Git
└── netlify.toml            ← Configuración de despliegue
```

---

## Cómo Ejecutar el Proyecto

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/tu-usuario/rudos-gym.git
   cd rudos-gym
   ```

2. **Abrir en el navegador:**
   - Abrir `index.html` directamente en el navegador, o
   - Usar la extensión **Live Server** de Visual Studio Code

3. **Despliegue en Netlify:**
   - Conectar el repositorio de GitHub a Netlify
   - El sitio se desplegará automáticamente

---

## Propiedades CSS Utilizadas

| Propiedad | Uso en el Proyecto |
|-----------|-------------------|
| `background-color` | Fondos de body, secciones, tarjetas, botones, inputs |
| `background-image` | Patrón SVG en la sección hero |
| `background-repeat` | Repetición del patrón en hero |
| `background-position` | Posicionamiento del fondo hero |
| `background-size` | Tamaño del patrón de fondo |
| `background-attachment` | Fondo fijo (parallax) en hero |
| `margin` / `margin-*` | Espaciado exterior en todos los elementos |
| `padding` / `padding-*` | Espaciado interior en todos los elementos |
| `width` | Ancho de tablas, inputs, imágenes |
| `height` | Alto de imágenes, selects, barras de progreso |
| `min-width` | Ancho mínimo de botones |
| `max-width` | Ancho máximo de contenedores y formularios |
| `min-height` | Alto mínimo de hero, textarea, chat |
| `max-height` | Alto máximo de textarea, área de chat |
| `border` | Bordes en tarjetas, inputs, botones, secciones |
| `border-radius` | Esquinas redondeadas en botones, tarjetas, avatares |
| `outline` | Contorno en inputs al hacer focus |
| `box-sizing` | Modelo de caja border-box universal |
| `color` | Colores de texto en toda la aplicación |
| `text-align` | Alineación de texto (center, left, right) |
| `text-transform` | Transformación a mayúsculas en títulos y botones |
| `text-indent` | Sangría en citas motivacionales |
| `letter-spacing` | Espaciado entre letras en headings y nav |
| `line-height` | Interlineado en body y párrafos |
| `text-shadow` | Sombras en títulos hero, estadísticas, rachas |

## Etiquetas HTML Utilizadas

| Etiqueta | Uso en el Proyecto |
|----------|-------------------|
| `<h1>` | Títulos principales de cada página |
| `<h2>` | Subtítulos de secciones |
| `<p>` | Párrafos de contenido, descripciones |
| `<strong>` | Texto en negritas para énfasis |
| `<em>` | Texto en cursiva para acentos (dorado) |
| `<img>` | Avatares, logros, productos de tienda |
| `<a>` | Navegación, links a tickets, enlaces entre páginas |
| `<ul>` | Listas de features, ejercicios |
| `<ol>` | Listas ordenadas de metas |
| `<table>` | Navegación, layout de tarjetas, datos tabulares |
| `<tr>` | Filas de tablas |
| `<th>` | Encabezados de tablas de datos |
| `<td>` | Celdas de tablas |
| `<form>` | Formularios de login, registro, pagos, medidas, chat |
| `<label>` | Etiquetas de campos de formulario |
| `<input>` | Campos de texto, email, password, number, date, file |
| `<textarea>` | Áreas de texto para bio, notas, mensajes |
| `<select>` | Listas desplegables para género, planes, dificultad |
| `<button>` | Botones de acción en formularios |
| `<hr>` | Separadores horizontales entre secciones |
| `<br>` | Saltos de línea en formularios |

---

## Autor

Proyecto desarrollado como **Proyecto Integrador** para la materia de Desarrollo Web.

**Gimnasio:** Rudo's Gym  
**Año:** 2026
