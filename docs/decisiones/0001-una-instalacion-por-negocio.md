# 0001. Una instalación independiente por negocio (single-tenant)

- **Estado:** Aceptada
- **Fecha:** 2026-11-25
- **Decidieron:** paola, Claude

## Contexto
El turnero se vende en Mercado Libre. Cada comprador es un negocio (peluquería, consultorio, etc.)
que lo instala en su propio hosting compartido (Hostinger Business o similar).

## Decisión
Cada negocio tiene su propia instalación, su propia base de datos y su propio dominio.
El código no maneja varios negocios a la vez: los datos del negocio están en una tabla `negocio`
con una sola fila (ver [0006](0006-negocio-y-horarios.md)).

## Alternativas descartadas
- **SaaS multi-negocio** (un sitio, muchos negocios): requiere infraestructura central, facturación
  recurrente y aislamiento de datos entre clientes. No encaja con "costo cero" ni con la venta
  por única vez en Mercado Libre.

## Consecuencias
- Código más simple: no hay que filtrar todo por `negocio_id`.
- Los datos de un negocio nunca se mezclan con los de otro.
- Cada instalación se actualiza por separado: hay que documentar bien la instalación y las
  actualizaciones (ver `docs/instalacion.md`).
