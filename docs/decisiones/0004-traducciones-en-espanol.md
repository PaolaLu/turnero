# 0004. Interfaz y emails en español rioplatense, traducidos a mano

- **Estado:** Aceptada
- **Fecha:** 2026-11-26
- **Decidieron:** paola, Claude

## Contexto
Los compradores y sus clientes son de Argentina. Breeze y Laravel vienen en inglés.

## Decisión
- `APP_LOCALE=es` (también por defecto en `config/app.php` y forzado en `phpunit.xml`).
- Traducciones propias en `lang/es.json` (pantallas de Breeze y emails) y en `lang/es/*.php`
  (login, contraseñas, validación), con voseo ("Ingresá", "¿Olvidaste tu contraseña?").
- Zona horaria por defecto `America/Argentina/Buenos_Aires` (`APP_TIMEZONE`).

## Alternativas descartadas
- **laravel-lang/lang**: es gratis, pero trae español neutro ("Ingrese") y muchos idiomas que no
  usamos. Preferimos pocos archivos que controlamos.

## Consecuencias
- Cada texto nuevo en inglés que traiga un paquete hay que agregarlo a `lang/es.json`.
- Las reglas de validación no traducidas se muestran en inglés (idioma de respaldo).
