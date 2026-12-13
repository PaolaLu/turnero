<?php

namespace App\Livewire;

use App\Exceptions\MercadoPagoError;
use App\Exceptions\ReservaRechazada;
use App\Models\Bloqueo;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Turno;
use App\Services\Disponibilidad;
use App\Services\GrillaDeAgenda;
use App\Services\ListaDeEspera;
use App\Services\PagoDeSena;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Agenda de turnos por día (Sprint 3, HU5).
 *
 * - Admin: ve los turnos de todos, filtra por profesional, cancela cualquier turno
 *   y aprueba o rechaza los pendientes (confirmación manual).
 * - Profesional: ve solo sus turnos. Desde el Sprint 8 marca "Atendido" o "No vino" en los suyos.
 *
 * Sprint 8, HU1: desde que empieza un turno aparecen "Atendido" y "No vino", y junto al
 * cliente se ve cuántas veces faltó.
 *
 * Sprint 7, HU5: dos vistas, "Lista" (tarjetas, la de siempre) y "Columnas" (una columna
 * por profesional y una fila por horario). En la compu arranca en Columnas (lo decide el
 * navegador según el ancho de la pantalla); en el celular, en Lista.
 */
class Agenda extends Component
{
    /** Día que se muestra, "Y-m-d" (queda en la URL para poder recargar o compartir). */
    #[Url(as: 'dia')]
    public string $fecha = '';

    /** Filtro del admin: id del profesional o "" para todos. */
    #[Url(as: 'profesional')]
    public string $profesionalId = '';

    public ?string $aviso = null;

    /** Vista elegida: "lista" o "columnas" (Sprint 7, HU5). Queda en la URL. */
    public const LISTA = 'lista';

    public const COLUMNAS = 'columnas';

    #[Url(as: 'vista')]
    public string $vista = self::LISTA;

    /** Turno tocado en la vista Columnas: se muestra su tarjeta con las acciones debajo de la grilla. */
    public ?int $seleccionadoId = null;

    /*
     * Reprogramar (Sprint 5, HU4, solo admin): el panel se abre debajo del turno.
     * Se elige profesional, día y hora entre los horarios libres, como al reservar.
     */
    public ?int $reprogramandoId = null;

    public string $nuevoProfesionalId = '';

    public string $nuevaFecha = '';

    public string $nuevaHora = '';

    public ?string $errorReprogramar = null;

    public function mount(): void
    {
        // Si el día de la URL no es una fecha válida, se muestra hoy.
        try {
            $this->fecha = $this->fecha !== '' ? CarbonImmutable::createFromFormat('!Y-m-d', $this->fecha)->toDateString() : '';
        } catch (\Throwable) {
            $this->fecha = '';
        }

        $this->fecha = $this->fecha ?: CarbonImmutable::today()->toDateString();

        if (! in_array($this->vista, [self::LISTA, self::COLUMNAS], true)) {
            $this->vista = self::LISTA;
        }
    }

    /** Botones "Lista" / "Columnas" (Sprint 7, HU5). */
    public function cambiarVista(string $vista): void
    {
        $this->vista = $vista === self::COLUMNAS ? self::COLUMNAS : self::LISTA;
        $this->seleccionadoId = null;
    }

    /** Tocar un turno en la grilla: muestra (o esconde, si ya estaba) su tarjeta con las acciones. */
    public function seleccionar(int $id): void
    {
        $this->seleccionadoId = $this->seleccionadoId === $id ? null : $id;
    }

    public function diaAnterior(): void
    {
        $this->moverDias(-1);
    }

    public function diaSiguiente(): void
    {
        $this->moverDias(1);
    }

    public function hoy(): void
    {
        $this->fecha = CarbonImmutable::today()->toDateString();
        $this->aviso = null;
        $this->cerrarReprogramar();
    }

    /** Ir a un día puntual (desde los pendientes o el selector de fecha). */
    public function irA(string $fecha): void
    {
        try {
            $this->fecha = CarbonImmutable::createFromFormat('!Y-m-d', $fecha)->toDateString();
            $this->aviso = null;
            $this->cerrarReprogramar();
        } catch (\Throwable) {
            // Fecha inválida: se queda en el día actual.
        }
    }

