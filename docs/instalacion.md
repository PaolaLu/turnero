# Instalación

## 1. Desarrollo local (Laragon en Windows)

Seguir el [README](../README.md): sección **"Requisitos en Laragon"** y después
**"Puesta en marcha local"**. Además:

```bash
php artisan db:seed          # crea el primer admin (ADMIN_EMAIL / ADMIN_PASSWORD del .env)
```

- **Logos:** se guardan en `public/uploads` (no hace falta `storage:link`, ver Sprint 6).
- **Revisar la instalación:** `php artisan turnero:estado`, o en el sitio, como admin,
  menú del usuario > **Estado del sistema**.
- **Emails en local:** con `MAIL_MAILER=log` no se envían; se escriben en `storage/logs/laravel.log`
  (ver la sección 3). Al copiar un enlace de verificación del log, cuidar que no queden `&amp;`
  (da "Invalid signature").
- **Tareas programadas en local:** Windows no tiene cron. Los emails de turnos quedan en la tabla
  `jobs` hasta que se corre `php artisan schedule:run` (una pasada) o `php artisan schedule:work`
  (queda corriendo en esa terminal, cerrarla con Ctrl+C al terminar de probar).
- **Probar la PWA:** activar SSL en Laragon (*Menú > Apache > SSL > Enabled*, después *Reload*),
  usar `APP_URL=https://turnero.test` y correr `php artisan config:clear`.

## 2. Producción (Hostinger Business, hosting compartido)

> Guía inicial. Se valida y completa en el primer deploy real (sprint de instalación/venta).
> Los puntos marcados con ⚠️ hay que confirmarlos en hPanel.

### 2.1 Preparar en la compu (Laragon)

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build                # genera public/build (en el servidor no se usa Node)
```

### 2.2 En hPanel

1. **PHP 8.2 o superior** para el dominio. PHP 8.3 se activa por SSH (ver `REGLAS_DESARROLLO.md`).
2. **Base de datos MySQL**: crear base y usuario, y anotar nombre, usuario y contraseña.
3. **SSL** gratis activado para el dominio (necesario para instalar la PWA).
4. ⚠️ **Carpeta pública**: el sitio tiene que servir la carpeta `public/` del proyecto. En hosting
   compartido se suele subir el proyecto fuera de `public_html` y apuntar el dominio a `public/`,
   o usar un `.htaccess` que redirija a `public/`.

### 2.3 Subir y configurar

> **Recomendado (Sprint 6): instalador web.** Después de subir los archivos, abrir el sitio en el
> navegador: si no hay `.env`, el sistema lo crea solo (desde `.env.produccion.example`, con una
> clave nueva) y lleva a **/instalar**. Ahí se cargan la base de datos, el nombre del negocio, la
> dirección y la cuenta del admin; crea las tablas y se bloquea solo. Sin SSH. La guía click a
> click completa llega en el paso 4 del Sprint 6. Lo de abajo es la forma manual, por SSH.

1. Subir el proyecto (incluyendo `vendor/` y `public/build/`) por el administrador de archivos o SSH.
2. Crear el `.env` a partir de `.env.produccion.example` (ya trae los valores de producción
   comentados; completar lo marcado con `<-- COMPLETAR`). Resumen:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://dominio-del-negocio.com
APP_NAME="Nombre del negocio"

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

ADMIN_NAME="Nombre del dueño"
ADMIN_EMAIL=dueno@negocio.com
ADMIN_PASSWORD=una-contraseña-segura   # obligatoria en producción

MAIL_MAILER=smtp                       # ver la sección 3 (emails)
MAIL_HOST=smtp.hostinger.com           # ⚠️ confirmar en hPanel > Emails
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=turnos@negocio.com
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=turnos@negocio.com
```

3. Por SSH, en la carpeta del proyecto:

