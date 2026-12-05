# 0019. Feriados, cierres y ausencias en una sola tabla de bloqueos

- **Estado:** Aceptada
- **Fecha:** 2026-12-05
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Un cliente podía reservar un feriado o un día en que el profesional estaba de vacaciones. El
horario semanal ("Mi negocio" y el horario del profesional) no alcanza para excepciones de un día.
En el plan del Sprint 5 paola eligió la opción A con las decisiones D1, D2, D4 y D7 recomendadas.

## Decisión
- Una tabla **`bloqueos`** para todo: `profesional_id` vacío = **cierre del negocio**; con
  profesional = **ausencia** de esa persona. Modelo `App\Models\Bloqueo`.
- Se bloquea **un día completo, varios días seguidos (hasta un año) o unas horas de un día** (D2),
  con un motivo opcional.
- **Carga manual** de feriados (D1). Pantallas:
  - "Feriados y cierres" (`/admin/feriados-y-cierres`, solo admin).
  - "Ausencias" (`/ausencias`): el admin carga las de cualquier profesional activo; el profesional,
    solo las suyas (D4).
  - Las dos comparten el formulario (`Livewire\Concerns\EditaBloqueos` y la vista parcial
    `campos-bloqueo`) y vienen prellenadas (mañana, una semana, 9 a 13), a pedido de paola.
- `Disponibilidad` no ofrece horarios que se pisan con un bloqueo, con el mismo criterio que los
  turnos (`[inicio, fin)`). `ReservaDeTurnos` lo vuelve a controlar al guardar. "Cualquiera" sigue
  ofreciendo a los profesionales que no están ausentes.
- La **vidriera** muestra los cierres del negocio de los próximos **30 días** (D7); las ausencias no
  se muestran a los clientes. La **Agenda** avisa los cierres y ausencias del día.
- Los datos de ejemplo cargan Navidad, Año Nuevo, una tarde de inventario y una ausencia de Beto.

## Alternativas descartadas
- **Feriados nacionales precargados o por API externa:** varios se mueven cada año y una API es una
  dependencia (y un posible costo). Se puede agregar más adelante como "importar feriados".
- **Dos tablas (cierres y ausencias):** el mismo cálculo y el mismo formulario duplicados.
- **Solo días completos:** no cubre "cerramos a las 14 por inventario" ni un turno médico.

## Consecuencias
- Cualquier cálculo de horarios nuevo tiene que pasar por `Disponibilidad` para respetar los bloqueos.
- Los bloqueos pasados no se muestran en las pantallas pero quedan guardados.
- Cerrar el sábado de todas las semanas se hace en el horario semanal, no con un bloqueo.
