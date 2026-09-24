# Análisis Orientado a Objetos — Casos de Uso

## Diagrama de Casos de Uso (Descripción Textual)

### Actores

1. **Cliente**: Usuario registrado del gimnasio que usa la aplicación para seguimiento, suscripciones, tienda y comunicación.
2. **Coach**: Entrenador personal que gestiona clientes, asigna rutinas y da seguimiento.
3. **Administrador**: Gestiona el sistema completo (usuarios, productos, pagos, logros).

---

## Casos de Uso Detallados

### CU-01: Registrarse
- **Actor:** Cliente
- **Precondición:** El usuario no tiene cuenta.
- **Flujo Principal:**
  1. El usuario accede a la página de registro.
  2. Ingresa nombre, email, teléfono, fecha de nacimiento, género, peso, altura, objetivos y contraseña.
  3. El sistema valida los datos.
  4. El sistema crea la cuenta y redirige al login.
- **Postcondición:** El usuario tiene una cuenta activa.

### CU-02: Iniciar Sesión
- **Actor:** Cliente, Coach, Administrador
- **Precondición:** El usuario tiene una cuenta registrada.
- **Flujo Principal:**
  1. El usuario ingresa su correo y contraseña.
  2. El sistema valida las credenciales.
  3. El sistema redirige al dashboard/perfil según el rol.
- **Flujo Alterno:** Credenciales incorrectas → mensaje de error.

### CU-03: Ver/Editar Perfil
- **Actor:** Cliente, Coach
- **Precondición:** Sesión iniciada.
- **Flujo Principal:**
  1. El usuario accede a su perfil.
  2. Visualiza su información, estadísticas, logros y metas.
  3. Puede editar nombre, email, teléfono, bio y avatar.
  4. Guarda los cambios.

### CU-04: Registrar Pago
- **Actor:** Cliente, Administrador
- **Precondición:** El usuario tiene suscripción activa o quiere renovar.
- **Flujo Principal:**
  1. El usuario selecciona el tipo de plan.
  2. Selecciona el método de pago.
  3. Ingresa el número de referencia y sube comprobante.
  4. El sistema registra el pago y genera un ticket.

### CU-05: Ver Ticket de Pago
- **Actor:** Cliente
- **Precondición:** Existe al menos un pago registrado.
- **Flujo Principal:**
  1. El usuario accede al historial de pagos.
  2. Selecciona "Ver ticket" en un pago.
  3. El sistema muestra el ticket con todos los detalles.

### CU-06: Recibir Aviso de Vencimiento
- **Actor:** Cliente
- **Precondición:** La suscripción vence en 7 días o menos.
- **Flujo Principal:**
  1. El sistema detecta suscripciones próximas a vencer (cron diario).
  2. Muestra un aviso visual en la página de suscripción.
  3. Envía una notificación al usuario.

### CU-07: Registrar Medidas Corporales
- **Actor:** Cliente
- **Precondición:** Sesión iniciada.
- **Flujo Principal:**
  1. El usuario accede a la sección de seguimiento.
  2. Ingresa peso, pecho, cintura, cadera, bíceps (izq/der), muslos (izq/der).
  3. Opcionalmente agrega observaciones.
  4. El sistema guarda las medidas con la fecha actual.

### CU-08: Calcular IMC
- **Actor:** Cliente
- **Precondición:** El usuario tiene peso y altura registrados.
- **Flujo Principal:**
  1. El sistema calcula IMC = peso(kg) / altura(m)².
  2. Muestra el resultado numérico y la categoría (bajo peso, normal, sobrepeso, obesidad).

### CU-09: Registrar Entrenamiento
- **Actor:** Cliente
- **Precondición:** Tiene rutina asignada o crea una propia.
- **Flujo Principal:**
  1. El usuario selecciona el ejercicio de su rutina.
  2. Registra series completadas, repeticiones y peso usado.
  3. Opcionalmente agrega notas.
  4. El sistema guarda el registro.

### CU-10: Ver Rutina Asignada
- **Actor:** Cliente
- **Precondición:** Un coach ha asignado una rutina.
- **Flujo Principal:**
  1. El usuario accede a seguimiento.
  2. Ve la rutina con ejercicios, series, repeticiones, peso sugerido y descanso.

### CU-11: Ver Progreso (Gráficas)
- **Actor:** Cliente, Coach
- **Precondición:** Existen datos registrados.
- **Flujo Principal:**
  1. El usuario accede a las gráficas de progreso.
  2. Selecciona qué gráfica ver (peso, medidas, asistencia).
  3. El sistema renderiza la gráfica con Canvas API.

### CU-12: Registrar Asistencia
- **Actor:** Cliente
- **Precondición:** Sesión iniciada.
- **Flujo Principal:**
  1. El usuario hace check-in al llegar al gimnasio.
  2. El sistema registra la fecha y hora.
  3. Actualiza la racha si corresponde.

### CU-13: Ver Racha
- **Actor:** Cliente
- **Precondición:** Al menos un check-in registrado.
- **Flujo Principal:**
  1. El usuario ve su racha actual en semanas consecutivas.
  2. Ve los días de la semana actual marcados.
  3. Ve su mejor racha histórica.

### CU-14: Desbloquear Logro
- **Actor:** Cliente (automático)
- **Precondición:** El usuario cumple los criterios de un logro.
- **Flujo Principal:**
  1. El sistema evalúa periódicamente los criterios de logros.
  2. Al cumplirse, desbloquea el logro automáticamente.
  3. Muestra una notificación al usuario.

### CU-15: Crear/Ver Metas
- **Actor:** Cliente
- **Precondición:** Sesión iniciada.
- **Flujo Principal:**
  1. El usuario crea una meta con título, tipo, valor objetivo y fecha límite.
  2. El sistema calcula el progreso actual vs. objetivo.
  3. Muestra barra de progreso y porcentaje.

### CU-16: Navegar Tienda
- **Actor:** Cliente
- **Precondición:** Ninguna.
- **Flujo Principal:**
  1. El usuario accede a la tienda.
  2. Ve el catálogo de productos con imagen, nombre, descripción y precio.

### CU-17: Comprar Producto
- **Actor:** Cliente
- **Precondición:** Sesión iniciada.
- **Flujo Principal:**
  1. El usuario agrega productos al carrito.
  2. Revisa el resumen del carrito.
  3. Ingresa datos de envío.
  4. Confirma el pedido.

### CU-18: Chatear con Coach
- **Actor:** Cliente, Coach
- **Precondición:** El cliente tiene un coach asignado.
- **Flujo Principal:**
  1. El usuario accede al chat.
  2. Selecciona la conversación con su coach.
  3. Envía y recibe mensajes en tiempo real (SSE).
  4. Puede ver el historial de mensajes.

### CU-19: Asignar Rutina
- **Actor:** Coach
- **Precondición:** El coach tiene clientes asignados.
- **Flujo Principal:**
  1. El coach accede al panel de coach.
  2. Selecciona un cliente.
  3. Crea una rutina con nombre, dificultad y ejercicios.
  4. Asigna la rutina al cliente.

### CU-20: Comentar Progreso
- **Actor:** Coach
- **Precondición:** El cliente tiene datos registrados.
- **Flujo Principal:**
  1. El coach ve el progreso de un cliente.
  2. Selecciona el área (medidas, rendimiento, asistencia).
  3. Escribe un comentario de retroalimentación.
  4. El comentario queda visible para el cliente.
