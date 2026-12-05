# 0021. Reprogramar turnos (negocio y cliente)

- **Estado:** Aceptada
- **Fecha:** 2026-12-05
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Para cambiar un turno había que cancelarlo y reservar otro: se perdía el historial y el cliente
recibía dos emails que no decían "cambió". Es lo primero que pide un cliente.

## Decisión
- Se cambia **el mismo turno** (D5): `ReservaDeTurnos::reprogramar($turno, $profesional, $inicio, $por)`.
  Guarda `inicio_anterior`, `reprogramado_por` ("negocio" o "cliente") y `reprogramado_at`.
- Igual que al reservar: transacción con bloqueo de filas (turno y profesionales), mismos controles
  de disponibilidad, cierres y ausencias. El propio horario del turno no lo bloquea
  (`Disponibilidad::sinContar()`), así se puede correr un rato. Se usa la **duración guardada** en
  el turno.
- Se vuelve a mandar el **recordatorio** (`recordatorio_enviado_at` vuelve a vacío).
- **Negocio** (Agenda, solo admin): elige profesional, día y hora entre los libres. Queda
  **confirmado**. El cliente recibe "Tu turno cambió" con el horario nuevo y el anterior.
- **Cliente** (Mis turnos, "Cambiar día u hora"):
  - **Siempre con el mismo profesional** (paola, 2026-12-05). Para otro profesional cancela y reserva.
  - Con el **mismo plazo que para cancelar** (24 h por defecto); tampoco se ofrecen horarios nuevos
    dentro del plazo.
  - Regla nueva **"Cambios de día u hora por el cliente"** (D6): no puede, 1, **2**, 3 veces por
    turno o sin límite (255). Contador `turnos.reprogramaciones_cliente`.
  - Sigue la regla de confirmación: con confirmación manual queda **pendiente** y el admin recibe
    "Turno para aprobar"; si no, el negocio recibe "Turno cambiado por el cliente" (según la regla
    de avisos). El cliente recibe "Cambiaste tu turno".
- La Agenda y Mis turnos muestran "Reprogramado / Cambió de horario. Antes era el...".

## Alternativas descartadas
- **Cancelar y crear un turno nuevo:** pierde el historial y el email no dice que cambió.
- **Que solo el negocio pueda reprogramar:** más llamados y mensajes al negocio.
- **Que el cliente elija otro profesional al cambiar:** más pantalla y más reglas; paola eligió
  mantener el mismo profesional.

## Consecuencias
- Solo se guarda el horario inmediatamente anterior, no todo el historial de cambios.
- El profesional todavía no reprograma desde su Agenda (pendiente: acciones del profesional).
