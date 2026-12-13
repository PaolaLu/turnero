# Sprint 8: cobros y asistencia

- **Fechas:** 2026-12-12 al 2026-12-13
- **Objetivo:** que el negocio pierda menos turnos: marcar quién vino y quién faltó, lista de espera
  para llenar los huecos y seña con Mercado Pago al reservar.
- **Origen:** puntos 3 (señas con Mercado Pago), 6 (lista de espera) y 7 (estados completado /
  no vino) de la lista armada a partir de la competencia (ver Sprint 7).
- **Épicas:** 3 (reserva pública), 4 (panel admin), 5 (notificaciones) y la nueva
  **8 (cobros y asistencia)**.
- **Rama:** `claude/project-thread-6g9qw2`, desde `main` después del PR #6.
- **Relación con el Sprint 6:** sigue en pausa en el paso 2; se retoma en el paso 3 después de este
  sprint.
- **Plan:** Claude Doc "Plan Sprint 8". paola eligió el alcance A (todo, con Mercado Pago) y dio el
  OK con las decisiones recomendadas D1 a D10.

## Historias

| HU | Historia | Estado |
| --- | --- | --- |
| HU1 | Como negocio, quiero marcar si el cliente vino o no y ver cuántas veces faltó | Terminada |
| HU2 | Como cliente, quiero anotarme en una lista de espera y que me avisen si se libera un lugar | Terminada |
| HU3 | Como admin, quiero conectar mi Mercado Pago y elegir cuánto cobro de seña | Terminada |
| HU4 | Como cliente, quiero pagar la seña al reservar y que el turno se confirme solo | Terminada |
| HU5 | Como admin, quiero que los pagos se confirmen aunque el cliente no vuelva, y devolver señas con un toque | Terminada |
| HU6 | Como equipo, queremos las decisiones documentadas y el sprint cerrado con un PR | Terminada |

### Criterios de aceptación cumplidos

- **HU1:** botones Atendido / No vino desde que empieza el turno, corrección el mismo día,
  "Faltó N veces", aviso de turnos sin marcar, Mis turnos con anteriores
  ([0035](../decisiones/0035-estados-atendido-y-no-vino.md)).
- **HU2:** anotarse cuando el día está lleno, email a todos al liberarse un lugar con link directo,
  salir solo al reservar, regla on/off, limpieza por cron
  ([0036](../decisiones/0036-lista-de-espera.md)).
- **HU3:** pantalla Cobro de señas, Access Token probado y cifrado, porcentaje o monto fijo, tiempo
  para pagar, regla de devolución, vista previa
  ([0037](../decisiones/0037-cobro-de-senas-con-mercado-pago.md)).
- **HU4:** turno "esperando pago" que aparta el horario, Checkout Pro, confirmación al volver y por
  cron, vencimiento, modo simulado para probar sin cuenta
  ([0038](../decisiones/0038-reserva-con-sena.md)).
- **HU5:** avisos de Mercado Pago con firma opcional, pagos tardíos, "Señas para devolver" con
  devolución por API, emails y avisos ([0039](../decisiones/0039-avisos-y-devolucion-de-senas.md)).
- **HU6:** decisiones 0035 a 0039, este resumen y el PR.

## Pasos y verificación

| Paso | Commit | Verificado por paola |
| --- | --- | --- |
| 1 (HU1) | `5aef115` | 2026-12-13 |
| 2 (HU2) | `2def972` | 2026-12-13 |
| 3 (HU3) | `3914588` | 2026-12-13 (con token de prueba falso) |
| 4 (HU4) | `ed02de5` | 2026-12-13 (modo simulado) |
| 5 (HU5) | `ecbaa1f` | 2026-12-13 (modo simulado) |

Capturas en la carpeta `sprint8/` de los archivos del proyecto.

## Cómo probar sin cuenta de Mercado Pago

En el `.env` local: `TURNERO_MP_SIMULADO=true`, después `php artisan config:clear`. En Cobro de
señas pegar `SIMULADO` como Access Token. Nunca en producción: con `APP_ENV=production` no anda.

## Definición de terminado

Código con comentarios en español, tests en verde (Pest, 643 al cierre, 108 nuevos), Pint sin
errores, build de Vite OK, verificado en Laragon por Claude Code, probado por paola y decisiones
documentadas. Sin paquetes nuevos.

## Pendiente para más adelante

- Probar con una cuenta real de Mercado Pago (credenciales de prueba) y los avisos ya en Hostinger.
- Retomar el Sprint 6 en el paso 3 (zip, deploy, demo y venta).
- Bloquear la reserva a clientes con muchas faltas (regla opcional).
