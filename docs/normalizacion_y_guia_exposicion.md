# Guía Completa de Exposición — Escala Estimativa 2.4 (“Web Developer Sr”)

Este documento está diseñado como tu guía de estudio y apoyo para la evaluación frente al docente (**Ing. Ernesto Palomo García**). Cubre punto por punto los **indicadores de la lista de cotejo** y explica paso a paso cada una de las **18 funciones de JavaScript** implementadas en [`js/main.js`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/js/main.js).

---

## Parte 1: Desglose de los Indicadores de Evaluación

### Indicador 1: El proyecto se implementa en un establecimiento real
* **Qué explicar:**
  * El sistema web fue desarrollado para **Rudo's Gym**, un gimnasio real cuyos colores institucionales (negro `#0d0d0d` y rojo carmesí `#c5282f`), logotipo oficial (`img/rudos-logo.png`) y fotografía real de las instalaciones (`img/rudos-hero.jpg`) están integrados en la plataforma.
  * El sistema resuelve las necesidades operativas reales del gimnasio en **7 módulos**:
    1. **Gestión de Suscripción y Pagos** ([`suscripcion.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/suscripcion.html))
    2. **Seguimiento Físico y Calculadora de IMC** ([`seguimiento.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/seguimiento.html))
    3. **Gamificación, Racha y Metas** ([`logros.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/logros.html))
    4. **Visualización de Progreso y Estadísticas** ([`perfil.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/perfil.html) y [`seguimiento.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/seguimiento.html))
    5. **Tienda de Artículos Deportivos** ([`tienda.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/tienda.html))
    6. **Perfil Personalizable del Atleta** ([`perfil.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/perfil.html))
    7. **Comunicación Coach-Cliente y Asignación de Rutinas** ([`chat.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/chat.html))

---

### Indicador 2: Dominio del tema, seguridad en la explicación y resolución de dudas
* **Guion rápido de apertura (30 segundos):**
  > *"Buenos días profesor. Presento la plataforma web de **Rudo's Gym**, desarrollada 100% con código nativo (HTML5, CSS3 puro y JavaScript sin librerías externas) y respaldada por una base de datos relacional en MySQL normalizada hasta la Tercera Forma Normal. La aplicación permite desde el acceso por roles (Atleta y Coach) hasta el cálculo automático de IMC, generación de tickets de pago, carrito de tienda y asignación de rutinas."*
* **Preguntas frecuentes del profesor y cómo responderlas:**
  * **¿Por qué los botones de los formularios tienen `type="button"` en lugar de `type="submit"`?**
    * *Respuesta:* Porque `type="submit"` recarga la página por defecto al enviar el formulario. Con `type="button"` ejecutamos nuestra función en `onclick="miFuncion()"` y actualizamos la página en tiempo real con `.innerHTML` y `.textContent` sin perder los datos en pantalla.
  * **¿Cómo validan que el usuario no meta letras en un campo numérico como Peso o Altura?**
    * *Respuesta:* Convertimos el valor con `parseFloat()` o `Number()`, verificamos con `isNaN()` si no es un número válido y con `Number.isInteger()` cuando exigimos números enteros (como edad, altura en cm, meses o series).

---

### Indicador 3: La página Web está diseñada con HTML5 y no contiene librerías prediseñadas
* **Qué demostrar:**
  * Todas las páginas inician con la declaración estándar de HTML5 `<!DOCTYPE html>` y `<html lang="es">`.
  * **Estructura Semántica HTML5 Completa:** Las 9 páginas utilizan las etiquetas semánticas nativas de HTML5 para organizar el documento:
    * `<nav class="nav-fondo">` para la barra de navegación superior.
    * `<header>` para el hero principal y los encabezados de cada página.
    * `<main>` para envolver el contenido principal de cada vista.
    * `<section class="seccion">` para dividir cada bloque temático.
    * `<article>` para tarjetas independientes (tickets de pago, metas personales, paneles informativos, contenedor del chat).
    * `<aside>` para contenido complementario (frases motivacionales, avisos de renovación, lista lateral de conversaciones).
    * `<footer class="footer">` para el pie de página institucional.
  * **Cero uso de frameworks:** No existe ningún enlace a Bootstrap, Tailwind, jQuery, FontAwesome ni librerías externas. Todo el diseño y la lógica fueron programados desde cero.

