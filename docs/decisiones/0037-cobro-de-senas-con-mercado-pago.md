# 0037. Cobro de señas: credenciales de Mercado Pago de cada negocio y regla de seña

- **Estado:** Aceptada
- **Fecha:** 2026-12-13
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Para reducir faltas, muchos negocios cobran una seña al reservar. El turnero se vende a cada
negocio por separado (0001), así que la plata tiene que ir a la cuenta de Mercado Pago **de cada
negocio**, no a una cuenta nuestra.

## Decisión
- Pantalla **Cobro de señas** (`/admin/senas`, solo admin). El dueño pega el **Access Token** de su
  aplicación de Mercado Pago (D6). Se prueba con `GET /users/me` antes de guardarlo; se guarda
  **cifrado** con la APP_KEY (`encrypted`, oculto) y no se vuelve a mostrar. Se marca si es una
  cuenta de prueba (`test_user`).
- Integración con el cliente HTTP de Laravel (`App\Services\MercadoPago`), **sin el SDK** (D1):
  son 5 llamadas y así no sumamos un paquete.
- Regla de seña (D2): sin seña, **porcentaje** del precio (30 % recomendado) o **monto fijo**;
  tiempo para pagar (15 minutos recomendado, D3); devolución "si cancela a tiempo" o "nunca" (D5).
- Comisión de Mercado Pago a cargo del negocio; el turnero no cobra nada.

## Alternativas descartadas
- **SDK `mercadopago/dx-php`:** gratis (MIT) pero suma dependencias para pocas llamadas.
- **OAuth / Marketplace:** necesita una aplicación nuestra y un servidor central.
- **Credenciales en el `.env`:** el dueño no puede tocarlo en Hostinger sin ayuda.
- **Seña manual por alias:** no confirma sola el turno.

## Consecuencias
- Si cambia la APP_KEY, el token no se puede leer y hay que volver a pegarlo.
