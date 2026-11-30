# 0007. La página de inicio es la vidriera pública del negocio

- **Estado:** Aceptada
- **Fecha:** 2026-11-30
- **Decidieron:** paola, Claude

## Contexto
Al probar el paso 5, paola preguntó por qué el inicio muestra horarios y contacto sin iniciar sesión.

## Decisión
La página `/` es pública y funciona como **vidriera del negocio**: muestra nombre, logo,
descripción, horarios de atención y contacto (dirección, teléfono con enlace `tel:` y email) a
cualquier visitante. Los botones llevan a crear cuenta o a ingresar.

## Consecuencias
- Un posible cliente ve cuándo atiende el negocio antes de registrarse.
- Solo se muestra información que el negocio cargó para hacerla pública. Los datos de clientes y de
  turnos nunca aparecen sin sesión.
