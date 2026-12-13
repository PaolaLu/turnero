# 0039. Avisos de pago de Mercado Pago y devolución de la seña

- **Estado:** Aceptada
- **Fecha:** 2026-12-13
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Si el cliente paga y cierra el navegador, el turno se confirma recién con el cron. Además, cuando
el negocio cancela, la seña se tiene que devolver.

## Decisión
- **Webhook** `POST /mercadopago/avisos` (sin CSRF, con límite de 120 por minuto). Cada preferencia
  pide los avisos (`notification_url`) solo si el sitio es público con https (no `localhost`,
  `.test` ni IP). El aviso nunca se cree tal cual: se **vuelve a consultar el pago** a Mercado
  Pago con el token del negocio.
- Firma opcional: si el dueño pega la **clave secreta** de Webhooks (guardada cifrada), se valida
  `x-signature` (HMAC SHA256 de `id:…;request-id:…;ts:…;`) y se rechaza con 401 si no coincide.
- **Pago tardío:** si el horario sigue libre, el turno se recupera; si no, queda cancelado con la
  seña para devolver.
- **Cuándo se devuelve:** siempre si cancela el negocio o vence con pago tardío; si cancela el
  cliente, solo con la regla "a tiempo" y antes del plazo para cancelar. Nunca si no vino.
- **Devolución por API** (D5) con un botón en la Agenda, sección "Señas para devolver" (solo admin):
  `POST /v1/payments/{id}/refunds` con `X-Idempotency-Key` para no devolver dos veces. Se guarda
  `sena_devuelta_at` y `mp_devolucion_id`, y el cliente recibe un email. El Inicio avisa las
  pendientes y Mis turnos dice si se la van a devolver.

## Alternativas descartadas
- **Devolver automático al cancelar:** un error de Mercado Pago dejaría el turno en un estado
  confuso; el admin decide y ve el resultado.
- **Webhook obligatorio con firma:** en Laragon no llega y complicaría la primera configuración.

## Consecuencias
- En local los pagos se confirman al volver o con el cron; los avisos funcionan en el hosting.
