/* ============================================================================
   RUDO'S GYM - JavaScript Nativo (Interactividad, Validaciones y Ciclos)
   Sin frameworks ni librerías externas.
   ============================================================================ */

"use strict";

/* ============================================================================
   UTILIDADES DE VALIDACIÓN Y MENSAJES (CON CICLOS FOR)
   ============================================================================ */

/** Valida formato básico de correo electrónico */
function esCorreoValido(correo) {
  const patron = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return patron.test(correo.trim());
}

/** Cuenta cuántos dígitos numéricos tiene un teléfono usando un ciclo for */
function contarDigitos(texto) {
  let totalDigitos = 0;
  for (let i = 0; i < texto.length; i++) {
    const ch = texto.charAt(i);
    if (ch >= "0" && ch <= "9") {
      totalDigitos++;
    }
  }
  return totalDigitos;
}

/** Muestra una alerta visual dentro o antes del formulario */
function mostrarErrorFormulario(formulario, mensajes) {
  let caja = formulario.querySelector(".alerta-js-validacion");
  if (!caja) {
    caja = document.createElement("div");
    caja.className = "alerta alerta-error alerta-js-validacion";
    caja.setAttribute("role", "alert");
    formulario.insertBefore(caja, formulario.firstChild);
  }

  let html = "";
  for (let i = 0; i < mensajes.length; i++) {
    html += "<p>⚠️ " + mensajes[i] + "</p>";
  }
  caja.innerHTML = html;
  caja.scrollIntoView({ behavior: "smooth", block: "center" });
}

/** Elimina alertas previas de validación JS del formulario */
function limpiarErroresFormulario(formulario) {
  const caja = formulario.querySelector(".alerta-js-validacion");
  if (caja) {
    caja.remove();
  }

  const campos = formulario.querySelectorAll("input, textarea, select");
  for (let i = 0; i < campos.length; i++) {
    campos[i].style.borderColor = "";
  }
}

/** Recorre todos los campos obligatorios con un ciclo for y valida que no estén vacíos */
function validarRequeridosConCiclo(formulario) {
  const errores = [];
  const campos = formulario.querySelectorAll("[required]");

  for (let i = 0; i < campos.length; i++) {
    const campo = campos[i];
    if (campo.value.trim() === "") {
      campo.style.borderColor = "#e74c3c";
      const etiqueta = formulario.querySelector('label[for="' + campo.id + '"]');
      const nombreCampo = etiqueta ? etiqueta.textContent.replace(":", "").trim() : campo.name;
      errores.push('El campo "' + nombreCampo + '" es obligatorio.');
    }
  }
  return errores;
}

/** Confirmación antes de acciones destructivas (Eliminar / Vaciar / Cancelar) */
function confirmarAccion(mensaje) {
  return window.confirm(mensaje);
}

/* ============================================================================
   FUNCIONES INTERACTIVAS POR MÓDULO
   ============================================================================ */

/** Cotizador interactivo de planes (index.php) */
function cotizarPlanInteractivo(nombrePlan, costoMensual) {
  const entradaMeses = prompt(
    "Cotizador Rudo's Gym - " +
      nombrePlan +
      "\nIngresa cuántos meses deseas contratar (1 a 24):"
  );

  if (!entradaMeses || entradaMeses.trim() === "") {
    return;
  }

  const meses = Number(entradaMeses.trim());
  if (isNaN(meses) || !Number.isInteger(meses) || meses < 1 || meses > 24) {
    alert("Error: Ingresa un número entero válido entre 1 y 24 meses.");
    return;
  }

  const totalBruto = costoMensual * meses;
  let porcentajeDescuento = 0;
  if (meses >= 12) {
    porcentajeDescuento = 20;
  } else if (meses >= 6) {
    porcentajeDescuento = 15;
  } else if (meses >= 3) {
    porcentajeDescuento = 10;
  }

  const ahorro = Math.round((totalBruto * porcentajeDescuento) / 100);
  const totalFinal = totalBruto - ahorro;
  const sesionesCoach = Math.floor(meses / 3);

  alert(
    "RESUMEN DE COTIZACIÓN - " +
      nombrePlan.toUpperCase() +
      "\n--------------------------------------" +
      "\nMeses seleccionados: " + meses +
      "\nSubtotal: $" + totalBruto.toFixed(2) + " MXN" +
      "\nDescuento (" + porcentajeDescuento + "%): -$" + ahorro.toFixed(2) + " MXN" +
      "\nSesiones con Coach de cortesía: " + sesionesCoach +
      "\nTotal a pagar: $" + totalFinal.toFixed(2) + " MXN"
  );
}

