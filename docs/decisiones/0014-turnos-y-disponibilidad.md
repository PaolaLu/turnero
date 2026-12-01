# 0014. Turnos y cálculo de horarios libres

- **Estado:** Aceptada
- **Fecha:** 2026-12-01
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Para reservar hay que saber qué horarios están libres para un servicio, con un profesional o con
cualquiera, respetando las franjas de cada profesional ([0012](0012-horario-del-profesional.md)) y
las reglas del negocio ([0013](0013-reglas-de-reserva.md)). El hosting es compartido: nada de Redis
ni procesos en segundo plano.

## Decisión
- Tabla `turnos`: cliente, profesional, servicio, `inicio`, `fin`, estado (`pendiente`,
  `confirmado`, `cancelado`), `cancelado_por` (`cliente` o `negocio`) y `cancelado_at`.
  Guarda **la duración y el precio del servicio al reservar**: si el servicio cambia después,
  los turnos dados no cambian. Los turnos no se borran, se cancelan.
- Pendientes y confirmados **ocupan** el horario; los cancelados lo liberan.
- La clase `App\Services\Disponibilidad` calcula los horarios: dentro de cada franja de
  `franjasDelDia()`, cada `intervalo_minutos` desde el inicio de la franja, si el servicio entra
  entero, no se pisa con otro turno del profesional, empieza después de "ahora + anticipación" y
  el día no pasa de "hoy + días máximos". Hace una consulta de turnos por profesional y guarda las
  franjas en memoria mientras dura el pedido.
- **"Cualquiera"**: une los horarios de todos los profesionales del servicio y, al reservar,
  asigna al que tiene **menos turnos ese día** (si empatan, al que se cargó primero).
- Zona horaria fija `America/Argentina/Buenos_Aires` (`config/app.php`), sin cambio de horario.

## Alternativas descartadas
- **Tabla de "slots" generados de antemano:** hay que regenerarla con cada cambio de horario o de
  reglas y crece con el tiempo; calcular al vuelo es simple y alcanza para un negocio.
- **Asignar "Cualquiera" al azar o siempre al primero:** reparte peor el trabajo.

## Consecuencias
- Un profesional atiende un turno a la vez; no hay tiempo de descanso entre turnos (si hace falta,
  se suma a la duración del servicio).
- Faltan feriados y bloqueos de agenda: cuando lleguen, se restan en `Disponibilidad`.