---

### Indicador 4: Manejan y describen bien las etiquetas utilizadas en la página
* **Resumen de las etiquetas clave que debes saber describir:**
  * **Estructura y Contenedores Semánticos HTML5:**
    * `<head>`, `<meta>`, `<title>`, `<link>`: Configuración de codificación UTF-8, título de la pestaña y conexión con el archivo CSS.
    * `<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<aside>`, `<footer>`: Etiquetas semánticas de HTML5 que dan significado estructural a cada parte de la interfaz.
    * `<div>`: Contenedor genérico de bloque usado para centrar el ancho máximo (`.contenedor`) o envolver barras de progreso.
  * **Texto y Tipografía:**
    * `<h1>`, `<h2>`: Encabezados jerárquicos para títulos principales y subtítulos de sección.
    * `<p>`: Párrafos de texto descriptivo.
    * `<strong>` y `<em>`: Énfasis fuerte (negritas semánticas) y énfasis en cursiva (usados también en el logotipo `<strong>RUDO'S</strong> <em>GYM</em>`).
    * `<hr>` y `<br>`: Línea divisoria horizontal (con clase `.hr-acento` en color rojo) y salto de línea.
  * **Multimedia y Enlaces:**
    * `<img>`: Inserción de imágenes con atributos `src` (ruta) y `alt` (texto alternativo de accesibilidad).
    * `<a>`: Hipervínculos de navegación entre las 9 páginas (`href="pagina.html"`).
  * **Listas y Tablas:**
    * `<ul>`, `<ol>`, `<li>`: Listas desordenadas (beneficios de planes, ejercicios) y listas ordenadas (metas numeradas y recomendaciones del coach).
    * `<table>`, `<tr>`, `<th>`, `<td>`: Tablas para estructurar la barra de navegación, historiales de pagos/medidas, catálogo de tienda y maquetación en columnas.
  * **Formularios e Interactividad:**
    * `<form>`, `<label>`, `<input>`, `<select>`, `<option>`, `<textarea>`, `<button>`: Captura de datos del usuario conectada mediante el atributo `id` con `document.getElementById("id")` en JavaScript.

---

### Indicador 5: Aplica estilos CSS correctamente
* **Qué destacar de [`css/styles.css`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/css/styles.css):**
  * **Paleta de colores oscura deportiva:** Fondo principal `#0d0d0d`, tarjetas `#1a1a1a`, rojo primario `#c5282f`, acento dorado `#d4a437` y verde de éxito `#2ecc71`.
  * **Modelo de Caja (Box Model):** Uso de `box-sizing: border-box` en el selector universal `*`, control de márgenes (`margin`), relleno interno (`padding`), bordes (`border`, `border-radius`) y dimensiones (`width`, `max-width`, `min-height`).
  * **Fondo Hero:** Uso combinado de `background-image: url("../img/rudos-hero.jpg")`, `background-size: cover`, `background-position: center`, `background-repeat: no-repeat`, `background-attachment: fixed` y `text-shadow` en el título principal.
  * **Interactividad visual:** Uso de la pseudoclase `:hover` en enlaces de navegación, botones y filas de tablas, y `:focus` con `outline` en los campos de formulario.

---

### Indicador 6: Aplica JavaScript con Generador de Funciones
* **Qué significa "Generador de Funciones":**
  * Es la estructuración modular del código JavaScript mediante funciones declaradas con la palabra reservada `function nombreFuncion(parametros) { ... }` que se invocan a través de eventos `onclick` en el HTML (tal como se vio en la **Práctica 11**).
  * En [`js/main.js`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/js/main.js) implementamos **18 funciones** que utilizan exclusivamente:
    * **Variables:** `let` (valores que cambian como el total del carrito o la racha) y `const` (referencias a elementos del DOM o cálculos fijos).
    * **Manipulación del DOM:** `document.getElementById("id")`, lectura de inputs con `.value`, y escritura dinámica con `.innerHTML` y `.textContent`.
    * **Blindaje antierrores:** `.trim()`, `.toLowerCase()`, `.toUpperCase()`, `Number()`, `parseFloat()`, `isNaN()`, `Number.isInteger()`, `Math.round()` y `Math.floor()`.
*(Ver el desglose completo de las 18 funciones en la **Parte 2** de esta guía).*

---

