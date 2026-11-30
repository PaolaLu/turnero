# Instalación

## 1. Desarrollo local (Laragon en Windows)

Seguir el [README](../README.md): sección **"Requisitos en Laragon"** y después
**"Puesta en marcha local"**. Además:

```bash
php artisan db:seed          # crea el primer admin (ADMIN_EMAIL / ADMIN_PASSWORD del .env)
php artisan storage:link     # para que se vean los logos subidos
```

- **Emails en local:** con `MAIL_MAILER=log` no se envían; se escriben en `storage/logs/laravel.log`.
  Al copiar un enlace de verificación del log, cuidar que no queden `&amp;` (da "Invalid signature").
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

1. Subir el proyecto (incluyendo `vendor/` y `public/build/`) por el administrador de archivos o SSH.
2. Crear el `.env` a partir de `.env.example`, con:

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

MAIL_MAILER=smtp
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
php artisan storage:link             # ⚠️ si el hosting no permite symlinks, avisar: hay alternativa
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

Las colas usan el driver `database` y se van a procesar desde el scheduler con
`queue:work --stop-when-empty`, nunca como proceso permanente. Esto se configura en el sprint de
notificaciones.

### 2.5 Actualizar una instalación

1. Hacer backup de la base (phpMyAdmin > Exportar) y del `.env`.
2. Subir los archivos nuevos (sin pisar `.env` ni `storage/app/public`).
3. `php artisan migrate --force` y después `php artisan optimize:clear` y los tres `:cache` de arriba.
