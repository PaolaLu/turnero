# 0038. Reserva con seña: Checkout Pro, turno "esperando pago" y vencimiento

- **Estado:** Aceptada
- **Fecha:** 2026-12-13
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Con la seña activa, el turno no puede darse hasta que el cliente pague, pero el horario tiene que
quedar apartado mientras paga.

## Decisión
- Estado nuevo `esperando_pago`, que **ocupa el horario** (`OCUPAN_HORARIO`) durante el tiempo
  para pagar (`sena_vence_at`). Columnas `sena_monto`, `sena_pagada_at`, `mp_preferencia_id`,
  `mp_pago_id`.
- **Checkout Pro con la API de Preferencias** (`POST /checkout/preferences`), `binary_mode`
  (aprobado o rechazado, sin pendientes), vencimiento, `external_reference` = `turnero-{id}`.
- Confirmación (D4): al **volver** de Mercado Pago se busca el pago por referencia
  (`/v1/payments/search`); además el cron `turnero:senas` (cada minuto) revisa los pendientes y
  vence los que no pagaron (`CANCELADO_POR_VENCIMIENTO`), con 30 minutos de gracia para buscar
  pagos que llegan tarde. Los emails de turno confirmado salen recién con el pago.
- **Modo simulado** para probar sin cuenta: `TURNERO_MP_SIMULADO=true` y el token `SIMULADO`
  usan `MercadoPagoSimulado` y una pantalla de pago falsa. Con `APP_ENV=production` el modo
  simulado **no funciona nunca**.

## Alternativas descartadas
- **API de Órdenes (Orders):** también vigente; Preferencias está más documentada para Checkout Pro.
- **Checkout Bricks (pago dentro del sitio):** más código y más superficie de seguridad.

## Consecuencias
- El resto del precio se paga en el local; el turno muestra seña y resto.