```bash
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force          # crea el admin
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

4. Borrar `ADMIN_PASSWORD` del `.env` después de entrar por primera vez y cambiar la contraseña
   desde el perfil.

### 2.4 Cron (una sola tarea en hPanel)

Laravel necesita un único cron que dispare el *scheduler* cada minuto:

```
* * * * * cd /home/USUARIO/domains/DOMINIO/turnero && php artisan schedule:run >> /dev/null 2>&1
```

Click a click: ⚠️ **hPanel > Avanzado > Tareas Cron** → tipo **PHP** o **Personalizado** →
pegar el comando de arriba → frecuencia **cada minuto** → **Guardar**. Reemplazar `USUARIO` y
`DOMINIO` por los reales (se ven en el administrador de archivos). ⚠️ Si `php` no se encuentra,
usar la ruta completa que muestra hPanel (por ejemplo `/usr/bin/php`).

Ese cron hace dos cosas (están en `routes/console.php`):

| Tarea | Cada cuánto | Qué hace |
| --- | --- | --- |
| `queue:work --stop-when-empty` | 1 minuto | Manda los emails que están esperando en la tabla `jobs` y termina |
| `turnero:recordatorios` | 15 minutos | Pone en la cola los recordatorios de los turnos que se acercan |
| `queue:prune-failed` | 1 vez por día | Borra los envíos fallidos de hace más de 30 días |

Nunca queda un proceso corriendo: cada pasada termina sola (ver
[decisión 0017](decisiones/0017-emails-por-cola-y-cron.md)).

**Comprobar que anda**, por SSH:

```bash
php artisan schedule:list                       # tiene que listar las 3 tareas
php artisan turnero:email-prueba tu@email.com   # pone un email de prueba en la cola
```

O desde el sitio: como admin, menú del usuario > **Estado del sistema** > **Mandarme un email de
prueba**. Esa pantalla también muestra la hora de la última pasada del cron.

Esperar uno o dos minutos y revisar la casilla (y la carpeta de spam). Si no llega, mirar en
phpMyAdmin la tabla `jobs`: si el email sigue ahí, el cron no está corriendo; si está en
`failed_jobs`, el problema es el SMTP (la columna `exception` dice por qué).

### 2.5 Actualizar una instalación

1. Hacer backup de la base (phpMyAdmin > Exportar) y del `.env`.
2. Subir los archivos nuevos (sin pisar `.env` ni la carpeta `uploads` con los logos).
3. Entrar como admin a **Estado del sistema** y tocar **Aplicar actualización** (o, por SSH,
   `php artisan migrate --force` y `php artisan optimize:clear`).

## 3. Emails: `log` en la compu, `smtp` en el hosting

El turnero **arma** los emails siempre igual. Lo que cambia es **qué hace con ellos**, y eso lo
decide `MAIL_MAILER` en el `.env`:

| | `MAIL_MAILER=log` (Laragon) | `MAIL_MAILER=smtp` (Hostinger) |
| --- | --- | --- |
| ¿Sale el email? | **No.** Nadie recibe nada | **Sí**, llega a la casilla del destinatario |
| ¿Dónde se ve? | Al final de `storage/logs/laravel.log`, como texto | En la bandeja de entrada del cliente o del negocio |
| ¿Para qué sirve? | Probar sin mandarle emails a gente real ni configurar nada | El uso real del negocio |
| ¿Qué hace falta? | Nada | Una casilla de correo del dominio, con su contraseña |

En los dos casos los emails pasan por la cola: primero esperan en la tabla `jobs` y salen cuando
corre la tarea programada (a mano en Laragon, por cron en Hostinger).

### 3.1 Configurar el SMTP de Hostinger (incluido en el plan, sin costo)

1. **hPanel > Emails > Cuentas de correo** → **Crear cuenta de correo**, por ejemplo
   `turnos@dominio-del-negocio.com`, con una contraseña segura.
2. ⚠️ En **hPanel > Emails > Configuración de clientes de correo** confirmar el servidor SMTP y el
   puerto (normalmente `smtp.hostinger.com`, puerto `465`, SSL).
3. En el `.env` del servidor:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=turnos@dominio-del-negocio.com
MAIL_PASSWORD=la-contraseña-de-esa-casilla
MAIL_FROM_ADDRESS=turnos@dominio-del-negocio.com
```

4. `php artisan config:cache` y probar con `php artisan turnero:email-prueba tu@email.com`.

- El **nombre del remitente** es el nombre cargado en **Mi negocio** (no `MAIL_FROM_NAME`).
- Si en **Mi negocio** hay un email, las respuestas de los clientes van ahí.
- `MAIL_FROM_ADDRESS` tiene que ser la misma casilla que `MAIL_USERNAME`: si no, el servidor puede
  rechazar el envío o mandarlo a spam.
- ⚠️ Confirmar el límite diario de envíos del plan antes de vender (cada turno genera entre 2 y 4
  emails: confirmación, recordatorio y avisos al negocio).