/** Carga rápida de cuentas demo en login.php */
function autocompletarLoginDemo(correoDemo, passwordDemo) {
  const inputEmail = document.getElementById("login-email");
  const inputPassword = document.getElementById("login-password");
  const cajaMensaje = document.getElementById("mensaje-login");

  if (!inputEmail || !inputPassword) {
    return;
  }

  inputEmail.value = correoDemo;
  inputPassword.value = passwordDemo;

  if (cajaMensaje) {
    cajaMensaje.innerHTML =
      '<div class="alerta alerta-aviso">Cuenta demo cargada: <strong>' +
      correoDemo +
      '</strong>. Presiona <strong>INGRESAR</strong> para autenticarte en MySQL.</div>';
  }
  inputEmail.scrollIntoView({ behavior: "smooth", block: "center" });
}

/** Recuperación de contraseña simulada con validación de formato (login.php) */
function recuperarContrasenaPrompt() {
  const correo = prompt("Recuperación de Acceso - Rudo's Gym\nIngresa tu correo electrónico registrado:");
  if (!correo || correo.trim() === "") {
    return;
  }
  if (!esCorreoValido(correo)) {
    alert("Error: El correo ingresado no tiene un formato válido.");
    return;
  }
  alert("Se han enviado instrucciones de recuperación a: " + correo.trim().toLowerCase());
}

/** Calculadora de IMC en tiempo real (seguimiento.php) */
function calcularIMCUsuario() {
  const elPeso = document.getElementById("imc-peso");
  const elAltura = document.getElementById("imc-altura");
  const elEdad = document.getElementById("imc-edad");
  const elNumero = document.getElementById("imc-numero-resultado");
  const elCategoria = document.getElementById("imc-categoria-resultado");
  const elExplicacion = document.getElementById("imc-explicacion-resultado");

  if (!elPeso || !elAltura || !elEdad || !elNumero || !elCategoria || !elExplicacion) {
    return;
  }

  const peso = parseFloat(elPeso.value.trim());
  const alturaCm = parseFloat(elAltura.value.trim());
  const edad = Number(elEdad.value.trim());

  if (
    isNaN(peso) || isNaN(alturaCm) || isNaN(edad) ||
    peso < 25 || peso > 300 ||
    alturaCm < 100 || alturaCm > 250 ||
    !Number.isInteger(edad) || edad < 12 || edad > 100
  ) {
    alert("Ingresa valores válidos:\n- Peso: 25 a 300 kg\n- Altura: 100 a 250 cm\n- Edad entera: 12 a 100 años");
    return;
  }

  const alturaM = alturaCm / 100;
  const imc = Math.round((peso / (alturaM * alturaM)) * 10) / 10;

  let categoria = "";
  let recomendacion = "";

  if (imc < 18.5) {
    categoria = "Bajo Peso";
    recomendacion = "Tu IMC indica bajo peso para tus " + edad + " años. Enfócate en superávit calórico y fuerza progresiva.";
  } else if (imc < 25) {
    categoria = "Peso Normal";
    recomendacion = "Tu IMC indica un rango saludable a tus " + edad + " años. ¡Sigue entrenando con disciplina!";
  } else if (imc < 30) {
    categoria = "Sobrepeso";
    recomendacion = "Tu IMC está en rango de sobrepeso. En atletas puede deberse a alta masa muscular o requerir fase de definición.";
  } else {
    categoria = "Obesidad";
    recomendacion = "Tu IMC sugiere priorizar recomposición corporal y déficit calórico supervisado por tu coach.";
  }

  elNumero.textContent = imc.toFixed(1);
  elCategoria.textContent = categoria;
  elExplicacion.textContent = recomendacion;
}

