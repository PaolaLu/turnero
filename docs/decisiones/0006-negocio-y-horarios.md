# 0006. Datos del negocio en una fila y horarios con varias franjas por día

- **Estado:** Aceptada
- **Fecha:** 2026-11-30
- **Decidieron:** paola, Claude

## Contexto
Cada negocio necesita cargar su nombre, contacto, logo y horario de atención. Muchos negocios
cortan al mediodía (por ejemplo 9 a 13 y 16 a 20). paola pidió que **no haya restricciones**: cada
negocio define su horario.

## Decisión
- Tabla `negocio` con **una sola fila**, leída siempre con `Negocio::actual()` (una consulta por
  pedido; si la base no está migrada, devuelve los datos por defecto en vez de romper).
- Tabla `horarios_atencion`: **cada registro es una franja** (`dia_semana`, `apertura`, `cierre`),
  con días 1 = lunes ... 7 = domingo (ISO-8601).
  - Un día puede tener **varias franjas**. Un día **sin franjas está cerrado**.
  - **No hay horario inicial**: todos los días arrancan cerrados y el admin carga el suyo.
  - Validación: cada franja con las dos horas, cierre posterior a la apertura y sin superponerse
    con otra franja del mismo día.
- Pantalla Livewire **"Mi negocio"** en `/admin/negocio`, solo para admin con email verificado.
- Logo en el disco `public` (PNG, JPG o WEBP de hasta 1 MB). Al reemplazarlo o quitarlo se borra el
  archivo anterior. Requiere `php artisan storage:link`.

## Alternativas descartadas
- **Una sola franja por día con abierto/cerrado**: no sirve para horario cortado.
- **Horario sugerido por defecto** (lunes a viernes de 9 a 18): impone algo que el negocio no eligió.

## Consecuencias
- Los horarios de atención son la base para calcular turnos disponibles en próximos sprints.
- Al guardar se reemplazan todas las franjas (es una tabla chica, como mucho unas decenas de filas).
