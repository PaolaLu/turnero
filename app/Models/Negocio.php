<?php

namespace App\Models;

use App\Support\ColoresDeMarca;
use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Datos del negocio dueño de esta instalación (nombre, contacto, logo y reglas de reserva).
 *
 * Hay una sola fila. Usar siempre Negocio::actual() para leerla.
 */
class Negocio extends Model
{
    /** Disco donde se guarda el logo (ver config/filesystems.php). */
    public const DISCO_LOGO = 'uploads';

    protected $table = 'negocio';

    protected $fillable = [
        'nombre', 'descripcion', 'telefono', 'email', 'direccion',
        'color', // Sprint 7, HU1
        'whatsapp', // Sprint 7, HU3
        ...self::REGLAS,
        ...self::REGLAS_SENA, // Sprint 8, HU3
        ...self::DATOS_TRANSFERENCIA, // Sprint 9, HU2
    ];

    /** Columnas de las reglas de reserva (Sprint 3, HU1). */
    public const REGLAS = [
        'intervalo_minutos', 'anticipacion_minima_horas', 'dias_maximos', 'cliente_puede_cancelar',
        'horas_para_cancelar', 'eleccion_profesional', 'confirmacion', 'turnos_futuros_maximo',
        'horas_recordatorio', // Sprint 4, HU4
        'avisos_negocio', // Sprint 4, HU5
        'reprogramaciones_cliente', // Sprint 5, HU5
        'lista_de_espera', // Sprint 8, HU2
    ];

    /** Columnas de la seña (Sprint 8, HU3). Se guardan desde "Cobro de señas", no desde las reglas. */
    public const REGLAS_SENA = [
        'sena_tipo', 'sena_porcentaje', 'sena_monto', 'sena_horas_para_pagar', 'sena_devolucion',
    ];

    /** Datos para que el cliente transfiera la seña (Sprint 9, HU2). Hace falta alias o CBU/CVU. */
    public const DATOS_TRANSFERENCIA = [
        'transferencia_alias', 'transferencia_cbu', 'transferencia_titular', 'transferencia_banco', 'transferencia_instrucciones',
    ];

    /** Tiempo para mandar la seña (Sprint 9, decisión D2). Al vencer, se avisa al admin y él decide. */
    public const OPCIONES_HORAS_PARA_PAGAR = [2 => '2 horas', 12 => '12 horas', 24 => '24 horas', 48 => '48 horas'];

    public const SENA_NINGUNA = 'ninguna';

    public const SENA_PORCENTAJE = 'porcentaje';

    public const SENA_FIJA = 'fijo';

    public const OPCIONES_SENA_TIPO = [
        self::SENA_NINGUNA => 'Sin seña: el cliente paga todo en el local',
        self::SENA_PORCENTAJE => 'Un porcentaje del precio del servicio',
        self::SENA_FIJA => 'Un monto fijo, igual para todos los servicios',
    ];

    public const OPCIONES_SENA_PORCENTAJE = [10 => '10 %', 20 => '20 %', 30 => '30 %', 50 => '50 %', 100 => '100 % (pago total)'];

    public const DEVOLVER_A_TIEMPO = 'a_tiempo';

    public const DEVOLVER_NUNCA = 'nunca';

    public const OPCIONES_DEVOLUCION = [
        self::DEVOLVER_A_TIEMPO => 'Se devuelve si cancela dentro del plazo para cancelar; si cancela tarde o no viene, queda para el negocio',
        self::DEVOLVER_NUNCA => 'No se devuelve nunca (seña no reembolsable)',
    ];

    /**
     * Valores por defecto de las reglas (los mismos que en la migración).
     * Así un negocio todavía no guardado ya tiene reglas válidas.
     */
    protected $attributes = [
        'color' => ColoresDeMarca::POR_DEFECTO, // Sprint 7, HU1
        'intervalo_minutos' => 15,
        'anticipacion_minima_horas' => 2,
        'dias_maximos' => 30,
        'cliente_puede_cancelar' => true,
        'horas_para_cancelar' => 24,
        'eleccion_profesional' => self::ELEGIR_O_CUALQUIERA,
        'confirmacion' => self::CONFIRMACION_AUTOMATICA,
        'turnos_futuros_maximo' => 3,
        'horas_recordatorio' => 24,
        'avisos_negocio' => self::AVISAR_AMBOS,
        'reprogramaciones_cliente' => 2,
        'lista_de_espera' => true, // Sprint 8, HU2
        // Sprint 8, HU3
        'sena_tipo' => self::SENA_NINGUNA,
        'sena_porcentaje' => 30,
        'sena_horas_para_pagar' => 24, // Sprint 9, HU2
        'sena_devolucion' => self::DEVOLVER_A_TIEMPO,
    ];

