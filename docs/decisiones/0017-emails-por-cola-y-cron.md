# 0017. Emails por cola en la base de datos, procesada por cron

- **Estado:** Aceptada
- **Fecha:** 2026-12-02
- **Decidieron:** paola (PM/dev), Claude

## Contexto
El turnero tiene que mandar emails (confirmaciones, recordatorios, avisos). Mandarlos en el mismo
pedido hace lenta la pantalla y, si el SMTP falla, la reserva daría error. Hostinger Business no
permite procesos permanentes ni Redis (ver `REGLAS_DESARROLLO.md`).

## Decisión
- Todos los emails del negocio extienden `App\Notifications\AvisoDelNegocio`: implementan
  `ShouldQueue` y van a la **cola `database`** (tabla `jobs`). 3 intentos (a 1 y 5 minutos);
  después quedan en `failed_jobs`, que se limpia a los 30 días.
- Un **único cron** de hPanel corre `php artisan schedule:run` cada minuto. El scheduler
  (`routes/console.php`) lanza `queue:work --stop-when-empty --max-time=50`, sin superponerse:
  procesa lo pendiente y termina.
- Los avisos que se disparan dentro de una transacción usan `afterCommit()`: si la transacción se
  deshace, no se manda nada.
- **Plantilla propia** (`resources/views/vendor/mail/…/message.blade.php`): logo y nombre del
  negocio arriba, dirección, teléfono y email abajo. Remitente = `MAIL_FROM_ADDRESS` con el **nombre
  del negocio**; "responder a" = email del negocio (en los avisos internos, el email del cliente).
- En local `MAIL_MAILER=log` (los emails se escriben en `storage/logs/laravel.log`); en producción
  `smtp` con la casilla del dominio que incluye el plan.
- Comando `php artisan turnero:email-prueba correo@dominio` para verificar todo el circuito.
- Los emails de verificación y de cambio de contraseña de Laravel siguen saliendo en el momento
  (el usuario los está esperando en pantalla), pero ya usan la plantilla del negocio.

## Alternativas descartadas
- **Envío inmediato (sin cola):** pantalla lenta y errores visibles si el SMTP falla.
- **Redis, Supervisor o `queue:work` permanente:** no disponibles en hosting compartido.
- **Servicios de email externos (Mailgun, SendGrid…):** el SMTP del plan es gratis; los externos
  piden tarjeta o tienen límites que después se pagan.

## Consecuencias
- Los emails salen con hasta ~1 minuto de demora (lo que tarda el próximo cron).
- Sin el cron configurado, los emails quedan esperando en `jobs` y no salen: es el primer lugar
  donde mirar si "no llegan".
- ⚠️ Falta confirmar el límite diario de envíos de la casilla de Hostinger antes de vender.
- En Laragon (Windows no tiene cron) hay que correr `php artisan schedule:run` a mano, o
  `php artisan schedule:work` en una terminal mientras se prueba.
