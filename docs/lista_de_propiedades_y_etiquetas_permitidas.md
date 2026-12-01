# Lista Acumulativa de Etiquetas, Propiedades y Funciones Permitidas
**Actualizada hasta:** Práctica 17 (HTML/CSS) y Práctica 11 (JavaScript)

---

## 1. Etiquetas HTML Permitidas

### Estructura Base y Metadatos
* `<!DOCTYPE html>`
* `<html>`
* `<head>`
* `<meta>`
* `<title>`
* `<link>` *(Enlace a hoja de estilos CSS externa)*
* `<body>`

### Estructura Semántica y Contenedores
* `<header>`
* `<nav>`
* `<main>`
* `<section>`
* `<article>`
* `<aside>`
* `<footer>`
* `<div>`
* `<span>`

### Texto, Tipografía y Multimedia
* `<h1>`, `<h2>`, `<h3>`, `<h4>`, `<h5>`, `<h6>`
* `<p>`
* `<strong>`
* `<em>`
* `<br>`
* `<hr>`
* `<img>` *(Entrega 1 - Imágenes y logotipos)*

### Listas y Navegación (Prácticas 14 - 16 HTML/CSS)
* `<ul>`
* `<ol>`
* `<li>`
* `<a>`

### Tablas (Práctica 17 HTML/CSS)
* `<table>`
* `<caption>`
* `<thead>`
* `<tbody>`
* `<tfoot>`
* `<tr>`
* `<th>`
* `<td>`

### Formularios e Interactividad (Entrega 1 + Práctica 11 JS)
* `<form>`
* `<label>`
* `<input>` *(atributos permitidos: `type="text"`, `type="password"`, `type="email"`, `type="number"`, `type="date"`, `type="tel"`, `id`, `name`, `value`, `placeholder`, `step`)*
* `<textarea>` *(Entrega 1)*
* `<select>` y `<option>` *(Entrega 1)*
* `<button>` *(atributos permitidos: `type="button"`, `type="submit"`, `onclick`)*

### Scripts (Práctica 1 JS en adelante)
* `<script>`

---

## 2. Propiedades y Selectores CSS Permitidos

### Selectores y Pseudoclases
* Selector universal (`*`)
* Selectores de etiqueta, clase (`.clase`) e identificador (`#id`)
* `:hover` *(Prácticas de menús y tablas)*
* `:focus` *(Entrega 1 - Formularios)*
* `:nth-child()` *(con valores `even` y `odd` - Práctica 17)*
* `:last-child`

### Modelo de Caja (Box Model) y Dimensiones
* `box-sizing` (`border-box`)
* `width`, `max-width`, `min-width`
* `height`, `max-height`, `min-height`
* `margin`, `margin-top`, `margin-bottom`, `margin-left`, `margin-right`
* `padding`, `padding-top`, `padding-bottom`, `padding-left`, `padding-right`

### Visualización y Posicionamiento (Prácticas 14 - 16 HTML/CSS)
* `display` (`block`, `inline`, `inline-block`, `none`)
* `list-style`, `list-style-type` (`none`, `disc`, `circle`, `square`, `decimal`)

### Colores y Fondos (Entrega 1)
* `color`
* `background-color`
* `background-image`
* `background-repeat`
* `background-position`
* `background-size`
* `background-attachment`

### Tipografía y Alineación de Texto (Entrega 1)
* `font-family`
* `font-size`
* `font-weight`
* `line-height`
* `text-align` (`left`, `center`, `right`, `justify`)
* `text-transform` (`uppercase`, `lowercase`, `capitalize`)
* `text-indent`
* `letter-spacing`
* `text-decoration` (`none`, `underline`)
* `text-shadow`

### Bordes y Esquinas (Entrega 1)
* `border`
* `border-width`, `border-style`, `border-color`
* `border-radius`
* `outline`

### Diseño de Tablas (Práctica 17 HTML/CSS)
* `border-collapse` (`collapse`, `separate`)
* `border-spacing`
* `caption-side` (`top`, `bottom`)
* `vertical-align` (`top`, `middle`, `bottom`)

### Interfaz
* `cursor` (`pointer`)

---

## 3. JavaScript Permitido (Prácticas 1 a 11)

### Declaración de Variables y Funciones
* `let` *(Práctica 2)*
* `const` *(Práctica 2)*
* `function nombreFuncion(parametro) { ... }` *(Práctica 11)*

### Operadores Aritméticos (Práctica 4)
* `+` *(Suma aritmética y concatenación de cadenas)*
* `-` *(Resta)*
* `*` *(Multiplicación)*
* `/` *(División)*

### Operadores de Comparación (Prácticas 5 a 10)
* `>` *(Mayor que)*
* `<` *(Menor que)*
* `>=` *(Mayor o igual que)*
* `<=` *(Menor o igual que)*
* `==`, `===` *(Igualdad e igualdad estricta)*
* `!=`, `!==` *(Desigualdad y desigualdad estricta)*

### Operadores Lógicos (Prácticas 8 a 10)
* `&&` *(AND lógico - exige que todas las condiciones se cumplan)*
* `||` *(OR lógico - exige que al menos una condición se cumpla)*
* `!` *(NOT lógico - invierte el valor booleano o verifica valores vacíos/nulos)*

### Estructuras de Control Condicional (Prácticas 5 a 10)
* `if (condicion) { ... }`
* `else if (condicion) { ... }`
* `else { ... }`
* Condicionales anidadas (`if` dentro de otro `if`)

### Funciones Nativas del Navegador (Prácticas 1 a 3)
* `alert()` *(Muestra mensajes en ventana emergente)*
* `prompt()` *(Captura datos del usuario mediante ventana emergente)*

### Manipulación del DOM y Eventos (Práctica 11)
* **Atributo de evento HTML:** `onclick="funcion()"`
* **Selección de elementos:** `document.getElementById("id")`
* **Propiedades de lectura/escritura:**
  * `.value` *(Obtiene o modifica el contenido de un `<input>`)*
  * `.innerHTML` *(Obtiene o modifica el contenido HTML/texto dentro de un contenedor como `<div>` o `<p>`)*
  * `.textContent` *(Modifica exclusivamente el texto plano de un elemento)*

### Métodos de Validación y Blindaje (Antierrores)
* **Conversión y verificación numérica:**
  * `Number()` *(Convierte un valor a tipo numérico)*
  * `parseFloat()` *(Extrae números con punto decimal de una cadena)*
  * `isNaN()` *(Verifica si un valor NO es un número válido)*
  * `Number.isInteger()` *(Verifica estrictamente si un número es entero y no tiene decimales)*
* **Manipulación y limpieza de cadenas (Strings):**
  * `.trim()` *(Elimina espacios en blanco al inicio y al final del texto)*
  * `.toLowerCase()` *(Convierte todo el texto a minúsculas)*
  * `.toUpperCase()` *(Convierte todo el texto a mayúsculas)*
* **Funciones matemáticas (Objeto `Math`):**
  * `Math.floor()` *(Redondea un número hacia abajo al entero más cercano)*
  * `Math.round()` *(Redondea un número al entero más cercano)*