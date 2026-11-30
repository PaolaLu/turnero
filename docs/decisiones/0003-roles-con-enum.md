# 0003. Roles con un enum de PHP, sin paquete de permisos

- **Estado:** Aceptada
- **Fecha:** 2026-11-26
- **Decidieron:** paola, Claude

## Contexto
Hay tres roles fijos: **admin** (dueño o encargado), **profesional** (quien atiende) y
**cliente** (quien reserva). No se crean roles nuevos desde la interfaz.

## Decisión
- Columna `users.role` (texto, por defecto `cliente`) con el enum `App\Enums\Role`.
- `role` **no** es asignable en masa: quien se registra desde la web queda siempre como cliente,
  aunque mande otro valor en el formulario.
- Middleware `role:` para las rutas, por ejemplo `role:admin` o `role:admin,profesional`
  (responde 403).
- El primer admin se crea con `AdminSeeder`, que toma `ADMIN_NAME`, `ADMIN_EMAIL` y
  `ADMIN_PASSWORD` del `.env` a través de `config/turnero.php` (compatible con `config:cache`).

## Alternativas descartadas
- **spatie/laravel-permission**: gratis, pero agrega 5 tablas y un sistema de permisos que no
  necesitamos para 3 roles fijos.

## Consecuencias
- Si más adelante hacen falta permisos finos (por ejemplo, un profesional que también administra),
  se puede migrar a un paquete. Por ahora alcanza con `hasRole()`.
