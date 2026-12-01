# 0013. Reglas de reserva configurables con opciones cerradas

- **Estado:** Aceptada
- **Fecha:** 2026-12-01
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Cada negocio reserva distinto: una peluquería ofrece turnos cada 15 minutos, un consultorio cada
hora; algunos dejan cancelar al cliente y otros no. Como el turnero se vende a muchos negocios
(decisión [0001](0001-una-instalacion-por-negocio.md)), las reglas no pueden quedar fijas en el código.

## Decisión
Columnas nuevas en la tabla `negocio`, editables por el admin en "Mi negocio > Reglas de reserva".
Cada regla se elige de una **lista cerrada de opciones** (constantes `OPCIONES_*` de `Negocio`,
validadas con `Rule::in`). Los valores por defecto son los recomendados en el plan del sprint:

| Regla | Por defecto | Opciones |
| --- | --- | --- |
| `intervalo_minutos` | 15 | 5, 10, 15, 20, 30, 60 |
| `anticipacion_minima_horas` | 2 | 0 (sin mínimo), 1, 2, 4, 12, 24, 48 |
| `dias_maximos` | 30 | 7, 14, 30, 60, 90, 180 |
| `cliente_puede_cancelar` / `horas_para_cancelar` | sí / 24 | no, o 1, 2, 4, 12, 24, 48, 72 h antes |
| `eleccion_profesional` | elige uno o "Cualquiera" | elige uno o "Cualquiera", siempre elige, lo asigna el sistema |
| `confirmacion` | automática | automática, manual (el admin aprueba en la Agenda) |
| `turnos_futuros_maximo` | 3 | 0 (sin límite), 1, 2, 3, 5, 10 |

Los mismos valores por defecto están en la migración y en `$attributes` del modelo, así un negocio
todavía no guardado ya tiene reglas válidas. Las reglas tienen su propio formulario y botón Guardar.

## Alternativas descartadas
- **Valores fijos en el código:** no sirve para negocios distintos.
- **Números libres** (cualquier cantidad de minutos u horas): más errores de carga y casos raros
  (intervalos de 7 minutos) sin beneficio real.
- **Tabla de configuración clave/valor:** más flexible pero sin tipos ni valores por defecto claros
  para una sola fila de negocio.

## Consecuencias
- Sumar una opción nueva es agregarla a la constante correspondiente.
- Una regla nueva necesita migración (columna con default) y un campo en el formulario.
