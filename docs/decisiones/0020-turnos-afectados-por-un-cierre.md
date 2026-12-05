# 0020. Turnos ya reservados que caen en un cierre o ausencia

- **Estado:** Aceptada
- **Fecha:** 2026-12-05
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Al cargar un cierre o una ausencia puede haber turnos ya reservados en ese horario. Cancelarlos
solos puede ser un error caro (el admin se equivocó de fecha); ignorarlos deja clientes que llegan a
un local cerrado.

## Decisión (D3 del plan)
- Los turnos **no se cancelan solos**. `Bloqueo::turnosAfectados()` devuelve los turnos pendientes o
  confirmados que todavía no empezaron y se pisan con el bloqueo (todos si es un cierre; solo los
  del profesional si es una ausencia).
- Al guardar, la pantalla avisa "Ojo: hay N turnos reservados en ese horario" y los lista debajo del
  cierre o ausencia, con día, hora, servicio, cliente y profesional.
- **Admin:** "Cancelar y avisar" (uno) y "Cancelar todos y avisar". Usa `Turno::cancelar()` por el
  negocio, así el cliente recibe el email del Sprint 4. Solo cancela turnos que de verdad están
  afectados por ese bloqueo.
- **Profesional:** ve sus turnos afectados con "Avisale al negocio"; no puede cancelar (en la Agenda
  tampoco cambia turnos).

## Alternativas descartadas
- **Cancelar automáticamente con email:** sin vuelta atrás ante un error de fecha.
- **Solo advertir, sin botón:** obliga a ir turno por turno a la Agenda.

## Consecuencias
- La lista se calcula cada vez que se abre la pantalla: si un cliente cancela o se reprograma un
  turno, desaparece de la lista sola.
- El admin también puede reprogramar esos turnos desde la Agenda (decisión 0021).
