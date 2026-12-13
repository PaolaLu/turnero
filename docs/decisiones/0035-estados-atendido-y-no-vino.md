# 0035. Estados "Atendido" y "No vino" marcados a mano

- **Estado:** Aceptada
- **Fecha:** 2026-12-12
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Un turno pasado quedaba "confirmado" para siempre: el negocio no sabía quién vino y quién faltó.
La competencia marca asistencia y cuenta las faltas de cada cliente.

## Decisión
- Dos estados nuevos en `turnos.estado`: `completado` (en pantalla "Atendido") y `ausente`
  ("No vino" / "No asististe"), con `marcado_por` y `marcado_at` (D9: se marcan a mano).
- Los botones aparecen **desde que empieza el turno**. El admin marca cualquiera; el profesional,
  los suyos. Se puede corregir solo el mismo día en que se marcó.
- **Faltas:** en la Agenda, al lado del cliente, "Faltó N veces" (D10: solo contador, sin
  bloquear la reserva).
- El Inicio del admin avisa los **turnos sin marcar** de días anteriores (scope `sinMarcar`).
- Mis turnos separa "Próximos" de "Anteriores y cancelados", con el estado final.

## Alternativas descartadas
- **Marcar "Atendido" solo, por cron, al terminar el turno:** escondería las faltas.
- **Bloquear clientes con muchas faltas:** se puede sumar como regla más adelante.

## Consecuencias
- Los estados que "dan" el turno quedan en `Turno::DADOS` (pendiente, confirmado).