    /*
     * Opciones que el admin puede elegir para cada regla: valor => texto para mostrar.
     * Solo se aceptan estos valores (se validan con Rule::in).
     */
    public const OPCIONES_INTERVALO = [5 => '5 minutos', 10 => '10 minutos', 15 => '15 minutos', 20 => '20 minutos', 30 => '30 minutos', 60 => '1 hora'];

    public const OPCIONES_ANTICIPACION = [0 => 'Sin mínimo', 1 => '1 hora', 2 => '2 horas', 4 => '4 horas', 12 => '12 horas', 24 => '24 horas', 48 => '48 horas'];

    public const OPCIONES_DIAS_MAXIMOS = [7 => '7 días', 14 => '14 días', 30 => '30 días', 60 => '60 días', 90 => '90 días', 180 => '180 días'];

    public const OPCIONES_HORAS_CANCELAR = [1 => '1 hora', 2 => '2 horas', 4 => '4 horas', 12 => '12 horas', 24 => '24 horas', 48 => '48 horas', 72 => '72 horas'];

    public const OPCIONES_TURNOS_FUTUROS = [0 => 'Sin límite', 1 => '1 turno', 2 => '2 turnos', 3 => '3 turnos', 5 => '5 turnos', 10 => '10 turnos'];

    /** Recordatorio por email al cliente (Sprint 4, HU4). 0 = no mandar. */
    public const OPCIONES_RECORDATORIO = [0 => 'No mandar', 2 => '2 horas antes', 12 => '12 horas antes', 24 => '24 horas antes', 48 => '48 horas antes'];

    /** Cuántas veces el cliente puede cambiar el día u hora de cada turno (Sprint 5, HU5). */
    public const REPROGRAMACIONES_SIN_LIMITE = 255;

    public const OPCIONES_REPROGRAMACIONES = [
        0 => 'No puede (solo el negocio)',
        1 => '1 vez por turno',
        2 => '2 veces por turno',
        3 => '3 veces por turno',
        self::REPROGRAMACIONES_SIN_LIMITE => 'Sin límite',
    ];

    /** A quién del negocio se le avisa por email de turnos nuevos y cancelaciones (Sprint 4, HU5). */
    public const AVISAR_NADIE = 'nadie';

    public const AVISAR_ADMIN = 'admin';

    public const AVISAR_PROFESIONAL = 'profesional';

    public const AVISAR_AMBOS = 'ambos';

    public const OPCIONES_AVISOS_NEGOCIO = [
        self::AVISAR_AMBOS => 'Al profesional del turno y al administrador',
        self::AVISAR_PROFESIONAL => 'Solo al profesional del turno',
        self::AVISAR_ADMIN => 'Solo al administrador',
        self::AVISAR_NADIE => 'A nadie (lo ven en la Agenda)',
    ];

    /** Elección de profesional al reservar. */
    public const ELEGIR_O_CUALQUIERA = 'elegir_o_cualquiera';

    public const SOLO_ELEGIR = 'solo_elegir';

    public const SOLO_CUALQUIERA = 'solo_cualquiera';

    public const OPCIONES_ELECCION_PROFESIONAL = [
        self::ELEGIR_O_CUALQUIERA => 'El cliente elige un profesional o "Cualquiera"',
        self::SOLO_ELEGIR => 'El cliente siempre elige un profesional',
        self::SOLO_CUALQUIERA => 'Lo asigna el sistema (el cliente no elige)',
    ];

    /** Confirmación del turno. */
    public const CONFIRMACION_AUTOMATICA = 'automatica';

    public const CONFIRMACION_MANUAL = 'manual';

    public const OPCIONES_CONFIRMACION = [
        self::CONFIRMACION_AUTOMATICA => 'Automática: queda confirmado al reservar',
        self::CONFIRMACION_MANUAL => 'Manual: el admin lo aprueba desde la Agenda',
    ];

    protected function casts(): array
    {
        return [
            'intervalo_minutos' => 'integer',
            'anticipacion_minima_horas' => 'integer',
            'dias_maximos' => 'integer',
            'cliente_puede_cancelar' => 'boolean',
            'lista_de_espera' => 'boolean',
            // Sprint 8, HU3
            'sena_porcentaje' => 'integer',
            'sena_monto' => 'decimal:2',
            'sena_horas_para_pagar' => 'integer',
            'horas_para_cancelar' => 'integer',
            'turnos_futuros_maximo' => 'integer',
            'horas_recordatorio' => 'integer',
        ];
    }