    public function aprobar(int $id): void
    {
        $turno = $this->turnoDelAdmin($id);

        if ($turno?->estaPendiente()) {
            $turno->aprobar();
            $this->aviso = 'Turno aprobado.';
        }
    }

    public function rechazar(int $id): void
    {
        $turno = $this->turnoDelAdmin($id);

        if ($turno?->estaPendiente()) {
            $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
            $this->aviso = 'Turno rechazado. El horario quedó libre.';
        }
    }

    /** El admin cancela cualquier turno activo, sin plazo. */
    public function cancelar(int $id): void
    {
        $turno = $this->turnoDelAdmin($id);

        // Solo los activos: uno cancelado, atendido o ausente ya no se cancela.
        if ($turno && in_array($turno->estado, Turno::OCUPAN_HORARIO, true)) {
            $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
            $this->aviso = 'Turno cancelado. El horario quedó libre.';
        }
    }

    /** Botón "Devolver seña" (Sprint 8, HU5, solo admin): devuelve el pago completo por Mercado Pago. */
    public function devolverSena(int $id, PagoDeSena $pagos): void
    {
        $turno = $this->turnoDelAdmin($id);

        if (! $turno?->senaPagada() || $turno->senaDevuelta() || ! $turno->estaCancelado()) {
            return;
        }

        try {
            $pagos->devolver($turno);
        } catch (MercadoPagoError $e) {
            $this->aviso = 'No se pudo devolver la seña: '.$e->getMessage();

            return;
        }

        $this->aviso = 'Listo: le devolvimos a '.$turno->cliente->name.' la seña de '.$turno->senaTexto().' y le avisamos por email.';
    }

    /** Botón "Atendido" (Sprint 8, HU1): admin en cualquier turno, profesional en los suyos. */
    public function marcarAtendido(int $id): void
    {
        $this->marcar($id, Turno::COMPLETADO);
    }

    /** Botón "No vino" (Sprint 8, HU1). */
    public function marcarNoVino(int $id): void
    {
        $this->marcar($id, Turno::AUSENTE);
    }

    private function marcar(int $id, string $estado): void
    {
        $turno = $this->turnoQuePuedeMarcar($id);

        if (! $turno?->sePuedeMarcarAsistencia() || $turno->estado === $estado) {
            return;
        }

        $turno->marcarAsistencia($estado, auth()->user());
        $this->aviso = $estado === Turno::COMPLETADO
            ? "Listo: {$turno->cliente->name} quedó como atendido."
            : "Listo: {$turno->cliente->name} quedó como que no vino.";
    }

    public function abrirReprogramar(int $id): void
    {
        $turno = $this->turnoDelAdmin($id);

        if (! $turno?->sePuedeReprogramar()) {
            return;
        }

        $this->reprogramandoId = $turno->id;
        $this->nuevoProfesionalId = (string) $turno->profesional_id;
        $this->nuevaFecha = $turno->inicio->toDateString();
        $this->nuevaHora = '';
        $this->errorReprogramar = null;
        $this->aviso = null;
    }

    public function cerrarReprogramar(): void
    {
        $this->reset('reprogramandoId', 'nuevoProfesionalId', 'nuevaFecha', 'nuevaHora', 'errorReprogramar');
    }

    /** Al cambiar profesional o día, la hora elegida deja de valer. */
    public function updatedNuevoProfesionalId(): void
    {
        $this->nuevaHora = '';
    }

    public function updatedNuevaFecha(): void
    {
        $this->nuevaHora = '';
    }

    public function elegirHora(string $hora): void
    {
        $this->nuevaHora = $hora;
        $this->errorReprogramar = null;
    }

