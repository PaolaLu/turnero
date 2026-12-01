# 0012. Horario del profesional dentro del horario del negocio

- **Estado:** Aceptada
- **Fecha:** 2026-12-01
- **Decidieron:** paola (PM/dev), Claude

## Contexto
No todos los profesionales atienden todo el horario del negocio (por ejemplo, una colorista que
viene solo martes y jueves a la tarde). Para calcular turnos (Sprint 3) hace falta saber cuándo
atiende cada uno.

## Decisión
- Columna `profesionales.horario_propio` (por defecto `false`) y tabla `horarios_profesional`
  con el mismo formato de franjas que `horarios_atencion` (decisión 0006).
- **Igual que el negocio** (por defecto): no se guardan franjas; si cambia el horario del negocio,
  el del profesional cambia solo.
- **Horario propio**: varias franjas por día; día sin franjas = no atiende. Cada franja tiene que
  entrar completa en una franja del negocio de ese día, y no se puede atender un día que el
  negocio está cerrado.
- `Profesional::franjasDelDia($dia)` devuelve las franjas en las que atiende. Con horario propio,
  las **recorta al horario actual del negocio**: si el negocio achica su horario después, nunca queda
  un profesional atendiendo con el local cerrado.
- El editor de franjas de "Mi negocio" pasó a ser compartido (trait `EditaFranjas` y la vista
  `livewire/partials/editor-franjas`).

## Alternativas descartadas
- **Horario del profesional independiente del negocio**: permitiría turnos con el local cerrado.
- **Copiar siempre el horario del negocio** al profesional: al cambiar el del negocio habría que
  corregir a cada profesional a mano.

## Consecuencias
- El Sprint 3 calcula los turnos disponibles con `franjasDelDia()` y la duración del servicio.
- Bloqueos puntuales (vacaciones, feriados) quedan para un sprint futuro.