### Indicador 7: Tiene sistema de acceso
* **Dónde se encuentra y cómo funciona:**
  * Conformado por [`login.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/login.html), [`registro.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/registro.html) y las tablas `roles` y `usuarios` en [`database/rudos_gym.sql`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/database/rudos_gym.sql).
  * **En `login.html`:**
    * Valida que el correo y la contraseña no estén vacíos.
    * Limpia espacios con `.trim()` y normaliza el correo con `.toLowerCase()`.
    * Distingue entre **3 perfiles de acceso** mediante condicionales `if / else if / else` y operadores lógicos `&&` y `||`:
      1. **Atleta Rudo** (`atleta@rudosgym.com` / `rudo123`) → Concede acceso al Perfil del Atleta.
      2. **Nuevo Miembro** (`nuevo@rudosgym.com` / `rudo123`) → Concede acceso a Seguimiento Físico.
      3. **Coach Principal / Administrador** (`coach@rudosgym.com` / `coach123`) → Concede acceso al Panel del Coach en `chat.html`.
    * Incluye botones de **Acceso Rápido (`CARGAR`)** para rellenar automáticamente las credenciales durante la demostración frente al docente.
  * **En `registro.html`:**
    * Verifica que todos los campos estén completos, que el peso (`30` a `280` kg) y la altura entera (`100` a `240` cm) sean válidos, que la contraseña y su confirmación coincidan (`password === confirmar`), y calcula automáticamente el **IMC inicial** del nuevo miembro.

---

### Indicador 8: La Base de Datos implementada cumple con la Normalización
* **Archivo:** [`database/rudos_gym.sql`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/database/rudos_gym.sql) (18 tablas relacionales en motor `InnoDB` con llaves primarias `PRIMARY KEY` y foráneas `FOREIGN KEY`).
* **Cómo explicar las 3 Formas Normales al profesor:**
  1. **Primera Forma Normal (1FN — Atomicidad):**
     * Cada columna guarda un único valor atómico; no hay listas de valores repetidos en una misma celda.
     * *Ejemplo:* En vez de meter una lista de productos dentro de la tabla `pedidos`, los productos comprados se separan fila por fila en la tabla `detalle_pedidos`. Igual ocurre con `rutinas` y `rutina_ejercicios`.
  2. **Segunda Forma Normal (2FN — Dependencia Funcional Completa):**
     * En todas las tablas intermedias, los atributos no-clave dependen completamente de la combinación de sus llaves y no solo de una parte.
     * *Ejemplo:* En `detalle_pedidos`, la `cantidad` y el `subtotal` dependen tanto del pedido (`id_pedido`) como del producto (`id_producto`), mientras que el nombre y descripción del artículo viven en la tabla `productos`.
  3. **Tercera Forma Normal (3FN — Sin Dependencias Transitivas):**
     * Ninguna columna depende de otra columna que no sea la llave primaria; para ello se crearon tablas catálogo independientes:
       * `roles` (separada de `usuarios` mediante `id_rol`).
       * `planes_suscripcion` (el precio y duración en meses están en el catálogo de planes, no repetidos en `suscripciones`).
       * `categorias_producto` (separada de `productos` mediante `id_categoria`).
       * `ejercicios` (catálogo de ejercicios separado de `rutina_ejercicios` y `registros_entrenamiento`).
       * `logros_catalogo` (catálogo de insignias separado de `usuario_logros`).

---

### Indicador 9: Manipula el lenguaje del lado del servidor (HTML y SQL en el servidor)
* **Cómo demostrarlo frente al docente:**
  1. **Manipulación de la Base de Datos en el Servidor (phpMyAdmin / MySQL):**
     * Importar [`database/rudos_gym.sql`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/database/rudos_gym.sql) y ejecutar en la pestaña **SQL** las 4 consultas incluidas al final del archivo:
       * **Consulta `SELECT` con `INNER JOIN`:** Une `usuarios`, `suscripciones`, `planes_suscripcion` y `rachas_asistencia` para mostrar qué plan y qué racha tiene cada atleta.
       * **Consulta `SELECT` con `WHERE` y `ORDER BY`:** Muestra el historial de medidas e IMC de Carlos Mendoza (`id_usuario = 3`).
       * **Sentencia `UPDATE`:** Incrementa en vivo la racha semanal de asistencia de un atleta.
       * **Sentencia `DELETE`:** Elimina un registro específico por su llave primaria (`id_meta`).
  2. **Manipulación del código HTML/JS en el Servidor:**
     * Desde el administrador de archivos del servidor, abrir cualquier archivo `.html` o [`js/main.js`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/js/main.js), editar un texto o valor en vivo, guardar los cambios y recargar el navegador para mostrar cómo se refleja inmediatamente.

