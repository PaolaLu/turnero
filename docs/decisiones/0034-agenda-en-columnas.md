# 0034. Agenda del día con una columna por profesional

- **Estado:** Aceptada
- **Fecha:** 2026-12-12
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Con varios profesionales, la lista de turnos del día no deja ver de un vistazo quién está libre.
Los turneros de la competencia muestran una columna por profesional.

## Decisión
- Selector **Lista / Columnas** en la Agenda (D9), guardado en la URL (`?vista=columnas`). Si la URL
  no lo dice, en pantallas de 1024 px o más el navegador pasa a Columnas; en el celular queda Lista.
- **Columnas:** solo vista del día. Una columna por profesional (el admin ve los activos, o el
  filtrado, más cualquiera con turnos ese día; el profesional solo la suya) y una fila por horario
  según el intervalo de las reglas, con **15 minutos como mínimo**.
- `App\Services\GrillaDeAgenda` calcula el rango (de la primera apertura al último cierre, ampliado
  para que entren todos los turnos) y, por columna, la posición en % de cada turno y de cada zona
  gris: fuera de horario, cierre del negocio o ausencia. Los turnos que no caen justo en una fila se
  ven en su lugar exacto.
- Los cancelados no ocupan lugar (un aviso dice cuántos hay). Tocar un turno muestra su tarjeta
  con las mismas acciones que la Lista (partial `livewire/partials/turno-agenda`).

## Alternativas descartadas
- **Vista semanal:** más trabajo; se puede sumar en otro sprint.
- **Reemplazar la Lista:** en el celular las columnas quedan angostas.

## Consecuencias
- Con muchos profesionales la grilla se desplaza de costado (cada columna mide al menos 10rem).
- Todavía no se puede crear un turno tocando un hueco libre.
