<?php

namespace App\Models;

use App\Enums\Role;
use App\Notifications\AvisoAlNegocio;
use App\Notifications\TurnoActualizado;
use App\Services\ListaDeEspera;
use Carbon\CarbonImmutable;
use Database\Factories\TurnoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Un turno reservado por un cliente con un profesional para un servicio.
 *
 * Estados:
 * - pendiente: espera que el admin lo apruebe (solo con confirmación manual). Ocupa el horario.
 * - confirmado: turno dado. Ocupa el horario.
 * - cancelado: lo canceló el cliente o el negocio. Libera el horario.
 * - completado: el cliente vino y fue atendido (Sprint 8, HU1). Lo marca el admin o el profesional.
 * - ausente: el cliente no vino (Sprint 8, HU1). Suma al contador "Faltó N veces".
 * - esperando_pago: reservó y falta la seña (Sprint 8, HU4). Ocupa el horario.
 *   Desde el Sprint 9 la seña se paga por transferencia o depósito y el admin la registra a mano.
 */
class Turno extends Model
{
    /** @use HasFactory<TurnoFactory> */
    use HasFactory;

    protected $table = 'turnos';

    public const PENDIENTE = 'pendiente';

    public const CONFIRMADO = 'confirmado';

    public const CANCELADO = 'cancelado';

    /** Sprint 8, HU1: "Atendido". */
    public const COMPLETADO = 'completado';

    /** Sprint 8, HU1: "No vino". */
    public const AUSENTE = 'ausente';

    /** Estados finales que se marcan después de que el turno empezó. */
    public const ASISTENCIA = [self::COMPLETADO, self::AUSENTE];

    /** Sprint 8, HU4: falta pagar la seña. */
    public const ESPERANDO_PAGO = 'esperando_pago';

    /** Estados que ocupan el horario del profesional. */
    public const OCUPAN_HORARIO = [self::PENDIENTE, self::CONFIRMADO, self::ESPERANDO_PAGO];

    /** Turnos ya dados (con la seña pagada, si había): se pueden reprogramar y marcar. */
    public const DADOS = [self::PENDIENTE, self::CONFIRMADO];

    public const CANCELADO_POR_CLIENTE = 'cliente';

    public const CANCELADO_POR_NEGOCIO = 'negocio';

    /** Sprint 8, HU4: se canceló solo porque no pagó la seña a tiempo. */
    public const CANCELADO_POR_VENCIMIENTO = 'vencimiento';

    protected $fillable = [
        'cliente_id', 'profesional_id', 'servicio_id', 'inicio', 'fin',
        'duracion_minutos', 'precio', 'estado', 'cancelado_por', 'cancelado_at', 'recordatorio_enviado_at',
        'inicio_anterior', 'reprogramado_por', 'reprogramado_at', // Sprint 5, HU4
        'reprogramaciones_cliente', // Sprint 5, HU5
        'marcado_por', 'marcado_at', // Sprint 8, HU1
        'sena_monto', 'sena_vence_at', 'sena_pagada_at', // Sprint 8, HU4
        'sena_devuelta_at', // Sprint 8, HU5
    ];

    protected function casts(): array
    {
        return [
            'inicio' => 'immutable_datetime',
            'fin' => 'immutable_datetime',
            'cancelado_at' => 'immutable_datetime',
            'recordatorio_enviado_at' => 'immutable_datetime',
            'inicio_anterior' => 'immutable_datetime',
            'reprogramado_at' => 'immutable_datetime',
            'marcado_at' => 'immutable_datetime',
            'sena_monto' => 'decimal:2',
            'sena_vence_at' => 'immutable_datetime',
            'sena_pagada_at' => 'immutable_datetime',
            'sena_devuelta_at' => 'immutable_datetime',
            'duracion_minutos' => 'integer',
            'reprogramaciones_cliente' => 'integer',
            'precio' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    /** @return BelongsTo<Profesional, $this> */
    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Profesional::class);
    }