    public function confirmarReprogramar(ReservaDeTurnos $reservas): void
    {
        $turno = $this->reprogramandoId ? $this->turnoDelAdmin($this->reprogramandoId) : null;
        $profesional = Profesional::find((int) $this->nuevoProfesionalId);

        if (! $turno || ! $profesional || $this->nuevaHora === '') {
            $this->errorReprogramar = 'Elegí profesional, día y hora.';

            return;
        }

        try {
            $inicio = CarbonImmutable::createFromFormat('!Y-m-d H:i', $this->nuevaFecha.' '.$this->nuevaHora);
            $turno = $reservas->reprogramar($turno, $profesional, $inicio, Turno::CANCELADO_POR_NEGOCIO);
        } catch (ReservaRechazada $e) {
            $this->errorReprogramar = $e->getMessage();
            $this->nuevaHora = '';

            return;
        } catch (\Throwable) {
            $this->errorReprogramar = 'Fecha u hora inválida.';

            return;
        }

        $this->cerrarReprogramar();
        $this->aviso = 'Turno de '.$turno->cliente->name.' reprogramado para el '.$turno->cuandoTexto()
            .'. Le avisamos por email.';
    }

    /**
     * Datos del panel Reprogramar: profesionales que hacen el servicio y horarios libres
     * del día elegido (sin contar el propio turno).
     */
    private function datosReprogramar(): ?array
    {
        $turno = $this->reprogramandoId ? Turno::with('servicio')->find($this->reprogramandoId) : null;

        if (! $turno) {
            return null;
        }

        $servicio = app(ReservaDeTurnos::class)->servicioConDuracionDe($turno);
        $disponibilidad = (new Disponibilidad)->sinContar($turno);
        $profesionales = $disponibilidad->profesionalesPara($servicio);
        $profesional = $profesionales->firstWhere('id', (int) $this->nuevoProfesionalId);

        try {
            $fecha = CarbonImmutable::createFromFormat('!Y-m-d', $this->nuevaFecha);
        } catch (\Throwable) {
            $fecha = null;
        }

        $horas = $profesional && $fecha
            ? $disponibilidad->horariosLibres($servicio, $profesional, $fecha)
                // No ofrecer el mismo horario que ya tiene con el mismo profesional.
                ->reject(fn ($h) => $profesional->id === $turno->profesional_id && $h->equalTo($turno->inicio))
                ->map->format('H:i')->values()
            : collect();

        return [
            'turno' => $turno,
            'profesionales' => $profesionales,
            'horas' => $horas,
            'primerDia' => $disponibilidad->primerDia()->toDateString(),
            'ultimoDia' => $disponibilidad->ultimoDia()->toDateString(),
        ];
    }

    public function render()
    {
        $dia = CarbonImmutable::parse($this->fecha);
        $esAdmin = $this->esAdmin();

        $turnos = $this->visibles()
            ->with('cliente', 'profesional.user', 'servicio')
            ->whereBetween('inicio', [$dia->startOfDay(), $dia->endOfDay()])
            ->orderBy('inicio')
            ->get();

        // Pendientes de aprobar (de cualquier día futuro), para que el admin no se los pierda.
        $pendientes = $esAdmin
            ? Turno::with('cliente', 'profesional.user', 'servicio')
                ->where('estado', Turno::PENDIENTE)->where('inicio', '>', now())->orderBy('inicio')->get()
            : collect();

        $bloqueos = $this->bloqueosDelDia($dia);
        $grilla = $this->vista === self::COLUMNAS
            ? (new GrillaDeAgenda)->armar($dia, $this->columnas($turnos), $turnos, $bloqueos)
            : null;

        return view('livewire.agenda', [
            'dia' => $dia,
            'bloqueos' => $bloqueos,
            'grilla' => $grilla,
            // El turno tocado, solo si sigue siendo de este día y visible para el usuario.
            'seleccionado' => $grilla && $this->seleccionadoId ? $turnos->firstWhere('id', $this->seleccionadoId) : null,
            'cancelados' => $turnos->filter->estaCancelado()->count(),
            'reprogramar' => $esAdmin ? $this->datosReprogramar() : null,
            'esHoy' => $dia->isToday(),
            'esAdmin' => $esAdmin,
            'miProfesionalId' => auth()->user()->profesional?->id,
            // Cuántas veces faltó cada cliente del día (Sprint 8, HU1, D10).
            'faltas' => Turno::faltasPorCliente($turnos->pluck('cliente_id')),
            // Lista de espera de ese día (Sprint 8, HU2): el admin la de todos (o la del filtro), el profesional la suya.
            'esperas' => app(ListaDeEspera::class)->delDia($dia, $esAdmin
                ? ($this->profesionalId !== '' ? (int) $this->profesionalId : null)
                : (auth()->user()->profesional?->id ?? 0)),
            'turnos' => $turnos,
            'pendientes' => $pendientes,
            // Sprint 8, HU5: señas que corresponde devolver (de cualquier día), solo para el admin.
            'senasADevolver' => $esAdmin
                ? Turno::conSenaSinDevolver()->with('cliente', 'servicio', 'profesional.user')->orderBy('inicio')->get()
                    ->filter(fn (Turno $t) => $t->senaADevolver(Negocio::actual()))->values()
                : collect(),
            'profesionales' => $esAdmin ? Profesional::with('user')->orderBy('id')->get() : collect(),
            'negocio' => Negocio::actual(),
        ]);
    }

