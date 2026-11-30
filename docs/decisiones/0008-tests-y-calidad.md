# 0008. Tests con Pest en SQLite en memoria, y Pint para el estilo

- **Estado:** Aceptada
- **Fecha:** 2026-11-25
- **Decidieron:** paola, Claude

## Contexto
La definición de terminado pide tests en verde y estilo de código consistente.

## Decisión
- Tests con **Pest** sobre **SQLite en memoria** (`phpunit.xml`): rápidos y no tocan la base de
  desarrollo de Laragon.
- **Pint** (`vendor/bin/pint --test`) sin errores antes de cada commit.
- Cada paso se verifica dos veces: en la nube (Claude) y en Laragon con MySQL (Claude Code en la
  compu de paola).

## Consecuencias
- SQLite y MySQL difieren en detalles (tipos, `ALTER TABLE`). Por eso las migraciones se prueban
  también con `php artisan migrate` en Laragon.
