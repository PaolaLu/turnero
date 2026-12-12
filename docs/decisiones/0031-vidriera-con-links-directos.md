# 0031. Vidriera con botón Reservar, links directos por servicio y vista previa al compartir

- **Estado:** Aceptada
- **Fecha:** 2026-12-11
- **Decidieron:** paola (PM/dev), Claude

## Contexto
La vidriera pública ([0007](0007-inicio-publico-como-vidriera.md)) era una lista simple. Es lo que
ven los clientes del negocio y lo que se muestra al vender el turnero, así que tiene que verse
profesional y llevar a reservar en pocos toques.

## Decisión
- **Portada** con foto o degradado, logo, nombre, descripción, horario de hoy, dirección y un botón
  grande "Reservar turno". Al final, otra invitación a reservar.
- **Tarjetas de servicios** con duración, precio y botón "Reservar" que lleva a
  `/reservar?servicio=ID`. `ReservarTurno::mount()` arranca con ese servicio elegido si se ofrece
  (si no, se ignora). Si el visitante no ingresó, el login lo devuelve a ese link (`intended`).
- Profesionales con los servicios que hacen; horarios con el día de hoy marcado.
- **"Cómo llegar"** (D8): link común a Google Maps con la dirección (`Negocio::comoLlegarUrl()`),
  sin clave de API ni mapa embebido.
- **Open Graph** solo en la vidriera (`@include('partials.head', ['compartible' => true])`): título,
  descripción e imagen (portada, logo o ícono de la app) para la vista previa en WhatsApp y redes.
- La reserva lista los servicios en el mismo orden que la vidriera.

## Alternativas descartadas
- **Mapa embebido (iframe):** más pesado en el celular y depende de un servicio externo.
- **Reservar sin cuenta:** queda para más adelante (punto 12 de la lista de la competencia).

## Consecuencias
- El admin y el profesional no ven los botones Reservar (no reservan como clientes).
- Las URLs de Open Graph se arman con la dirección del pedido: en producción salen con el dominio real.