---

## Parte 2: Explicación Detallada de las 18 Funciones de JavaScript (`js/main.js`)

A continuación se explica qué hace cada función de [`js/main.js`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/js/main.js) por si el profesor te pide explicar cualquiera de ellas línea por línea:

---

### 1. Módulo de Inicio y Contacto ([`index.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/index.html))

#### 1.1 `cotizarPlanInteractivo(nombrePlan, costoMensual)`
* **Parámetros que recibe:** El nombre del plan (ej. `'Plan Trimestral'`) y su costo mensual base (`400`).
* **Cómo funciona:**
  1. Abre una ventana `prompt()` pidiendo al usuario cuántos meses desea contratar (1 a 24).
  2. Valida con `.trim()`, `Number()`, `isNaN()` y `Number.isInteger()` que el usuario haya escrito un número entero entre 1 y 24.
  3. Usa condicionales `if / else if / else` para asignar un porcentaje de descuento según los meses (`20%` para 12 o más meses, `15%` para 6+, `10%` para 3+).
  4. Calcula el ahorro redondeado con `Math.round()`, las sesiones de coach de cortesía con `Math.floor(meses / 3)` y muestra el desglose completo con `alert()`.

#### 1.2 `enviarFormularioContacto()`
* **Cómo funciona:**
  1. Obtiene con `document.getElementById()` los campos `contacto-nombre`, `contacto-email` y `contacto-mensaje`.
  2. Limpia espacios con `.trim()` y pasa el correo a minúsculas con `.toLowerCase()`.
  3. Si algún campo está vacío (`=== ""`), muestra un mensaje de error en rojo dentro de `#resultado-contacto` usando `.innerHTML` y lanza un `alert()`.
  4. Si todo es válido, muestra un panel de confirmación con el nombre en mayúsculas (`.toUpperCase()`) y limpia los tres campos asignando `.value = ""`.

---

### 2. Módulo de Sistema de Acceso ([`login.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/login.html) y [`registro.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/registro.html))

#### 2.1 `autocompletarLoginDemo(correoDemo, passwordDemo)`
* **Parámetros que recibe:** Correo y contraseña de la cuenta demo seleccionada en la tabla.
* **Cómo funciona:** Rellena automáticamente `login-email` y `login-password` usando `.value` y muestra un aviso en `#mensaje-login` indicando que la cuenta fue cargada.

#### 2.2 `validarInicioSesion()`
* **Cómo funciona:**
  1. Lee el correo (`.trim().toLowerCase()`) y la contraseña (`.trim()`).
  2. Verifica que no estén vacíos.
  3. Con `if / else if / else` compara las credenciales contra los usuarios registrados (`atleta@rudosgym.com`, `nuevo@rudosgym.com`, `coach@rudosgym.com`).
  4. Si coinciden, inyecta con `.innerHTML` un panel de bienvenida personalizado con el botón de acceso directo a su módulo correspondiente; si no coinciden, muestra un mensaje de credenciales incorrectas.

#### 2.3 `recuperarContrasenaPrompt()`
* **Cómo funciona:** Solicita el correo mediante `prompt()`, verifica que no esté vacío con `.trim()` y confirma con `alert()` el envío de instrucciones a ese correo en minúsculas (`.toLowerCase()`).

