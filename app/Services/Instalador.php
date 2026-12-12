<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Negocio;
use App\Models\User;
use App\Support\ArchivoEnv;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Instalador web (Sprint 6, HU2).
 *
 * Deja un negocio nuevo funcionando desde el navegador, sin SSH:
 *   1. Prueba la conexión a la base que se creó en hPanel.
 *   2. Guarda en el .env la base, el nombre del negocio y la dirección del sitio.
 *   3. Crea las tablas (migraciones).
 *   4. Crea el negocio y su administrador.
 *   5. Marca el sistema como instalado (TURNERO_INSTALADO=true): /instalar ya no abre más.
 *
 * También aplica las actualizaciones de base de una versión nueva (botón del admin).
 */
class Instalador
{
    /** Resultado de estaInstalado() durante este pedido (para no preguntarle a la base cada vez). */
    private static ?bool $instalado = null;

    public function env(): ArchivoEnv
    {
        return new ArchivoEnv(app()->environmentFilePath());
    }

    /**
     * ¿Ya está instalado?
     *
     * Sí si el .env dice TURNERO_INSTALADO=true. Para instalaciones anteriores al
     * instalador (por ejemplo Laragon), también si la base ya tiene un administrador.
     */
    public static function estaInstalado(): bool
    {
        if (config('turnero.instalado')) {
            return true;
        }

        return self::$instalado ??= self::hayAdministrador();
    }

    /** Olvida lo calculado en este pedido (después de instalar, y en los tests). */
    public static function olvidar(): void
    {
        self::$instalado = null;
    }

    private static function hayAdministrador(): bool
    {
        try {
            return User::query()->where('role', Role::Admin)->exists();
        } catch (Throwable) {
            // Sin base configurada o sin tablas: no está instalado.
            return false;
        }
    }

    /**
     * Prueba la conexión con los datos de la base. Devuelve null si conecta,
     * o el motivo en español si no.
     *
     * @param  array{host: string, puerto: int|string, base: string, usuario: string, clave: ?string}  $db
     */
    public function probarConexion(array $db): ?string
    {
        try {
            $this->conectar($db);

            return null;
        } catch (Throwable $e) {
            return $this->explicarErrorDeConexion($e->getMessage());
        }
    }

    /**
     * Usa estos datos de base para el resto del pedido y abre la conexión.
     * Separado en su propio método para poder reemplazarlo en los tests (que usan SQLite).
     */
    protected function conectar(array $db): void
    {
        $conexion = config('database.default');

        config([
            "database.connections.{$conexion}.host" => $db['host'],
            "database.connections.{$conexion}.port" => (int) $db['puerto'],
            "database.connections.{$conexion}.database" => $db['base'],
            "database.connections.{$conexion}.username" => $db['usuario'],
            "database.connections.{$conexion}.password" => (string) $db['clave'],
        ]);

        DB::purge($conexion);
        DB::connection($conexion)->getPdo();
    }

    private function explicarErrorDeConexion(string $mensaje): string
    {
        return match (true) {
            str_contains($mensaje, 'Access denied') => 'El usuario o la contraseña de la base no son correctos. Revisalos en hPanel > Bases de datos > Administración (y que el usuario esté asignado a esa base).',
            str_contains($mensaje, 'Unknown database') => 'No existe una base con ese nombre. En Hostinger el nombre empieza con u123456789_ (copialo tal cual de hPanel).',
            str_contains($mensaje, 'getaddrinfo'), str_contains($mensaje, 'Connection refused'), str_contains($mensaje, 'No such file') => 'No se encontró el servidor de la base. En Hostinger el servidor es "localhost".',
            default => 'No se pudo conectar a la base: '.$mensaje,
        };
    }

    /**
     * Hace la instalación completa. Si algo falla, lanza RuntimeException con el motivo
     * en español y el sistema sigue sin instalar (se puede volver a intentar).
     *
     * @param  array{host: string, puerto: int|string, base: string, usuario: string, clave: ?string,
     *     negocio: string, url: string, admin_nombre: string, admin_email: string, admin_clave: string}  $datos
     */
    public function instalar(array $datos): User
    {
        if (self::estaInstalado()) {
            throw new RuntimeException('El sistema ya está instalado.');
        }

        $env = $this->env();
        if (! $env->sePuedeEscribir()) {
            throw new RuntimeException("No se puede escribir el archivo {$env->ruta()}. En el Administrador de archivos, darle permisos 644 (y 755 a su carpeta).");
        }

        $db = array_intersect_key($datos, array_flip(['host', 'puerto', 'base', 'usuario', 'clave']));
        if ($error = $this->probarConexion($db)) {
            throw new RuntimeException($error);
        }

        // 1. Datos al .env (la instalación sigue marcada como no terminada hasta el final).
        $env->guardar([
            'APP_NAME' => $datos['negocio'],
            'APP_URL' => rtrim($datos['url'], '/'),
            'DB_HOST' => $datos['host'],
            'DB_PORT' => (string) $datos['puerto'],
            'DB_DATABASE' => $datos['base'],
            'DB_USERNAME' => $datos['usuario'],
            'DB_PASSWORD' => (string) $datos['clave'],
            'TURNERO_INSTALADO' => false,
        ]);

        // 2. Tablas.
        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudieron crear las tablas: '.$e->getMessage());
        }

        // 3. Negocio y administrador.
        $admin = DB::transaction(function () use ($datos) {
            $negocio = Negocio::query()->firstOrNew();
            $negocio->nombre = $datos['negocio'];
            $negocio->save();

            $admin = User::query()->firstOrNew(['email' => $datos['admin_email']]);
            $admin->name = $datos['admin_nombre'];
            $admin->password = $datos['admin_clave']; // el cast "hashed" la encripta
            $admin->email_verified_at = now();
            $admin->role = Role::Admin;
            $admin->save();

            return $admin;
        });

        // 4. Listo: /instalar queda bloqueado.
        $env->guardar(['TURNERO_INSTALADO' => true]);
        config(['turnero.instalado' => true]);
        self::olvidar();
        $this->limpiarCaches();

        return $admin;
    }

    /** Cantidad de actualizaciones de base pendientes (migraciones sin correr). */
    public function actualizacionesPendientes(): int
    {
        try {
            $migrator = app('migrator');
            if (! $migrator->repositoryExists()) {
                return 0;
            }

            return count(array_diff(
                array_keys($migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()))),
                $migrator->getRepository()->getRan(),
            ));
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Aplica las actualizaciones de base de una versión nueva (botón "Aplicar actualización").
     * Devuelve cuántas se aplicaron.
     */
    public function aplicarActualizacion(): int
    {
        $pendientes = $this->actualizacionesPendientes();

        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo aplicar la actualización: '.$e->getMessage());
        }

        $this->limpiarCaches();

        return $pendientes;
    }

    /** Borra la configuración, rutas y vistas guardadas, para que tomen los cambios. */
    private function limpiarCaches(): void
    {
        foreach (['config:clear', 'route:clear', 'view:clear'] as $comando) {
            Artisan::call($comando);
        }
    }
}
