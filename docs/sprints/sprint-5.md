# Sprint 5: agenda real y reprogramar turnos

- **Fechas:** 2026-12-03 al 2026-12-05
- **Objetivo:** que no se puedan reservar turnos en feriados, cierres o ausencias, que el negocio
  sepa qué hacer con los turnos ya reservados en esos días, y que el negocio y el cliente puedan
  cambiar un turno sin cancelarlo.
- **Épicas:** 2 (servicios y profesionales), 3 (reserva pública) y 4 (panel admin).
- **Rama:** `claude/project-thread-bnbd0c` (desde `main`).
- **Plan:** Claude Doc "Plan Sprint 5: agenda real y reprogramar turnos". paola eligió la opción A
  (de A a D) con las decisiones recomendadas D1 a D7.

## Historias

| HU | Historia | Estado |
| --- | --- | --- |
| HU1 | Como admin, quiero cargar feriados y cierres para que no se reserven turnos esos días | Terminada |
| HU2 | Como profesional o admin, quiero cargar ausencias para que no me reserven turnos | Terminada |
| HU3 | Como admin, quiero ver y cancelar los turnos que caen en un cierre o ausencia | Terminada |
| HU4 | Como admin, quiero reprogramar un turno desde la Agenda | Terminada |
| HU5 | Como cliente, quiero cambiar el día u hora de mi turno | Terminada |
| HU6 | Como equipo, queremos las decisiones documentadas | Terminada |

### Criterios de aceptación cumplidos

- **HU1:** día, varios días u horas, con motivo; la reserva no los ofrece; la vidriera muestra los
  próximos 30 días; formulario prellenado y cierres de ejemplo ([0019](../decisiones/0019-feriados-cierres-y-ausencias.md)).
- **HU2:** pantalla Ausencias para admin y profesional; bloquea solo a esa persona; la Agenda avisa.
- **HU3:** aviso al guardar, lista de turnos afectados, "Cancelar y avisar" y "Cancelar todos y
  avisar" para el admin ([0020](../decisiones/0020-turnos-afectados-por-un-cierre.md)).
- **HU4:** panel Reprogramar con profesional, día y horarios libres; email "Tu turno cambió" con el
  horario anterior ([0021](../decisiones/0021-reprogramar-turnos.md)).
- **HU5:** "Cambiar día u hora" con el mismo profesional y el plazo de cancelación; regla de cantidad
  de cambios (2 por defecto); aviso al negocio.
- **HU6:** decisiones 0019 a 0021 y este resumen.

## Definición de terminado

Código con comentarios en español, tests en verde (Pest), Pint sin errores, build de Vite OK,
verificado en Laragon por Claude Code, probado por paola y decisión documentada. No se agregó
ningún paquete.

## Resultado

- 402 tests en verde: los 322 de los sprints anteriores y 80 nuevos.
- Cada paso verificado en la compu de paola antes de seguir.

## Aprendizajes

- El horario semanal y los cierres son cosas distintas: el sábado cerrado no aparece en el aviso de
  cierres. Los valores de ejemplo ayudan a probar sin cargar datos a mano.
- Las vistas Livewire agregan marcas `<!--[if BLOCK]-->` entre `@if`: en los tests conviene buscar
  textos cortos.

## Pendiente para próximos sprints

- **Sprint 6 (instalación y venta):** primer deploy a Hostinger (ruta de PHP para el cron, servidor
  SMTP, límite diario de envíos), paquete ZIP de instalación (decisión 0009).
- Que el admin cargue turnos a nombre de un cliente; acciones del profesional en su Agenda.
- Importar feriados nacionales; prefijo de WhatsApp configurable fuera de Argentina.