#### 2.4 `registrarNuevoUsuario()`
* **Cómo funciona:**
  1. Lee todos los campos del formulario de [`registro.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/registro.html).
  2. Convierte el peso con `parseFloat()` y la altura con `Number()`.
  3. Valida con `if / else if` que ningún campo obligatorio esté vacío, que el peso esté entre `30` y `280` kg, que la altura sea un entero (`Number.isInteger()`) entre `100` y `240` cm, y que `password === confirmar`.
  4. Calcula el **IMC inicial** con la fórmula `Math.round((peso / (alturaMetros * alturaMetros)) * 10) / 10` y genera en `#resultado-registro` la tarjeta de bienvenida del nuevo atleta.

---

### 3. Módulo de Perfil de Usuario ([`perfil.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/perfil.html))

#### 3.1 `guardarCambiosPerfil()`
* **Cómo funciona:**
  1. Lee los inputs `nombre`, `email`, `telefono` y `bio` y les aplica `.trim()`.
  2. Verifica que ninguno esté vacío.
  3. Actualiza en vivo el título `<h1>` de la cabecera (`#perfil-nombre-titulo`) y el resumen biográfico (`#perfil-bio-resumen`) usando `.textContent`, y muestra un panel verde de confirmación en `#mensaje-perfil` con `.innerHTML`.

---

### 4. Módulo de Suscripción y Pagos ([`suscripcion.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/suscripcion.html))

#### 4.1 `verTicketHistorial(folio, concepto, monto, metodo, fecha, vigencia)`
* **Parámetros que recibe:** Los 6 datos del pago seleccionado en la tabla de historial.
* **Cómo funciona:** Actualiza el contenedor `#ticket-detalle` usando `.innerHTML` para mostrar en pantalla el recibo detallado correspondiente a ese pago histórico.

#### 4.2 `registrarNuevoPago()`
* **Cómo funciona:**
  1. Lee el plan elegido (`tipo-plan`), método de pago (`metodo-pago`), referencia bancaria (`referencia`) y notas (`notas`).
  2. Valida que el número de referencia no esté vacío y lo convierte a mayúsculas con `.toUpperCase()`.
  3. Mediante `if / else if / else` asigna el nombre del plan, el monto (`$500`, `$1,200`, `$2,100` o `$3,600`) y la nueva fecha de vencimiento.
  4. Genera un folio consecutivo (`RG-2026-0848`, etc.), **agrega una nueva fila** a la tabla `#tabla-historial-pagos` concatenando `tablaPagos.innerHTML = tablaPagos.innerHTML + "<tr>...</tr>"`, actualiza el **Ticket de Pago**, y cambia la alerta amarilla de vencimiento (`#alerta-vencimiento`) por un mensaje verde de membresía renovada.

---

### 5. Módulo de Seguimiento Físico ([`seguimiento.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/seguimiento.html))

#### 5.1 `calcularIMCUsuario()`
* **Cómo funciona:**
  1. Lee `imc-peso`, `imc-altura` e `imc-edad`.
  2. Convierte peso y altura con `parseFloat()` y edad con `Number()`, validando rangos reales y que la edad sea entera (`Number.isInteger()`).
  3. Calcula $\text{IMC} = \frac{\text{peso}}{(\text{altura}/100)^2}$ y lo redondea a un decimal con `Math.round(imcSinRedondear * 10) / 10`.
  4. Clasifica con `if / else if / else` en **Bajo Peso** (`< 18.5`), **Peso Normal** (`18.5` a `< 25`), **Sobrepeso** (`25` a `< 30`) u **Obesidad** (`>= 30`) y actualiza el número, categoría y recomendación en la tarjeta de resultado.

#### 5.2 `guardarMedidasCorporales()`
* **Cómo funciona:**
  1. Lee con `parseFloat()` las medidas corporales (peso, pecho, cintura, cadera, bícep derecho) y valida con `isNaN()` que todas sean números mayores a cero.
  2. Calcula el IMC correspondiente al nuevo peso y **agrega una nueva fila** a la tabla `#tabla-historial-medidas` usando `.innerHTML`.

#### 5.3 `registrarSesionEntrenamiento()`
* **Cómo funciona:**
  1. Lee el ejercicio seleccionado, series (`Number()`), repeticiones (`Number()`) y peso usado (`parseFloat()`).
  2. Verifica con `Number.isInteger()` que las series y repeticiones sean números enteros positivos.
  3. Calcula el **volumen total levantado** ($\text{series} \times \text{repeticiones} \times \text{peso}$) redondeado con `Math.round()` y agrega la sesión a la tabla `#tabla-sesiones-hoy`.

---

### 6. Módulo de Gamificación y Metas ([`logros.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/logros.html))

#### 6.1 `registrarAsistenciaDia()`
* **Cómo funciona:**
  1. Verifica la variable global `asistenciaSabadoRegistrada` para evitar que se registre dos veces el mismo día.
  2. Incrementa `diasAsistidosSemana` y `rachaSemanasActual` en `+ 1`.
  3. Cambia la celda del sábado (`#celda-dia-sabado`) a `"S<br>✓"`, actualiza el número grande de racha (`#racha-numero-actual`) con `.textContent` y muestra un mensaje de felicitación en verde.

#### 6.2 `agregarNuevaMeta()`
* **Cómo funciona:**
  1. Lee el título de la meta, tipo, valor objetivo (`parseFloat()`), fecha límite y descripción.
  2. Valida que el título y la fecha no estén vacíos y que el valor objetivo sea mayor a cero.
  3. Inserta dinámicamente una nueva tarjeta `.meta-item` con su barra de progreso dentro de `#contenedor-metas-lista` usando `.innerHTML`.

---

### 7. Módulo de Tienda y Carrito ([`tienda.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/tienda.html))

#### 7.1 `actualizarTotalesCarritoDOM()`
* **Cómo funciona:** Revisa qué método de envío está seleccionado en `#metodo-envio` (`$0` recoger en gym, `$50` local, `$120` nacional), suma `subtotalCarrito + CostoEnvioActual` y actualiza los textos de subtotal y gran total en pantalla.

#### 7.2 `agregarProductoCarrito(nombreProducto, precioUnitario)`
* **Parámetros que recibe:** Nombre del artículo y su precio al hacer clic en el botón `AGREGAR` de cualquiera de los 8 productos.
* **Cómo funciona:** Suma el precio a la variable global `subtotalCarrito`, incrementa `totalArticulosCarrito`, agrega la fila del producto a `#tabla-carrito-items` con `.innerHTML` y llama a `actualizarTotalesCarritoDOM()`.

#### 7.3 `vaciarCarritoCompras()`
* **Cómo funciona:** Reinicia `subtotalCarrito = 0` y `totalArticulosCarrito = 0`, deja únicamente el encabezado de `#tabla-carrito-items` y actualiza los totales a `$0.00 MXN`.

#### 7.4 `confirmarPedidoTienda()`
* **Cómo funciona:**
  1. Verifica que el carrito no esté vacío (`totalArticulosCarrito > 0`) y que los datos de envío (nombre, dirección y teléfono) estén completos.
  2. Genera un número de orden consecutivo (`#RG-0143`, etc.), agrega el pedido a la tabla `#tabla-mis-pedidos` con estado `EN PROCESO` y vacía el carrito tras confirmar la compra.

---

### 8. Módulo de Comunicación Coach-Cliente ([`chat.html`](file:///c:/Users/encis/Proyecto%20Rudo's%20Gym/chat.html))

#### 8.1 `seleccionarConversacion(nombreCoach, estadoDetalle)`
* **Parámetros que recibe:** Nombre del coach o soporte y su especialidad/estado en línea.
* **Cómo funciona:** Al hacer clic en una conversación de la columna izquierda, actualiza el título (`#chat-titulo-coach`) y subtítulo (`#chat-subtitulo-coach`) de la ventana de chat usando `.textContent`.

#### 8.2 `enviarMensajeChat()`
* **Cómo funciona:**
  1. Lee el texto escrito en `#input-mensaje-chat` y aplica `.trim()`.
  2. Si no está vacío, evalúa el mensaje en minúsculas (`.toLowerCase()`) con `if / else if / else` para elegir una respuesta contextual del coach.
  3. Agrega al contenedor `#chat-mensajes-lista` tanto la burbuja del cliente (`.mensaje-cliente`) como la respuesta del entrenador (`.mensaje-coach`) usando `.innerHTML`, y limpia el campo de texto.

#### 8.3 `asignarRutinaCliente()`
* **Cómo funciona:**
  1. Lee el cliente seleccionado, el nombre de la rutina, la dificultad y los ejercicios.
  2. Valida que no estén vacíos, muestra un panel de confirmación en `#confirmacion-rutina-asignada` y envía automáticamente un aviso al chat notificando la nueva rutina asignada.

#### 8.4 `enviarComentarioProgreso()`
* **Cómo funciona:**
  1. Lee el cliente, el área evaluada (*Medidas*, *Rendimiento*, *Asistencia* o *General*) y el comentario del coach.
  2. Valida que el comentario no esté vacío e inserta la nueva tarjeta de retroalimentación al principio de `#lista-comentarios-recientes` usando `.innerHTML`.
