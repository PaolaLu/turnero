<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Revisión de la instalación (Sprint 6, HU1).
 *
 * Responde "¿está todo listo para funcionar en este servidor?" con una lista de
 * chequeos. Cada chequeo tiene un estado:
 *   - ok:    está bien.
 *   - aviso: funciona, pero conviene revisarlo (ej: emails en modo "log" en producción).
 *   - error: algo no va a andar hasta corregirlo.
 *
 * Lo usan el comando "php artisan turnero:estado" y la pantalla del admin
 * "Estado del sistema", para que el primer deploy en Hostinger se pueda verificar sin SSH.
 */
class EstadoDelSistema
{
    /** Versión mínima de PHP que pide Laravel 12. */
    public const PHP_MINIMO = '8.2.0';

    /** Extensiones de PHP que necesita el sistema. */
    public const EXTENSIONES = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'xml', 'ctype', 'curl'];

    /** Archivo (disco "local") donde el cron deja la hora de su última pasada. */
    public const ARCHIVO_LATIDO = 'latido-cron.txt';

    /** Si el cron no pasó en estos minutos, se considera que no está corriendo. */
    public const MINUTOS_SIN_LATIDO = 5;

    public const OK = 'ok';

    public const AVISO = 'aviso';

    public const ERROR = 'error';

    /**
     * Lo llama la tarea programada cada minuto (routes/console.php): deja la hora actual.
     */
    public static function registrarLatido(): void
    {
        Storage::disk('local')->put(self::ARCHIVO_LATIDO, (string) now()->timestamp);
    }

    /** Hora de la última pasada del cron, o null si nunca pasó. */
    public static function ultimoLatido(): ?Carbon
    {
        $contenido = Storage::disk('local')->get(self::ARCHIVO_LATIDO);

        return is_numeric($contenido) ? Carbon::createFromTimestamp((int) $contenido, config('app.timezone')) : null;
    }

    /**
     * Todos los chequeos, en el orden en que conviene resolverlos.
     *
     * @return list<array{nombre: string, estado: string, detalle: string, ayuda: ?string}>
     */
    public function chequeos(): array
    {
        return [
            $this->php(),
            $this->extensiones(),
            $this->procesos(),
            $this->claveDeLaApp(),
            $this->modoDepuracion(),
            $this->direccion(),
            ...$this->baseDeDatos(),
            $this->carpetasEscribibles(),
            $this->estilos(),
            $this->correo(),
            $this->cron(),
            $this->cola(),
        ];
    }

    /**
     * Lo mínimo para poder instalar (lo muestra el instalador web antes del formulario).
     *
     * @return list<array{nombre: string, estado: string, detalle: string, ayuda: ?string}>
     */
    public function requisitosDeInstalacion(): array
    {
        return [$this->php(), $this->extensiones(), $this->carpetasEscribibles(), $this->archivoEnv(), $this->estilos()];
    }

    private function archivoEnv(): array
    {
        $env = app(Instalador::class)->env();

        return $env->sePuedeEscribir()
            ? $this->chequeo('Archivo de configuración (.env)', self::OK, 'Se puede escribir.')
            : $this->chequeo('Archivo de configuración (.env)', self::ERROR, 'No se puede escribir.',
                'En el Administrador de archivos de hPanel, darle permisos 644 al archivo .env (y 755 a su carpeta).');
    }

    /** true si ningún chequeo dio error (los avisos no cuentan). */
    public function todoBien(): bool
    {
        return collect($this->chequeos())->doesntContain('estado', self::ERROR);
    }

    private function php(): array
    {
        $ok = version_compare(PHP_VERSION, self::PHP_MINIMO, '>=');

        return $this->chequeo('Versión de PHP', $ok ? self::OK : self::ERROR, PHP_VERSION,
            $ok ? null : 'Elegí PHP 8.2 o superior en hPanel > Avanzado > Configuración de PHP.');
    }

    private function extensiones(): array
    {
        $faltan = array_values(array_filter(self::EXTENSIONES, fn ($e) => ! extension_loaded($e)));

        return $faltan === []
            ? $this->chequeo('Extensiones de PHP', self::OK, 'Están todas las necesarias.')
            : $this->chequeo('Extensiones de PHP', self::ERROR, 'Faltan: '.implode(', ', $faltan).'.',
                'Activalas en hPanel > Avanzado > Configuración de PHP > Extensiones de PHP.');
    }

    /**
     * La tarea programada lanza cada comando como un proceso aparte (función proc_open).
     * Algunos hostings la desactivan; sin ella, los emails no salen.
     */
    private function procesos(): array
    {
        $desactivadas = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        $ok = function_exists('proc_open') && ! in_array('proc_open', $desactivadas, true);

        return $this->chequeo('Tareas en segundo plano (proc_open)', $ok ? self::OK : self::ERROR,
            $ok ? 'Disponible.' : 'El servidor no permite lanzar procesos.',
            $ok ? null : 'Plan B: en vez de un cron con schedule:run, crear dos cron que llamen directo a queue:work y a turnero:recordatorios (ver la guía de instalación).');
    }

    private function claveDeLaApp(): array
    {
        $ok = filled(config('app.key'));

        return $this->chequeo('Clave de la aplicación (APP_KEY)', $ok ? self::OK : self::ERROR,
            $ok ? 'Generada.' : 'Falta.',
            $ok ? null : 'Generala con el instalador o con "php artisan key:generate".');
    }

    private function modoDepuracion(): array
    {
        $produccion = app()->isProduction();
        $debug = (bool) config('app.debug');

        if ($produccion && $debug) {
            return $this->chequeo('Modo depuración (APP_DEBUG)', self::ERROR, 'Activado en producción.',
                'Poné APP_DEBUG=false en el .env: con true, ante un error se ven datos internos (contraseñas incluidas).');
        }

        return $this->chequeo('Modo depuración (APP_DEBUG)', self::OK,
            $debug ? 'Activado (normal en una compu de desarrollo).' : 'Desactivado.');
    }

    private function direccion(): array
    {
        $url = (string) config('app.url');

        if (app()->isProduction() && ! str_starts_with($url, 'https://')) {
            return $this->chequeo('Dirección del sitio (APP_URL)', self::AVISO, $url,
                'En producción tiene que empezar con https:// (activá el SSL gratis en hPanel > Seguridad > SSL). Sin https no se puede instalar como app.');
        }

        return $this->chequeo('Dirección del sitio (APP_URL)', self::OK, $url);
    }

    /** Conexión a la base y migraciones pendientes (dos chequeos). */
    private function baseDeDatos(): array
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            return [$this->chequeo('Base de datos', self::ERROR, 'No se pudo conectar.',
                'Revisá DB_DATABASE, DB_USERNAME y DB_PASSWORD en el .env (hPanel > Bases de datos > Administración).')];
        }

        $conexion = $this->chequeo('Base de datos', self::OK, 'Conectada ('.DB::connection()->getDatabaseName().').');

        $migrator = app('migrator');
        if (! $migrator->repositoryExists()) {
            return [$conexion, $this->chequeo('Tablas de la base', self::ERROR, 'La base está vacía.',
                'Falta instalar: correr "php artisan migrate --force".')];
        }

        $pendientes = app(Instalador::class)->actualizacionesPendientes();

        return [$conexion, $pendientes === 0
            ? $this->chequeo('Tablas de la base', self::OK, 'Al día.')
            : $this->chequeo('Tablas de la base', self::ERROR,
                $pendientes === 1 ? 'Hay 1 actualización pendiente.' : "Hay {$pendientes} actualizaciones pendientes.",
                'Tocá "Aplicar actualización" (abajo) o corré "php artisan migrate --force".')];
    }

    private function carpetasEscribibles(): array
    {
        $carpetas = [
            'storage' => storage_path(),
            'bootstrap/cache' => base_path('bootstrap/cache'),
            'uploads (logos)' => public_path('uploads'),
        ];

        $sinPermiso = [];
        foreach ($carpetas as $nombre => $ruta) {
            // "uploads" puede no existir todavía: se crea al subir el primer logo,
            // así que alcanza con que se pueda escribir en la carpeta que la contiene.
            $aProbar = is_dir($ruta) ? $ruta : dirname($ruta);
            if (! is_writable($aProbar)) {
                $sinPermiso[] = $nombre;
            }
        }

        return $sinPermiso === []
            ? $this->chequeo('Permisos de escritura', self::OK, 'Se puede escribir en storage, bootstrap/cache y uploads.')
            : $this->chequeo('Permisos de escritura', self::ERROR, 'Sin permiso en: '.implode(', ', $sinPermiso).'.',
                'En el Administrador de archivos de hPanel, clic derecho en la carpeta > Permisos > 755.');
    }

    private function estilos(): array
    {
        $ok = is_file(public_path('build/manifest.json'));

        return $this->chequeo('Estilos compilados (public/build)', $ok ? self::OK : self::ERROR,
            $ok ? 'Están.' : 'Faltan.',
            $ok ? null : 'Correr "npm run build" en la compu y subir la carpeta build (en el servidor no se usa Node).');
    }

    private function correo(): array
    {
        $mailer = (string) config('mail.default');
        $desde = (string) config('mail.from.address');

        if ($mailer === 'smtp') {
            return $this->chequeo('Envío de emails', self::OK, "SMTP ({$this->host()}), desde {$desde}.");
        }

        if (in_array($mailer, ['log', 'array'], true)) {
            return app()->isProduction()
                ? $this->chequeo('Envío de emails', self::AVISO, "Modo \"{$mailer}\": los emails no se envían.",
                    'Configurá la casilla del dominio (MAIL_MAILER=smtp y los datos de hPanel > Emails) en el .env.')
                : $this->chequeo('Envío de emails', self::OK, "Modo \"{$mailer}\": en local se escriben en storage/logs/laravel.log.");
        }

        return $this->chequeo('Envío de emails', self::OK, "Modo \"{$mailer}\", desde {$desde}.");
    }

    private function host(): string
    {
        return (string) config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port');
    }

    private function cron(): array
    {
        $ultimo = self::ultimoLatido();

        if ($ultimo === null) {
            return $this->chequeo('Tarea programada (cron)', self::ERROR, 'Nunca corrió.',
                'Creá el cron en hPanel > Avanzado > Tareas Cron (ver la guía de instalación). En Laragon: "php artisan schedule:run".');
        }

        $hace = $ultimo->locale('es')->diffForHumans();
        $ok = $ultimo->gte(now()->subMinutes(self::MINUTOS_SIN_LATIDO));

        return $this->chequeo('Tarea programada (cron)', $ok ? self::OK : self::ERROR,
            'Última pasada: '.$ultimo->format('d/m/Y H:i')." ({$hace}).",
            $ok ? null : 'El cron tiene que correr cada minuto. Revisá que esté creado y activo en hPanel > Avanzado > Tareas Cron.');
    }

    private function cola(): array
    {
        if (config('queue.default') !== 'database') {
            return $this->chequeo('Cola de emails', self::AVISO, 'QUEUE_CONNECTION="'.config('queue.default').'".',
                'En Hostinger usar QUEUE_CONNECTION=database (no hay Redis).');
        }

        try {
            $esperando = DB::table('jobs')->count();
            $fallidos = DB::table('failed_jobs')->count();
        } catch (Throwable) {
            return $this->chequeo('Cola de emails', self::ERROR, 'No se pudo leer la cola.', 'Revisá la base de datos (arriba).');
        }

        $detalle = "{$esperando} esperando, {$fallidos} fallidos.";

        return $fallidos > 0
            ? $this->chequeo('Cola de emails', self::AVISO, $detalle,
                'Hubo envíos que fallaron 3 veces: suele ser la contraseña de la casilla. Mirá storage/logs/laravel.log.')
            : $this->chequeo('Cola de emails', self::OK, $detalle);
    }

    private function chequeo(string $nombre, string $estado, string $detalle, ?string $ayuda = null): array
    {
        return compact('nombre', 'estado', 'detalle', 'ayuda');
    }
}
