# 0011. Profesionales como perfil vinculado a un usuario, y el admin que atiende

- **Estado:** Aceptada
- **Fecha:** 2026-11-30
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Hay que cargar a las personas que atienden. Más adelante van a ingresar para ver su agenda, así que
necesitan un usuario. Muchos negocios chicos son de una sola persona: la dueña (admin) también
atiende. La decisión 0003 dejó roles fijos con un enum.

## Decisión
- Tabla `profesionales` con `user_id` (único), descripción corta (ej: "Colorista") y `activo`. El
  nombre y el email salen del usuario.
- El admin da de alta a un profesional con nombre y email: se crea un usuario con rol
  `profesional` y una contraseña al azar, y se le manda el email **"Crear mi contraseña"**.
  - El enlace es una **URL firmada que vence a los 7 días**. Al abrirlo se marca el email como
    verificado y se redirige a la pantalla de restablecer contraseña del Sprint 1 con un token nuevo.
  - Se puede **reenviar** la invitación desde la lista.
- **"Yo también atiendo"** (lo eligió paola): el admin puede tener su propio perfil de profesional
  sin cambiar su rol.
- Un email que ya es de un cliente no se puede usar (no se cambia el rol de un cliente sin querer).
- El email del profesional **no se edita** después del alta: es su usuario para ingresar.
- **No se borran: se desactivan.** Un profesional desactivado **no puede ingresar** (se valida al
  iniciar sesión). El admin siempre puede ingresar, aunque desactive su propio perfil.
- Qué servicios hace cada uno: tabla intermedia `profesional_servicio` (muchos a muchos). En el
  formulario solo se ofrecen servicios activos; las asignaciones a servicios inactivos se conservan.

## Alternativas descartadas
- **Profesionales sin usuario** (solo un nombre): no podrían ingresar a ver su agenda.
- **Admin con dos cuentas** (una de admin y otra de profesional): incómodo y obliga a tener dos emails.
- **Usar el token de "olvidé mi contraseña" directo en el email**: vence a los 60 minutos, poco
  para una invitación. Alargarlo afectaría también a la recuperación de contraseña.

## Consecuencias
- Los turnos del Sprint 3 se van a vincular al perfil (`profesionales.id`), no al usuario.
- Una sesión ya abierta de un profesional desactivado sigue hasta que cierre sesión; si hace falta
  cortarla al instante, se agrega un middleware.
- El email de invitación se manda en el momento (sin cola). Pasa a la cola por cron en la épica de
  notificaciones.