/** Recalcula el costo de envío + total del carrito en tienda.php */
function actualizarTotalesCarritoDOM() {
  const resumenBox = document.getElementById("resumen-carrito-box");
  const elSubtotal = document.getElementById("carrito-subtotal-texto");
  const elTotal = document.getElementById("carrito-total-texto");
  const selectEnvio = document.getElementById("metodo-envio");

  if (!resumenBox || !elSubtotal || !elTotal || !selectEnvio) {
    return;
  }

  const subtotal = parseFloat(resumenBox.getAttribute("data-subtotal") || "0");
  let costoEnvio = 0;
  if (selectEnvio.value === "local") {
    costoEnvio = 50;
  } else if (selectEnvio.value === "nacional") {
    costoEnvio = 120;
  }

  const granTotal = subtotal + costoEnvio;
  elSubtotal.innerHTML =
    "<strong>Subtotal:</strong> $" + subtotal.toFixed(2) +
    " MXN | <strong>Envío:</strong> $" + costoEnvio.toFixed(2) + " MXN";
  elTotal.textContent = "Total: $" + granTotal.toFixed(2) + " MXN";
}

/** Filtra tarjetas de productos en vivo usando un ciclo for (tienda.php) */
function filtrarProductosEnVivo() {
  const inputBuscar = document.getElementById("filtro-buscar-tienda");
  const catalogo = document.getElementById("catalogo-productos");
  if (!inputBuscar || !catalogo) {
    return;
  }

  const termino = inputBuscar.value.trim().toLowerCase();
  const tarjetas = catalogo.querySelectorAll(".producto-card");

  for (let i = 0; i < tarjetas.length; i++) {
    const texto = tarjetas[i].getAttribute("data-nombre") || "";
    if (termino === "" || texto.indexOf(termino) !== -1) {
      tarjetas[i].style.display = "";
    } else {
      tarjetas[i].style.display = "none";
    }
  }
}

/* ============================================================================
   INICIALIZACIÓN DE EVENTOS Y VALIDACIONES PRE-ENVÍO A PHP
   ============================================================================ */