    /**
     * Cierres del negocio y ausencias de ese día (Sprint 5), para avisarlo arriba de los turnos.
     * El admin ve las de todos (o las del profesional filtrado); el profesional, el negocio y las suyas.
     */
    private function bloqueosDelDia(CarbonImmutable $dia)
    {
        $profesionalId = $this->esAdmin()
            ? ($this->profesionalId !== '' ? (int) $this->profesionalId : null)
            : (auth()->user()->profesional?->id ?? 0);

        return Bloqueo::query()
            ->entreDias($dia, $dia)
            ->when($profesionalId !== null, fn ($q) => $q->where(fn ($q) => $q->whereNull('profesional_id')->orWhere('profesional_id', $profesionalId)))
            ->with('profesional.user')
            ->orderByRaw('profesional_id is not null')
            ->ordenados()
            ->get();
    }

    /**
     * Columnas de la vista Columnas: el admin ve a todos los profesionales activos (o al filtrado),
     * más cualquiera que tenga turnos ese día aunque ya no esté activo; el profesional, solo a sí mismo.
     */
    private function columnas($turnos)
    {
        if (! $this->esAdmin()) {
            $propio = auth()->user()->profesional;

            return $propio ? collect([$propio->load('user')]) : collect();
        }

        $conTurnos = $turnos->pluck('profesional_id')->unique();

        return Profesional::with('user')
            ->when($this->profesionalId !== '',
                fn ($q) => $q->whereKey((int) $this->profesionalId),
                fn ($q) => $q->where(fn ($q) => $q->where('activo', true)->orWhereIn('id', $conTurnos)))
            ->get()
            ->sortBy(fn (Profesional $p) => mb_strtolower($p->nombre()))
            ->values();
    }

    private function esAdmin(): bool
    {
        return auth()->user()->isAdmin();
    }

    /** Turnos que puede ver el usuario: el admin todos (o los del filtro), el profesional solo los suyos. */
    private function visibles(): Builder
    {
        $query = Turno::query();

        if ($this->esAdmin()) {
            return $this->profesionalId !== '' ? $query->where('profesional_id', (int) $this->profesionalId) : $query;
        }

        // Profesional: solo los suyos (si no tiene perfil, ninguno).
        return $query->where('profesional_id', auth()->user()->profesional?->id ?? 0);
    }

    /** Solo el admin cambia turnos; para cualquier otro devuelve null. */
    private function turnoDelAdmin(int $id): ?Turno
    {
        return $this->esAdmin() ? Turno::find($id) : null;
    }

    /**
     * Turno que el usuario puede marcar como atendido o ausente (Sprint 8, HU1):
     * el admin, cualquiera; el profesional, solo los suyos.
     */
    private function turnoQuePuedeMarcar(int $id): ?Turno
    {
        return $this->visibles()->whereKey($id)->first();
    }

    private function moverDias(int $dias): void
    {
        $this->fecha = CarbonImmutable::parse($this->fecha)->addDays($dias)->toDateString();
        $this->aviso = null;
        $this->seleccionadoId = null;
        $this->cerrarReprogramar();
    }
}
