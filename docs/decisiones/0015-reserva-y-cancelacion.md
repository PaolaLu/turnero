# 0015. Reserva sin dobles turnos, cancelación y agenda

- **Estado:** Aceptada
- **Fecha:** 2026-12-01
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Dos clientes pueden elegir el mismo horario a la vez. Además hay que definir quién puede reservar,
cancelar y ver turnos.

## Decisión
- `App\Services\ReservaDeTurnos` reserva dentro de una **transacción con bloqueo de filas**
  (`lockForUpdate`, o sea `SELECT ... FOR UPDATE` en MySQL) del cliente y de los profesionales
  involucrados, y **vuelve a calcular** la disponibilidad antes de crear el turno. El segundo
  cliente espera y recibe "Ese horario se acaba de ocupar". Si algo no se puede, lanza
  `ReservaRechazada` con un mensaje pensado para el cliente.
- Solo reservan usuarios con rol **cliente** y email verificado (`/reservar`). Un visitante va al
  login o al registro y vuelve a la reserva (`redirect()->intended`).
- La reserva aplica el tope de turnos futuros, la elección de profesional y la confirmación
  (automática = confirmado; manual = pendiente).
- **Mis turnos** (`/mis-turnos`): el cliente ve sus próximos y anteriores y cancela solo si la regla
  lo permite y falta más que el plazo; si no, ve el teléfono del negocio.
- **Agenda** (`/agenda`): el admin ve todos los turnos del día, filtra por profesional, cancela sin
  plazo y aprueba o rechaza los pendientes; el profesional ve solo los suyos, sin acciones.

## Alternativas descartadas
- **Índice único (profesional, inicio):** no evita turnos que se pisan con distinto inicio.
- **Colas o bloqueos con Redis/caché:** no disponibles en el hosting compartido
  (ver `REGLAS_DESARROLLO.md`); el bloqueo de MySQL alcanza.
- **Reprogramar turnos:** fuera de este sprint; por ahora se cancela y se reserva otro.

## Consecuencias
- En SQLite (tests) `lockForUpdate` no bloquea; la lógica igual se prueba volviendo a calcular la
  disponibilidad. En MySQL (Laragon y Hostinger) el bloqueo es real.
- Los usuarios no tienen teléfono: la agenda muestra el email del cliente (resuelto en [0016](0016-telefono-del-cliente.md)).
- Los emails de confirmación, recordatorio y cancelación quedan para la épica 5 (resuelto en
  [0017](0017-emails-por-cola-y-cron.md) y [0018](0018-recordatorios-y-avisos-al-negocio.md)).
