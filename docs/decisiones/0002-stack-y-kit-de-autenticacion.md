# 0002. Stack: Laravel 12 + Breeze (Blade) + Livewire 3 + Tailwind

- **Estado:** Aceptada
- **Fecha:** 2026-11-25
- **Decidieron:** paola, Claude

## Contexto
`REGLAS_DESARROLLO.md` fija Laravel + PHP 8.2+, MySQL/MariaDB, Blade + Livewire/Alpine y Tailwind
compilado con Vite en local. Producción es hosting compartido sin root: no puede haber Node ni
procesos corriendo en el servidor.

## Decisión
- **Laravel 12** con **Breeze, stack Blade** para login, registro, verificación de email,
  recuperar contraseña y perfil (gratis y oficial).
- **Livewire 3** para las pantallas propias (por ejemplo "Mi negocio").
- **Alpine.js lo provee Livewire**: se quitó la copia que agrega Breeze en `resources/js/app.js`
  para no tener dos instancias de Alpine.
- **Tailwind 3** (el que trae Breeze), compilado con Vite en local. A producción se sube `public/build`.
- **Pest** para tests y **Pint** para el estilo de código.
- Se quitó **Sail** (usa Docker, no permitido).

## Alternativas descartadas
- **Kit oficial "Livewire" de Laravel 12**: usa Flux UI, que tiene componentes pagos. Riesgo de
  depender de algo pago (regla de costo cero).
- **Jetstream**: más pesado de lo necesario (equipos, API tokens).

## Consecuencias
- Breeze está archivado por Laravel, pero lo que genera es código nuestro: no queda una dependencia
  que se pueda romper.
- Requisito local: extensión `zip` de PHP habilitada y `npm ci` (ver README, "Requisitos en Laragon").
