# Sprint 2: servicios y profesionales

- **Fechas:** 2026-11-30 al 2026-12-01
- **Objetivo:** que el admin cargue qué servicios ofrece, quiénes atienden, qué hace cada uno y en
  qué horario, y que la vidriera lo muestre. Es la base para reservar turnos en el Sprint 3.
- **Épica:** 2, servicios y profesionales.
- **Rama:** `claude/project-thread-qc6ivg` (desde `main`).

## Historias

| HU | Historia | Estado |
| --- | --- | --- |
| HU1 | Como admin, quiero cargar los servicios con duración y precio | Terminada |
| HU2 | Como admin, quiero dar de alta a quienes atienden | Terminada |
| HU3 | Como admin, quiero indicar qué servicios hace cada profesional | Terminada |
| HU4 | Como admin, quiero definir el horario de cada profesional | Terminada |
| HU5 | Como visitante, quiero ver servicios y profesionales sin iniciar sesión | Terminada |
| HU6 | Como equipo, queremos las decisiones del sprint en `docs/` | Terminada |

### Criterios de aceptación cumplidos

- **HU1:** pantalla "Servicios" solo para admin; nombre único, duración de 5 en 5 hasta 8 horas,
  precio opcional con coma decimal; activar/desactivar y ordenar con flechas
  ([0010](../decisiones/0010-servicios.md)).
- **HU2:** pantalla "Profesionales"; alta con usuario de rol profesional y email "Crear mi
  contraseña" (enlace de 7 días, reenviable); "Yo también atiendo" para el admin; email de cliente
  rechazado; un profesional desactivado no puede ingresar ([0011](../decisiones/0011-profesionales.md)).
- **HU3:** casillas de servicios en la ficha del profesional; la lista de servicios muestra cuántos
  lo hacen y avisa si nadie lo hace.
- **HU4:** "Igual que el negocio" o "Horario propio" dentro del horario del negocio;
  `franjasDelDia()` para el Sprint 3 ([0012](../decisiones/0012-horario-del-profesional.md)).
- **HU5:** la vidriera muestra los servicios ofrecidos (activos y con profesional) con duración y
  precio, y los profesionales activos sin su email.
- **HU6:** decisiones 0010 a 0012 y este resumen.

## Definición de terminado

Código con comentarios en español, tests en verde (Pest), Pint sin errores, build de Vite OK,
verificado en Laragon por Claude Code, probado por paola y decisión documentada. No se agregó
ningún paquete nuevo.

## Resultado

- 154 tests (427 assertions) en verde: los 77 del Sprint 1 y 77 nuevos.
- Cada paso verificado en la compu de paola (Laragon + MySQL) antes de seguir.

## Aprendizajes

- Las decisiones de producto se resolvieron antes de escribir código (el admin que atiende) o con
  una pregunta puntual al revisar (ocultar servicios que no hace nadie).
- Reutilizar el editor de franjas de "Mi negocio" evitó duplicar la validación de horarios.
- Un push por paso, con confirmación de paola, mantuvo la rama siempre lista para probar.

## Pendiente para próximos sprints

- Reserva pública de turnos (épica 3): calcular disponibilidad con la duración del servicio y
  `franjasDelDia()` de cada profesional.
- Panel del profesional (su agenda) y bloqueos por vacaciones o feriados.
- Emails por cola con cron (épica 5), incluida la invitación al profesional.
- Opcional: fotos de profesionales.
