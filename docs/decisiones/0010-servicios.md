# 0010. Servicios con duración, precio informativo y baja lógica

- **Estado:** Aceptada
- **Fecha:** 2026-11-30
- **Decidieron:** paola (PM/dev), Claude

## Contexto
El negocio tiene que publicar qué ofrece, cuánto dura cada cosa y (si quiere) cuánto cuesta. La
duración va a definir el largo de cada turno en el Sprint 3. No hay cobro online (costo cero, ver
`REGLAS_DESARROLLO.md`).

## Decisión
- Tabla `servicios`: nombre único, descripción opcional, `duracion_minutos` de 5 en 5 entre 5 y
  480 (8 horas), `precio` opcional (`decimal(10,2)`), `activo` y `orden`.
- El precio es **solo informativo**: se muestra en formato argentino ("$ 8.000", "$ 1.250,50") y
  se acepta escrito con coma decimal.
- **No se borran: se desactivan.** Un servicio inactivo no se ofrece, pero se conserva para que
  los turnos que lo usen no queden huérfanos.
- El admin ordena la lista con flechas (subir/bajar); la vidriera respeta ese orden.
- Pantalla Livewire **"Servicios"** en `/admin/servicios`, solo admin.
- En la vidriera solo aparecen los servicios **ofrecidos**: activos y que hace al menos un
  profesional activo (scope `Servicio::ofrecidos()`). paola lo pidió al revisar el paso 5.

## Alternativas descartadas
- **Borrar servicios**: rompería el historial de turnos.
- **Ordenar arrastrando** (drag and drop): necesita una librería JS extra; las flechas alcanzan y
  funcionan bien en el celular.
- **Precio en centavos (entero)**: más exacto, pero innecesario para un precio que solo se muestra.

## Consecuencias
- El Sprint 3 usa `duracion_minutos` para armar los turnos y `ofrecidos()` para listar lo reservable.
- En la lista de "Servicios" se avisa cuando un servicio activo no lo hace nadie.
