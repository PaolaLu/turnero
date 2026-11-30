# Sprint 1: base del turnero

- **Fechas:** 2026-11-25 al 2026-11-30
- **Objetivo:** que un negocio pueda instalar el sistema y configurar sus datos, y que un cliente
  pueda crear su cuenta, desde el celular o la compu.
- **Rama:** `claude/project-thread-g0xoln`

## Historias

| HU | Historia | Estado |
| --- | --- | --- |
| HU1 | Como dev, quiero un proyecto Laravel 12 con Tailwind, Livewire 3 y Vite | Terminada |
| HU2 | Como admin, quiero que cada usuario tenga un rol (admin, profesional o cliente) | Terminada |
| HU3 | Como cliente, quiero registrarme, verificar mi email, ingresar y recuperar mi contraseña | Terminada |
| HU4 | Como cliente, quiero usar el turnero cómodo en el celular e instalarlo como app | Terminada |
| HU5 | Como admin, quiero cargar nombre, logo, contacto y horarios de atención | Terminada |
| HU6 | Como equipo, queremos las decisiones técnicas en `docs/` | Terminada |

### Criterios de aceptación cumplidos

- **HU1:** corre en Laragon con MySQL, `npm run build` genera `public/build`, y tests y Pint pasan.
- **HU2:** columna `role` con enum; middleware `role:` con 403; `AdminSeeder` crea el primer admin;
  quien se registra es siempre cliente.
- **HU3:** verificación de email obligatoria para rutas `verified`; recuperar contraseña; pantallas,
  emails y errores en español.
- **HU4:** layout mobile-first; manifest, íconos y service worker propios; instalable con HTTPS.
- **HU5:** pantalla "Mi negocio" solo para admin; logo de hasta 1 MB; varias franjas por día, sin
  horario inicial y con validación; datos visibles en el inicio y en el manifest.
- **HU6:** decisiones 0001 a 0009 en `docs/decisiones/`, guía de instalación y este resumen.

## Definición de terminado

Código con comentarios en español, tests en verde (Pest), Pint sin errores, build de Vite OK,
verificado en Laragon por Claude Code y decisión documentada.

## Resultado

- 77 tests (193 assertions) en verde.
- Cada paso verificado en la compu de paola (Laragon + MySQL 8.4 + PHP 8.3).

## Aprendizajes

- Entorno Windows: usar la terminal de Laragon (había un PHP de XAMPP en el PATH), habilitar la
  extensión `zip` y usar `npm ci` (quedó en el README).
- Para probar la PWA hace falta HTTPS: SSL de Laragon y `APP_URL=https://turnero.test`.
- Al copiar enlaces firmados desde el log, los `&amp;` rompen la firma.
- paola cambió el alcance de los horarios durante el sprint (de una franja con horario sugerido a
  varias franjas sin horario inicial). Se resolvió con una decisión explícita antes del push.

## Pendiente para próximos sprints

- Servicios y profesionales (épica 2).
- Reserva pública de turnos (épica 3), usando las franjas de atención.
- Panel del admin (épica 4) y notificaciones por email con colas por cron (épica 5).
- Deploy en Hostinger y paquete de venta (épica 6, decisión [0009](../decisiones/0009-public-build-y-deploy.md)).
- Opcional: usar el logo del negocio como ícono de la app instalada.