    /** @return BelongsTo<Servicio, $this> */
    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    /** Turnos pendientes o confirmados (los que ocupan horario). */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->whereIn('estado', self::OCUPAN_HORARIO);
    }

    /**
     * Turnos de días anteriores que siguen pendientes o confirmados: nadie marcó si el cliente
     * vino o no (Sprint 8, HU1). Se muestran en el inicio para que no queden sin marcar.
     */
    public function scopeSinMarcar(Builder $query): Builder
    {
        return $query->whereIn('estado', self::DADOS)->where('inicio', '<', now()->startOfDay());
    }

    /** Turnos que todavía no empezaron. */
    public function scopeFuturos(Builder $query): Builder
    {
        return $query->where('inicio', '>', now());
    }

    /** Turnos que se pisan con el rango [desde, hasta). */
    public function scopeSeSuperponenCon(Builder $query, \DateTimeInterface $desde, \DateTimeInterface $hasta): Builder
    {
        return $query->where('inicio', '<', $hasta)->where('fin', '>', $desde);
    }

    /** Precio guardado al reservar, como "$ 8.000". Null si el servicio no tenía precio. */
    public function precioTexto(): ?string
    {
        return Servicio::formatearPrecio($this->precio);
    }

    /** Día y hora legibles: "Lunes 7/12 a las 10:00". */
    public function cuandoTexto(): string
    {
        return self::textoDe($this->inicio);
    }

    /** Día y hora que tenía antes de reprogramarse (null si nunca se reprogramó). Sprint 5, HU4. */
    public function cuandoAnteriorTexto(): ?string
    {
        return $this->inicio_anterior ? self::textoDe($this->inicio_anterior) : null;
    }

    /** ¿Se puede reprogramar? Tiene que estar pendiente o confirmado (no esperando pago) y no haber empezado. */
    public function sePuedeReprogramar(): bool
    {
        return in_array($this->estado, self::DADOS, true) && $this->inicio->gt(now());
    }

    private static function textoDe(\DateTimeInterface $momento): string
    {
        $momento = CarbonImmutable::instance($momento);

        return HorarioAtencion::DIAS[$momento->dayOfWeekIso].' '.$momento->format('j/n').' a las '.$momento->format('H:i');
    }

    /**
     * ¿El cliente puede cancelar este turno él mismo? (regla "Cancelación por el cliente")
     * Tiene que estar activo, la regla lo tiene que permitir y faltar más que el plazo.
     */
    public function clientePuedeCancelar(Negocio $negocio): bool
    {
        // Sprint 8, HU4: si todavía no pagó la seña, puede desistir siempre.
        if ($this->esperandoPago()) {
            return true;
        }

        return in_array($this->estado, self::DADOS, true)
            && $negocio->cliente_puede_cancelar
            && $this->inicio->gt(now()->addHours($negocio->horas_para_cancelar));
    }

    /**
     * Cuántos cambios de día u hora le quedan al cliente para este turno (Sprint 5, HU5).
     * null = sin límite.
     */
    public function cambiosQueLeQuedan(Negocio $negocio): ?int
    {
        if ($negocio->reprogramaciones_cliente === Negocio::REPROGRAMACIONES_SIN_LIMITE) {
            return null;
        }

        return max(0, $negocio->reprogramaciones_cliente - $this->reprogramaciones_cliente);
    }

    /**
     * ¿El cliente puede cambiar él mismo el día u hora? (regla "Reprogramación por el cliente")
     * Mismo plazo que para cancelar y le tienen que quedar cambios.
     */
    public function clientePuedeReprogramar(Negocio $negocio): bool
    {
        return $this->sePuedeReprogramar()
            && $this->inicio->gt(now()->addHours($negocio->horas_para_cancelar))
            && $this->cambiosQueLeQuedan($negocio) !== 0;
    }

    /** El admin aprueba un turno pendiente (confirmación manual). Avisa al cliente por email. */
    public function aprobar(): void
    {
        $this->update(['estado' => self::CONFIRMADO]);
        $this->avisarAlCliente(TurnoActualizado::APROBADO);
    }

    /**
     * Cancela el turno y libera el horario. $por: cliente o negocio.
     * Avisa al cliente por email: si el negocio cancela un pendiente, es un "rechazo".
     */
    public function cancelar(string $por): void
    {
        $eraPendiente = $this->estaPendiente();
        $esperabaPago = $this->esperandoPago(); // Sprint 8, HU4: el negocio todavía no se había enterado

        $this->update([
            'estado' => self::CANCELADO,
            'cancelado_por' => $por,
            'cancelado_at' => now(),
        ]);

        if ($por === self::CANCELADO_POR_CLIENTE && ! $esperabaPago) {
            $this->avisarAlNegocio(AvisoAlNegocio::CANCELADO_POR_CLIENTE);
        }

        // Sprint 8, HU2: el horario quedó libre, avisar a la lista de espera de ese día.
        app(ListaDeEspera::class)->avisarLugarLiberado($this->inicio);

        $this->avisarAlCliente(match (true) {
            $por === self::CANCELADO_POR_VENCIMIENTO => TurnoActualizado::SENA_VENCIDA, // Sprint 8, HU4
            $por === self::CANCELADO_POR_CLIENTE => TurnoActualizado::CANCELADO_POR_CLIENTE,
            $eraPendiente => TurnoActualizado::RECHAZADO,
            default => TurnoActualizado::CANCELADO_POR_NEGOCIO,
        });
    }

    /** Manda (por la cola) el email al cliente con el cambio del turno (Sprint 4, HU3). */
    public function avisarAlCliente(string $tipo): void
    {
        $this->cliente->notify(new TurnoActualizado($this, $tipo));
    }

    /** Manda (por la cola) el aviso al admin y/o al profesional según la regla del negocio (Sprint 4, HU5). */
    public function avisarAlNegocio(string $tipo): void
    {
        $destinatarios = $this->destinatariosDelNegocio();

        if ($destinatarios->isNotEmpty()) {
            Notification::send($destinatarios, new AvisoAlNegocio($this, $tipo));
        }
    }

    /**
     * Quiénes del negocio reciben los avisos de este turno, según la regla "Avisos por email al negocio".
     * Sin repetir (el admin puede ser también el profesional) y sin usuarios que no pueden ingresar.
     *
     * @return Collection<int, User>
     */
    public function destinatariosDelNegocio(): Collection
    {
        $regla = Negocio::actual()->avisos_negocio;
        $usuarios = collect();

        if (in_array($regla, [Negocio::AVISAR_PROFESIONAL, Negocio::AVISAR_AMBOS], true)) {
            $usuarios->push($this->profesional->user);
        }
        if (in_array($regla, [Negocio::AVISAR_ADMIN, Negocio::AVISAR_AMBOS], true)) {
            $usuarios = $usuarios->merge(User::where('role', Role::Admin)->get());
        }

        return $usuarios->filter(fn (?User $u) => $u && $u->puedeIngresar())->unique('id')->values();
    }

    /**
     * ¿Se puede marcar "Atendido" o "No vino"? (Sprint 8, HU1, decisión D9)
     * - Un turno pendiente o confirmado, desde que empieza (sin límite: también los de días anteriores).
     * - Uno ya marcado se puede corregir solo el mismo día en que se marcó.
     * Quién puede (admin o su profesional) lo controla la Agenda.
     */
    public function sePuedeMarcarAsistencia(): bool
    {
        if (in_array($this->estado, self::DADOS, true)) {
            return $this->inicio->lte(now());
        }

        return $this->tieneAsistenciaMarcada() && $this->marcado_at?->isToday();
    }

    /**
     * Marca el turno como "Atendido" (completado) o "No vino" (ausente). No manda emails.
     *
     * @throws \InvalidArgumentException si el estado no es completado ni ausente.
     */
    public function marcarAsistencia(string $estado, User $por): void
    {
        if (! in_array($estado, self::ASISTENCIA, true)) {
            throw new \InvalidArgumentException("Estado de asistencia inválido: {$estado}");
        }

        $this->update([
            'estado' => $estado,
            'marcado_por' => $por->id,
            'marcado_at' => now(),
        ]);
    }

    /**
     * Cuántas veces no vino cada cliente (Sprint 8, HU1, decisión D10): [cliente_id => faltas].
     * Solo trae a los que faltaron al menos una vez.
     *
     * @param  iterable<int>  $clienteIds
     * @return array<int, int>
     */
    public static function faltasPorCliente(iterable $clienteIds): array
    {
        $ids = collect($clienteIds)->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        return self::query()
            ->where('estado', self::AUSENTE)
            ->whereIn('cliente_id', $ids)
            ->selectRaw('cliente_id, count(*) as faltas')
            ->groupBy('cliente_id')
            ->pluck('faltas', 'cliente_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    public function tieneAsistenciaMarcada(): bool
    {
        return in_array($this->estado, self::ASISTENCIA, true);
    }

    public function estaCompletado(): bool
    {
        return $this->estado === self::COMPLETADO;
    }

    public function estaAusente(): bool
    {
        return $this->estado === self::AUSENTE;
    }

    /** Sprint 8, HU4: reservó y falta pagar la seña. */
    public function esperandoPago(): bool
    {
        return $this->estado === self::ESPERANDO_PAGO;
    }

    /** ¿Tiene la seña pagada? */
    public function senaPagada(): bool
    {
        return $this->sena_pagada_at !== null;
    }

    public function senaDevuelta(): bool
    {
        return $this->sena_devuelta_at !== null;
    }

    /**
     * ¿Hay que devolverle la seña al cliente? (Sprint 8, HU5, decisión D5)
     * Solo turnos cancelados con la seña pagada y todavía no devuelta:
     * - si canceló el negocio (o el pago llegó tarde, cuando el turno ya se había liberado): siempre;
     * - si canceló el cliente a tiempo: según la regla "Si el cliente cancela".
     * Si cancela tarde o no vino, la seña queda para el negocio.
     */
    public function senaADevolver(Negocio $negocio): bool
    {
        if (! $this->estaCancelado() || ! $this->senaPagada() || $this->senaDevuelta()) {
            return false;
        }

        if ($this->cancelado_por !== self::CANCELADO_POR_CLIENTE) {
            return true;
        }

        return $negocio->sena_devolucion === Negocio::DEVOLVER_A_TIEMPO
            && $this->cancelado_at !== null
            && $this->cancelado_at->lte($this->inicio->subHours($negocio->horas_para_cancelar));
    }

    /**
     * Anota que el negocio devolvió la seña (Sprint 9: la devolución se hace por fuera del sistema)
     * y le avisa al cliente por email. Devuelve false si no correspondía (sin seña, ya devuelta o activo).
     */
    public function marcarSenaDevuelta(): bool
    {
        if (! $this->senaPagada() || $this->senaDevuelta() || ! $this->estaCancelado()) {
            return false;
        }

        $this->update(['sena_devuelta_at' => now()]);
        $this->avisarAlCliente(TurnoActualizado::SENA_DEVUELTA);

        return true;
    }

    /** Señas pagadas de turnos cancelados, todavía sin devolver (el filtro fino lo hace senaADevolver). */
    public function scopeConSenaSinDevolver(Builder $query): Builder
    {
        return $query->where('estado', self::CANCELADO)->whereNotNull('sena_pagada_at')->whereNull('sena_devuelta_at');
    }

    /** "$ 2.400" o null si el turno no tiene seña. */
    public function senaTexto(): ?string
    {
        return $this->sena_monto !== null ? Servicio::formatearPrecio($this->sena_monto) : null;
    }

    /** Lo que queda por pagar en el local: "$ 5.600", o null si no hay seña pagada o precio. */
    public function restoTexto(): ?string
    {
        if (! $this->senaPagada() || $this->precio === null) {
            return null;
        }

        return Servicio::formatearPrecio(max(0, (float) $this->precio - (float) $this->sena_monto));
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::PENDIENTE;
    }

    public function estaConfirmado(): bool
    {
        return $this->estado === self::CONFIRMADO;
    }

    public function estaCancelado(): bool
    {
        return $this->estado === self::CANCELADO;
    }
}