document.addEventListener("DOMContentLoaded", function () {
  // 1. Menú hamburguesa responsivo
  const btnMenu = document.getElementById("btn-menu-movil");
  const navLinks = document.getElementById("nav-links-lista");
  if (btnMenu && navLinks) {
    btnMenu.addEventListener("click", function () {
      navLinks.classList.toggle("abierto");
    });
  }

  // 2. Auto-scroll al último mensaje en chat.php
  const listaChat = document.getElementById("chat-mensajes-lista");
  if (listaChat) {
    listaChat.scrollTop = listaChat.scrollHeight;
  }

  // 3. Filtro en vivo de productos en tienda.php
  const inputFiltroTienda = document.getElementById("filtro-buscar-tienda");
  if (inputFiltroTienda) {
    inputFiltroTienda.addEventListener("input", filtrarProductosEnVivo);
  }

  // 4. Validación: Formulario de Contacto (index.php)
  const formContacto = document.getElementById("form-contacto");
  if (formContacto) {
    formContacto.addEventListener("submit", function (event) {
      limpiarErroresFormulario(formContacto);
      const errores = validarRequeridosConCiclo(formContacto);
      const email = document.getElementById("contacto-email").value.trim();
      const mensaje = document.getElementById("contacto-mensaje").value.trim();

      if (email !== "" && !esCorreoValido(email)) {
        errores.push("El correo electrónico no tiene un formato válido.");
      }
      if (mensaje !== "" && mensaje.length < 10) {
        errores.push("El mensaje debe contener al menos 10 caracteres.");
      }
      if (errores.length > 0) {
        event.preventDefault();
        mostrarErrorFormulario(formContacto, errores);
      }
    });
  }

  // 5. Validación: Inicio de Sesión (login.php)
  const formLogin = document.getElementById("form-login");
  if (formLogin) {
    formLogin.addEventListener("submit", function (event) {
      limpiarErroresFormulario(formLogin);
      const errores = validarRequeridosConCiclo(formLogin);
      const email = document.getElementById("login-email").value.trim();

      if (email !== "" && !esCorreoValido(email)) {
        errores.push("Ingresa un correo electrónico válido (ejemplo@dominio.com).");
      }
      if (errores.length > 0) {
        event.preventDefault();
        mostrarErrorFormulario(formLogin, errores);
      }
    });
  }

  // 6. Validación: Registro de Cuenta (registro.php)
  const formRegistro = document.getElementById("form-registro");
  if (formRegistro) {
    formRegistro.addEventListener("submit", function (event) {
      limpiarErroresFormulario(formRegistro);
      const errores = validarRequeridosConCiclo(formRegistro);

      const email = document.getElementById("reg-email").value.trim();
      const tel = document.getElementById("reg-telefono").value.trim();
      const peso = parseFloat(document.getElementById("reg-peso").value);
      const altura = Number(document.getElementById("reg-altura").value);
      const pass = document.getElementById("reg-password").value;
      const conf = document.getElementById("reg-confirmar-password").value;

      if (email !== "" && !esCorreoValido(email)) {
        errores.push("El correo electrónico no tiene un formato válido.");
      }
      if (tel !== "" && contarDigitos(tel) < 10) {
        errores.push("El teléfono debe contener al menos 10 dígitos numéricos.");
      }
      if (isNaN(peso) || peso < 30 || peso > 280) {
        errores.push("El peso debe estar entre 30 y 280 kg.");
      }
      if (isNaN(altura) || !Number.isInteger(altura) || altura < 100 || altura > 240) {
        errores.push("La altura debe ser un número entero entre 100 y 240 cm.");
      }
      if (pass !== "" && pass.length < 8) {
        errores.push("La contraseña debe tener al menos 8 caracteres.");
      }
      if (pass !== conf) {
        errores.push("Las contraseñas ingresadas no coinciden.");
      }

      if (errores.length > 0) {
        event.preventDefault();
        mostrarErrorFormulario(formRegistro, errores);
      }
    });
  }

  // 7. Validación: Editar Perfil (perfil.php)
  const formPerfil = document.getElementById("form-perfil");
  if (formPerfil) {
    formPerfil.addEventListener("submit", function (event) {
      limpiarErroresFormulario(formPerfil);
      const errores = validarRequeridosConCiclo(formPerfil);
      const email = document.getElementById("email").value.trim();
      const tel = document.getElementById("telefono").value.trim();

      if (email !== "" && !esCorreoValido(email)) {
        errores.push("El correo electrónico no tiene un formato válido.");
      }
      if (tel !== "" && contarDigitos(tel) < 10) {
        errores.push("El teléfono debe contener al menos 10 dígitos.");
      }
      if (errores.length > 0) {
        event.preventDefault();
        mostrarErrorFormulario(formPerfil, errores);
      }
    });
  }

  // 8. Validación: Registro de Pago (suscripcion.php)
  const formPago = document.getElementById("form-pago");
  if (formPago) {
    formPago.addEventListener("submit", function (event) {
      limpiarErroresFormulario(formPago);
      const errores = validarRequeridosConCiclo(formPago);
      const ref = document.getElementById("referencia").value.trim();

      if (ref !== "" && ref.length < 4) {
        errores.push("El número de referencia debe tener al menos 4 caracteres.");
      }
      if (errores.length > 0) {
        event.preventDefault();
        mostrarErrorFormulario(formPago, errores);
      }
    });
  }

  // 9. Validación: Medidas Corporales y Entrenamientos (seguimiento.php)
  const formMedidas = document.getElementById("form-medidas");
  if (formMedidas) {
    formMedidas.addEventListener("submit", function (event) {
      limpiarErroresFormulario(formMedidas);
      const errores = validarRequeridosConCiclo(formMedidas);
      const peso = parseFloat(document.getElementById("med-peso").value);
      const altura = Number(document.getElementById("med-altura").value);

      if (isNaN(peso) || peso < 25 || peso > 300) {
        errores.push("Ingresa un peso válido entre 25 y 300 kg.");
      }
      if (isNaN(altura) || !Number.isInteger(altura) || altura < 100 || altura > 250) {
        errores.push("Ingresa una altura entera válida entre 100 y 250 cm.");
      }
      if (errores.length > 0) {
        event.preventDefault();
        mostrarErrorFormulario(formMedidas, errores);
      }
    });
  }

  const formEntreno = document.getElementById("form-entrenamiento");
  if (formEntreno) {
    formEntreno.addEventListener("submit", function (event) {
      limpiarErroresFormulario(formEntreno);
      const errores = validarRequeridosConCiclo(formEntreno);
      const series = Number(document.getElementById("series-comp").value);
      const reps = Number(document.getElementById("reps-comp").value);
      const peso = parseFloat(document.getElementById("peso-usado").value);

      if (isNaN(series) || !Number.isInteger(series) || series < 1 || series > 30) {
        errores.push("Las series deben ser un entero entre 1 y 30.");
      }
      if (isNaN(reps) || !Number.isInteger(reps) || reps < 1 || reps > 200) {
        errores.push("Las repeticiones deben ser un entero entre 1 y 200.");
      }
      if (isNaN(peso) || peso < 0 || peso > 600) {
        errores.push("El peso usado debe ser un número entre 0 y 600 kg.");
      }
      if (errores.length > 0) {
        event.preventDefault();
        mostrarErrorFormulario(formEntreno, errores);
      }
    });
  }

  // 10. Validación: Nueva Meta Personal (logros.php)
  const formMeta = document.getElementById("form-meta");
  if (formMeta) {
    formMeta.addEventListener("submit", function (event) {
      limpiarErroresFormulario(formMeta);
      const errores = validarRequeridosConCiclo(formMeta);
      const objetivo = parseFloat(document.getElementById("valor-objetivo").value);

      if (isNaN(objetivo) || objetivo <= 0) {
        errores.push("El valor objetivo debe ser mayor a 0.");
      }
      if (errores.length > 0) {
        event.preventDefault();
        mostrarErrorFormulario(formMeta, errores);
      }
    });
  }

  // 11. Validación: Confirmar Pedido (tienda.php)
  const formPedido = document.getElementById("form-pedido");
  if (formPedido) {
    formPedido.addEventListener("submit", function (event) {
      limpiarErroresFormulario(formPedido);
      const errores = validarRequeridosConCiclo(formPedido);
      const tel = document.getElementById("telefono-envio").value.trim();

      if (tel !== "" && contarDigitos(tel) < 10) {
        errores.push("El teléfono de entrega debe tener al menos 10 dígitos.");
      }
      if (errores.length > 0) {
        event.preventDefault();
        mostrarErrorFormulario(formPedido, errores);
      }
    });
  }

  // 12. Validación: Asignar Rutina, Comentario y Recuperar Contraseña
  const formulariosGenerales = [
    "form-asignar-rutina",
    "form-comentario-coach",
    "form-solicitar-reset"
  ];
  for (let i = 0; i < formulariosGenerales.length; i++) {
    const f = document.getElementById(formulariosGenerales[i]);
    if (f) {
      f.addEventListener("submit", function (event) {
        limpiarErroresFormulario(f);
        const errores = validarRequeridosConCiclo(f);
        if (errores.length > 0) {
          event.preventDefault();
          mostrarErrorFormulario(f, errores);
        }
      });
    }
  }

  // 13. Validación: Restablecer nueva contraseña (recuperar.php)
  const formResetPass = document.getElementById("form-reset-pass");
  if (formResetPass) {
    formResetPass.addEventListener("submit", function (event) {
      limpiarErroresFormulario(formResetPass);
      const errores = validarRequeridosConCiclo(formResetPass);
      const p1 = document.getElementById("reset-password").value;
      const p2 = document.getElementById("reset-confirmar").value;
      if (p1 !== "" && p1.length < 8) {
        errores.push("La nueva contraseña debe tener al menos 8 caracteres.");
      }
      if (p1 !== p2) {
        errores.push("Las contraseñas no coinciden.");
      }
      if (errores.length > 0) {
        event.preventDefault();
        mostrarErrorFormulario(formResetPass, errores);
      }
    });
  }

  // 14. Motor de Chat Asíncrono (AJAX + Polling de presencia, lectura y botones rápidos)
  iniciarChatEnVivo();
});