    /** ¿Los turnos nuevos necesitan la aprobación del admin? */
    public function confirmacionManual(): bool
    {
        return $this->confirmacion === self::CONFIRMACION_MANUAL;
    }

    /** ¿Ya cargó a dónde transferirle la seña? Alcanza con el alias o con el CBU/CVU (Sprint 9, HU2). */
    public function tieneDatosParaTransferir(): bool
    {
        return filled($this->transferencia_alias) || filled($this->transferencia_cbu);
    }

    /** ¿Se cobra seña al reservar? Hace falta la regla y los datos para transferir (Sprint 9). */
    public function cobraSena(): bool
    {
        return $this->sena_tipo !== self::SENA_NINGUNA && $this->tieneDatosParaTransferir();
    }

    /**
     * Seña para un precio, en pesos enteros (sin centavos: así es más claro para todos).
     * Null si no se cobra seña o el servicio no tiene precio. Un monto fijo nunca pasa el precio.
     */
    public function senaPara(mixed $precio): ?int
    {
        $precio = $precio === null ? 0.0 : (float) $precio;

        if ($precio <= 0) {
            return null;
        }

        $sena = match ($this->sena_tipo) {
            self::SENA_PORCENTAJE => (int) round($precio * $this->sena_porcentaje / 100),
            self::SENA_FIJA => (int) round(min((float) $this->sena_monto, $precio)),
            default => 0,
        };

        return $sena > 0 ? $sena : null;
    }

    /** ¿Hay tope de turnos futuros por cliente? (0 = sin límite) */
    public function tieneTopeDeTurnos(): bool
    {
        return $this->turnos_futuros_maximo > 0;
    }

    /**
     * Devuelve el negocio configurado. Si todavía no se cargó, devuelve uno
     * sin guardar con el nombre de APP_NAME, para que el sitio funcione igual.
     *
     * once() hace la consulta una sola vez por pedido.
     */
    public static function actual(): self
    {
        return once(function () {
            try {
                return static::query()->first() ?? static::porDefecto();
            } catch (QueryException) {
                // Base sin migrar o caída: el sitio (y las páginas de error) siguen mostrándose.
                return static::porDefecto();
            }
        });
    }

    private static function porDefecto(): self
    {
        return new static(['nombre' => config('app.name')]);
    }

    /**
     * URL pública del logo (relativa, ej: /uploads/logos/abc.png), o null si no hay logo.
     *
     * Es relativa a propósito: así funciona igual con http o https y aunque
     * APP_URL no coincida exactamente con la dirección real del sitio.
     * El archivo está en el disco "uploads" (dentro de la carpeta pública): no hace
     * falta "php artisan storage:link" (Sprint 6, decisión 0022).
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path ? '/uploads/'.ltrim($this->logo_path, '/') : null;
    }

    /** URL pública de la foto de portada (Sprint 7, HU1), o null si no hay. */
    public function portadaUrl(): ?string
    {
        return $this->portada_path ? '/uploads/'.ltrim($this->portada_path, '/') : null;
    }

    /** Clave del color de marca, siempre válida (si la guardada no existe, la de por defecto). */
    public function colorMarca(): string
    {
        return ColoresDeMarca::existe($this->color) ? $this->color : ColoresDeMarca::POR_DEFECTO;
    }

    /** Variables CSS del color de marca, para el <head> de todas las páginas. */
    public function variablesCssMarca(): string
    {
        return ColoresDeMarca::variablesCss($this->colorMarca());
    }

    /** Color principal en #rrggbb (barra del navegador en el celular y PWA). */
    public function colorHex(): string
    {
        return ColoresDeMarca::hex($this->colorMarca());
    }

    /**
     * Link "Cómo llegar" (Sprint 7, HU2, decisión D8): abre Google Maps con la dirección.
     * Es un link común (gratis, sin clave de API ni mapa embebido). Null si no hay dirección.
     */
    public function comoLlegarUrl(): ?string
    {
        return $this->direccion
            ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->direccion)
            : null;
    }

    /**
     * Link para que un visitante le escriba al negocio por WhatsApp con un mensaje listo
     * (Sprint 7, HU3). Null si el negocio no cargó su WhatsApp.
     */
    public function whatsappUrl(): ?string
    {
        return WhatsApp::url($this->whatsapp, WhatsApp::textoConsulta($this));
    }
}
