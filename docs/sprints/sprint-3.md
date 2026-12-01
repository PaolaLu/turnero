# Sprint 3: reserva de turnos

- **Fechas:** 2026-12-01
- **Objetivo:** que un cliente con cuenta reserve un turno desde el celular (servicio, profesional,
  día y hora), vea y cancele sus turnos, y que el admin y cada profesional vean la agenda.
- **Épica:** 3, reserva pública de turnos.
- **Rama:** `claude/project-thread-7minmg` (desde `main`).
- **Plan:** Claude Doc "Plan Sprint 3: reserva de turnos", aprobado por paola el 2026-12-01.

## Historias

| HU | Historia | Estado |
| --- | --- | --- |
| HU1 | Como admin, quiero definir las reglas de reserva de mi negocio | Terminada |
| HU2 | Como sistema, necesito calcular los horarios libres sin superponer turnos | Terminada |
| HU3 | Como cliente, quiero reservar un turno desde el celular | Terminada |
| HU4 | Como cliente, quiero ver y cancelar mis turnos | Terminada |
| HU5 | Como admin o profesional, quiero ver la agenda de turnos | Terminada |
| HU6 | Como equipo, queremos las decisiones documentadas | Terminada |

### Criterios de aceptación cumplidos

- **HU1:** sección "Reglas de reserva" en "Mi negocio", solo admin; siete reglas que se eligen de
  listas de opciones, con los valores recomendados por defecto
  ([0013](../decisiones/0013-reglas-de-reserva.md)).
- **HU2:** tabla `turnos` que guarda duración y precio al reservar; horarios libres por profesional
  y con "Cualquiera"; transacción con bloqueo para evitar dobles turnos; datos de ejemplo con
  `DatosDeEjemploSeeder` ([0014](../decisiones/0014-turnos-y-disponibilidad.md)).
- **HU3:** botón "Reservar turno" en la vidriera; login o registro y vuelta a la reserva; 5 pasos
  con volver atrás; aviso si el horario se ocupa; respeta tope, elección de profesional y
  confirmación manual ([0015](../decisiones/0015-reserva-y-cancelacion.md)).
- **HU4:** "Mis turnos" con próximos y anteriores; cancelar dentro del plazo o ver el teléfono del
  negocio; nunca turnos de otro cliente.
- **HU5:** "Agenda" por día con flechas, "Ir a hoy" y selector de fecha; el admin ve todos, filtra,
  cancela y aprueba o rechaza pendientes; el profesional ve solo los suyos.
- **HU6:** decisiones 0013 a 0015 y este resumen.

## Definición de terminado

Código con comentarios en español, tests en verde (Pest), Pint sin errores, build de Vite OK,
verificado en Laragon por Claude Code, probado por paola y decisión documentada. No se agregó
ningún paquete nuevo.

## Resultado

- 242 tests en verde: los 154 de los sprints anteriores y 88 nuevos.
- Cada paso verificado en la compu de paola (Laragon + MySQL) antes de seguir.

## Aprendizajes

- paola pidió que cada recomendación fuera configurable con opciones: se resolvió en el Paso 1
  y el resto del sprint lo usó sin cambios.
- Separar el "motor" (Paso 2, sin pantalla) de las pantallas permitió probar las reglas difíciles
  (franjas, superposición, anticipación, concurrencia) solo con tests.
- Cuando algo "no aparece" en local, revisar primero que la compu tenga el último commit y con
  qué rol se ingresó (en el Paso 5 eran las dos cosas).

## Pendiente para próximos sprints

- Emails de confirmación, recordatorio, aprobación y cancelación (épica 5, colas por cron).
- Feriados, vacaciones y bloqueos de agenda.
- Teléfono del cliente en su cuenta (hoy la agenda muestra el email).
- Reprogramar un turno; que el admin cargue turnos a nombre de un cliente; acciones del profesional.
