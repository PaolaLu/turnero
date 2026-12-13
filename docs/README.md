# Documentación del Turnero

| Documento | Para qué sirve |
| --- | --- |
| [instalacion.md](instalacion.md) | Instalar el turnero en Laragon (desarrollo) y en Hostinger (producción) |
| [decisiones/](decisiones/) | Decisiones técnicas (formato ADR: contexto, decisión, alternativas, consecuencias) |
| [sprints/](sprints/) | Plan y resultado de cada sprint |

## Equipo y roles

- **paola**: Project Manager (Scrum) y desarrolladora. Define prioridades, revisa y da el OK de cada paso.
- **Claude**: planifica, escribe el código y los tests en GitHub y documenta.
- **Claude Code** (en la compu de paola): baja los cambios, los prueba en Laragon con MySQL y reporta.

## Cómo agregar una decisión

Copiar [`decisiones/0000-plantilla.md`](decisiones/0000-plantilla.md) con el número siguiente.
Una decisión aceptada no se borra: si cambia, se escribe una nueva que la reemplace.

## Índice de decisiones

| N.º | Decisión | Estado |
| --- | --- | --- |
| [0001](decisiones/0001-una-instalacion-por-negocio.md) | Una instalación independiente por negocio | Aceptada |
| [0002](decisiones/0002-stack-y-kit-de-autenticacion.md) | Laravel 12 + Breeze (Blade) + Livewire 3 + Tailwind | Aceptada |
| [0003](decisiones/0003-roles-con-enum.md) | Roles con un enum de PHP, sin paquete de permisos | Aceptada |
| [0004](decisiones/0004-traducciones-en-espanol.md) | Interfaz y emails en español rioplatense | Aceptada |
| [0005](decisiones/0005-pwa-hecha-a-mano.md) | PWA instalable hecha a mano, sin cachear páginas | Aceptada |
| [0006](decisiones/0006-negocio-y-horarios.md) | Negocio en una fila y horarios con varias franjas por día | Aceptada |
| [0007](decisiones/0007-inicio-publico-como-vidriera.md) | El inicio es la vidriera pública del negocio | Aceptada |
| [0008](decisiones/0008-tests-y-calidad.md) | Tests con Pest en SQLite en memoria, y Pint | Aceptada |
| [0009](decisiones/0009-public-build-y-deploy.md) | Assets compilados y forma de deploy | Propuesta |
| [0010](decisiones/0010-servicios.md) | Servicios con duración, precio informativo y baja lógica | Aceptada |
| [0011](decisiones/0011-profesionales.md) | Profesionales como perfil de un usuario, y el admin que atiende | Aceptada |
| [0012](decisiones/0012-horario-del-profesional.md) | Horario del profesional dentro del horario del negocio | Aceptada |
| [0013](decisiones/0013-reglas-de-reserva.md) | Reglas de reserva configurables con opciones cerradas | Aceptada |
| [0014](decisiones/0014-turnos-y-disponibilidad.md) | Turnos y cálculo de horarios libres | Aceptada |
| [0015](decisiones/0015-reserva-y-cancelacion.md) | Reserva sin dobles turnos, cancelación y agenda | Aceptada |
| [0016](decisiones/0016-telefono-del-cliente.md) | Teléfono del cliente y contacto rápido desde la Agenda | Aceptada |
| [0017](decisiones/0017-emails-por-cola-y-cron.md) | Emails por cola en la base de datos, procesada por cron | Aceptada |
| [0018](decisiones/0018-recordatorios-y-avisos-al-negocio.md) | Emails al cliente, recordatorio y avisos al negocio | Aceptada |
| [0019](decisiones/0019-feriados-cierres-y-ausencias.md) | Feriados, cierres y ausencias en una sola tabla de bloqueos | Aceptada |
| [0020](decisiones/0020-turnos-afectados-por-un-cierre.md) | Turnos ya reservados que caen en un cierre o ausencia | Aceptada |
| [0021](decisiones/0021-reprogramar-turnos.md) | Reprogramar turnos (negocio y cliente) | Aceptada |
| 0022 a 0029 | Reservadas para las decisiones del Sprint 6 (Hostinger y venta), que quedó en pausa en el paso 2 | — |
| [0030](decisiones/0030-imagen-del-negocio.md) | Imagen del negocio: color de marca, portada, íconos y estados | Aceptada |
| [0031](decisiones/0031-vidriera-con-links-directos.md) | Vidriera con botón Reservar, links por servicio y vista previa al compartir | Aceptada |
| [0032](decisiones/0032-whatsapp-con-links-wa-me.md) | WhatsApp con links wa.me y mensajes listos | Aceptada |
| [0033](decisiones/0033-codigo-qr-en-el-servidor.md) | Compartir el negocio con link y código QR generado en el servidor | Aceptada |
| [0034](decisiones/0034-agenda-en-columnas.md) | Agenda del día con una columna por profesional | Aceptada |
| [0035](decisiones/0035-estados-atendido-y-no-vino.md) | Estados "Atendido" y "No vino" marcados a mano | Aceptada |
| [0036](decisiones/0036-lista-de-espera.md) | Lista de espera por servicio y día, con aviso por email | Aceptada |
| [0037](decisiones/0037-cobro-de-senas-con-mercado-pago.md) | Cobro de señas: credenciales de Mercado Pago de cada negocio y regla de seña | Aceptada |
| [0038](decisiones/0038-reserva-con-sena.md) | Reserva con seña: Checkout Pro, turno "esperando pago" y vencimiento | Aceptada |
| [0039](decisiones/0039-avisos-y-devolucion-de-senas.md) | Avisos de pago de Mercado Pago y devolución de la seña | Aceptada |