/* ============================================================================
   MOTOR DE CHAT ASÍNCRONO (API JSON api/chat_api.php)
   ============================================================================ */

function escaparHtmlJS(texto) {
  return String(texto)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;")
    .replace(/\n/g, "<br>");
}

function renderizarBurbujaMensaje(m) {
  let claseBurbuja = m.es_mio ? "mensaje-cliente" : "mensaje-coach";
  let etiqueta = m.es_mio ? "Tú" : m.remitente_nombre;

  if (m.tipo_mensaje === "ausencia_auto") {
    claseBurbuja = "mensaje-auto";
    etiqueta = "🤖 Respuesta automática de ausencia · " + m.remitente_nombre;
  } else if (m.tipo_mensaje === "asistente_rapido") {
    claseBurbuja = "mensaje-asistente";
    etiqueta = "⚡ Asistente Rápido Rudo's Gym";
  }

  const badgeUrgente = m.prioridad === "urgente"
    ? ' <span class="badge badge-vencido">🚨 URGENTE</span>'
    : "";

  const checkLectura = m.es_mio
    ? ' <span class="check-lectura ' + (m.leido ? "leido" : "") + '" data-check-id="' + m.id_mensaje + '">' + (m.leido ? "✓✓" : "✓") + "</span>"
    : "";

  const div = document.createElement("div");
  div.className = claseBurbuja;
  div.setAttribute("data-msg-id", String(m.id_mensaje));
  div.innerHTML =
    '<p class="mensaje-nombre">' + escaparHtmlJS(etiqueta) + badgeUrgente + "</p>" +
    "<p>" + escaparHtmlJS(m.contenido_mensaje) + "</p>" +
    '<p class="mensaje-hora">' + escaparHtmlJS(m.fecha_fmt) + checkLectura + "</p>";
  return div;
}

