# 0033. Compartir el negocio con link y código QR generado en el servidor

- **Estado:** Aceptada
- **Fecha:** 2026-12-11
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Los negocios difunden su link en Instagram, WhatsApp y con carteles en el local. Para un cartel hace
falta un código QR. Tiene que ser gratis y funcionar en Hostinger compartido.

## Decisión
- Pantalla **"Compartir mi negocio"** (`/admin/compartir`, solo admin): link de la vidriera con
  Copiar, Ver mi página, Mandar por WhatsApp; QR en pantalla; descargas en PNG y SVG; **cartel A4**
  para imprimir (`/admin/compartir/cartel`); y **links por servicio** con su QR y su cartel.
- **QR con `bacon/bacon-qr-code` v3** (D5), en `App\Support\CodigoQr`: licencia BSD-2, PHP puro
  (PHP ^8.1, `ext-iconv`), sin servicios externos. Pasa el checklist de `REGLAS_DESARROLLO.md`:
  gratis, sin root ni procesos, compatible con PHP 8.2+. SVG siempre; PNG con la extensión GD
  (Hostinger la trae), si no está el botón no aparece. Es el único paquete nuevo del Sprint 7.
- El QR va en negro sobre blanco para que lo lea cualquier celular; el color de marca va en el marco.

## Alternativas descartadas
- **Librería JavaScript compilada con Vite:** el QR se dibuja en el navegador; más difícil de
  testear y de descargar en buena calidad.
- **Página externa que genera QR (por URL):** depende de un tercero y expone el link del negocio.

## Consecuencias
- `composer install` en producción suma `bacon/bacon-qr-code` y `dasprid/enum`.
- El link sale con la dirección del pedido: imprimir los carteles ya con el dominio definitivo.
