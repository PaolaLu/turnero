# Sprint 4: avisos por email y teléfono del cliente

- **Fechas:** 2026-12-01 al 2026-12-03
- **Objetivo:** que el cliente y el negocio se enteren por email de cada cambio en un turno, que el
  cliente reciba un recordatorio antes del turno y que el negocio tenga su teléfono para contactarlo.
- **Épica:** 5, notificaciones (y el teléfono del cliente, de la épica 3).
- **Rama:** `claude/project-thread-oqwhlc` (desde `main`).
- **Plan:** Claude Doc "Plan Sprint 4: avisos por email y teléfono del cliente". paola eligió la
  opción A (de A a D) con las decisiones recomendadas D1 a D6.

## Historias

| HU | Historia | Estado |
| --- | --- | --- |
| HU1 | Como admin o profesional, quiero el teléfono del cliente para poder contactarlo | Terminada |
| HU2 | Como sistema, necesito mandar emails sin trabar la pantalla | Terminada |
| HU3 | Como cliente, quiero un email cuando cambia mi turno | Terminada |
| HU4 | Como cliente, quiero un recordatorio antes de mi turno | Terminada |
| HU5 | Como negocio, quiero enterarme de los turnos nuevos y las cancelaciones | Terminada |
| HU6 | Como equipo, queremos las decisiones documentadas | Terminada |

### Criterios de aceptación cumplidos

- **HU1:** teléfono obligatorio al registrarse y en el Perfil del cliente; un cliente viejo lo carga
  una vez al reservar; la Agenda muestra Llamar, WhatsApp y Email
  ([0016](../decisiones/0016-telefono-del-cliente.md)).
- **HU2:** cola `database` procesada por el scheduler cada minuto, 3 intentos, plantilla con logo y
  datos del negocio, comando `turnero:email-prueba` ([0017](../decisiones/0017-emails-por-cola-y-cron.md)).
- **HU3:** emails de reservado, pendiente, aprobado, rechazado, cancelado por el negocio y
  comprobante de cancelación del cliente ([0018](../decisiones/0018-recordatorios-y-avisos-al-negocio.md)).
- **HU4:** regla "Recordatorio por email" (24 h por defecto), tarea cada 15 minutos, uno solo por turno.
- **HU5:** regla "Avisos por email al negocio" (profesional y admin por defecto) con turno nuevo,
  turno para aprobar y cancelado por el cliente.
- **HU6:** decisiones 0016 a 0018, guía de cron y SMTP en [instalacion.md](../instalacion.md) y este resumen.

## Definición de terminado

Código con comentarios en español, tests en verde (Pest), Pint sin errores, build de Vite OK,
verificado en Laragon por Claude Code, probado por paola y decisión documentada. No se agregó
ningún paquete: Mail, Notifications, Queue y Scheduler vienen con Laravel.

## Resultado

- 322 tests en verde: los 242 de los sprints anteriores y 80 nuevos.
- Cada paso verificado en la compu de paola (Laragon + MySQL) antes de seguir.

## Aprendizajes

- Al empezar un sprint con rama nueva, la compu de paola sigue en `main` hasta hacer
  `git fetch` + `git checkout` de la rama: incluirlo siempre en el primer texto para Claude Code.
- `MAIL_MAILER=log` no manda nada: los emails se leen en `storage/logs/laravel.log`. Se agregó una
  explicación simple en `instalacion.md` (sección 3).
- En Laragon los emails esperan en la tabla `jobs` hasta correr `php artisan schedule:run`.

## Pendiente para próximos sprints

- Feriados, vacaciones y bloqueos de agenda.
- Reprogramar un turno; que el admin cargue turnos a nombre de un cliente; acciones del profesional.
- Confirmar en Hostinger: ruta de PHP para el cron, servidor SMTP y límite diario de envíos.
- Prefijo de WhatsApp configurable si se vende fuera de Argentina.