function iniciarChatEnVivo() {
  const chatApp = document.getElementById("chat-app");
  const lista = document.getElementById("chat-mensajes-lista");
  const formChat = document.getElementById("form-chat");
  if (!chatApp || !lista) {
    return;
  }

  const contactoId = Number(chatApp.getAttribute("data-contacto-id") || "0");
  const csrf = chatApp.getAttribute("data-csrf") || "";
  if (contactoId <= 0) {
    return;
  }

  let ultimoId = Number(chatApp.getAttribute("data-ultimo-id") || "0");
  const barraRapida = document.getElementById("barra-botones-rapidos");
  const inputMsg = document.getElementById("input-mensaje-chat");
  const btnEnviar = document.getElementById("btn-enviar-chat");

  function agregarMensajesAlDOM(mensajes) {
    if (!mensajes || mensajes.length === 0) {
      return;
    }
    const vacio = document.getElementById("chat-vacio-msg");
    if (vacio) {
      vacio.remove();
    }

    for (let i = 0; i < mensajes.length; i++) {
      const m = mensajes[i];
      if (!lista.querySelector('[data-msg-id="' + m.id_mensaje + '"]')) {
        lista.appendChild(renderizarBurbujaMensaje(m));
      }
      if (m.id_mensaje > ultimoId) {
        ultimoId = m.id_mensaje;
      }
    }
    chatApp.setAttribute("data-ultimo-id", String(ultimoId));
    lista.scrollTop = lista.scrollHeight;
  }

  // Envío asíncrono de mensajes sin recargar la página
  if (formChat && inputMsg) {
    formChat.addEventListener("submit", function (event) {
      event.preventDefault();
      const texto = inputMsg.value.trim();
      if (texto === "") {
        inputMsg.style.borderColor = "#e74c3c";
        return;
      }
      inputMsg.style.borderColor = "";
      if (btnEnviar) {
        btnEnviar.disabled = true;
      }

      const fd = new FormData();
      fd.append("csrf_token", csrf);
      fd.append("accion", "enviar_mensaje");
      fd.append("id_destinatario", String(contactoId));
      fd.append("contenido_mensaje", texto);
      fd.append("ultimo_id", String(ultimoId));

      fetch("api/chat_api.php", { method: "POST", body: fd })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.ok) {
            inputMsg.value = "";
            agregarMensajesAlDOM(data.mensajes);
            if (data.mostrar_botones_rapidos && barraRapida) {
              barraRapida.classList.remove("oculto");
            }
          } else if (data.error) {
            alert(data.error);
          }
        })
        .catch(function () {
          // Respaldo clásico si falla fetch
          formChat.submit();
        })
        .finally(function () {
          if (btnEnviar) {
            btnEnviar.disabled = false;
          }
          inputMsg.focus();
        });
    });
  }

  // Botones rápidos híbridos (Quick Replies) vía AJAX usando ciclo for
  const formsRapidos = document.querySelectorAll(".form-quick-reply");
  for (let i = 0; i < formsRapidos.length; i++) {
    formsRapidos[i].addEventListener("submit", function (event) {
      event.preventDefault();
      const opcion = this.getAttribute("data-opcion") || "";
      const fd = new FormData();
      fd.append("csrf_token", csrf);
      fd.append("accion", "accion_rapida");
      fd.append("id_destinatario", String(contactoId));
      fd.append("opcion", opcion);
      fd.append("ultimo_id", String(ultimoId));

      fetch("api/chat_api.php", { method: "POST", body: fd })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.ok) {
            agregarMensajesAlDOM(data.mensajes);
            if (opcion === "esperar" && barraRapida) {
              barraRapida.classList.add("oculto");
            }
          }
        })
        .catch(function () {
          // Respaldo silencioso
        });
    });
  }

  // Polling inteligente cada 4 segundos para mensajes nuevos, doble check y presencia
  setInterval(function () {
    if (document.hidden) {
      return;
    }
    fetch("api/chat_api.php?con=" + contactoId + "&ultimo_id=" + ultimoId)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) {
          return;
        }
        agregarMensajesAlDOM(data.mensajes);

        // Actualizar checks ✓ -> ✓✓ en mensajes leídos
        if (data.leidos_ids && data.leidos_ids.length > 0) {
          for (let i = 0; i < data.leidos_ids.length; i++) {
            const elChk = lista.querySelector('[data-check-id="' + data.leidos_ids[i] + '"]');
            if (elChk && !elChk.classList.contains("leido")) {
              elChk.classList.add("leido");
              elChk.textContent = "✓✓";
            }
          }
        }

        // Actualizar indicador de presencia en cabecera
        if (data.presencia) {
          const punto = document.getElementById("chat-presencia-punto");
          const txt = document.getElementById("chat-presencia-texto");
          if (punto) {
            punto.className = "punto-presencia " + data.presencia.clase;
          }
          if (txt) {
            txt.textContent = data.presencia.etiqueta;
          }
        }
      })
      .catch(function () {
        // Ignorar desconexiones temporales de red
      });
  }, 4000);
}
