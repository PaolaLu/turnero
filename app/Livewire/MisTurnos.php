<?php

namespace App\Livewire;

use App\Exceptions\ReservaRechazada;
use App\Models\Espera;
use App\Models\Negocio;
use App\Models\Turno;
use App\Services\Disponibilidad;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Livewire\Component;

/**
 * "Mis turnos" del cliente (Sprint 3, HU4): próximos y anteriores, y cancelar dentro del plazo.
 * Sprint 8, HU2: también lista las anotaciones en la lista de espera, para borrarlas.
 * Sprint 8, HU1: los anteriores muestran cómo terminó el turno ("Atendido" o "No asististe").
 *
 * El cliente solo ve y cancela sus propios turnos.
 */
class MisTurnos extends Component
{
    /** Cuántos turnos anteriores se muestran (los más recientes). */
    public const ANTERIORES = 20;

    /** Aviso después de cancelar o si no se pudo. */
    public ?string $aviso = null;

    /** Cambiar día u hora (Sprint 5, HU5): turno que se está cambiando, día y hora elegidos. */
    public ?int $cambiandoId = null;

    public string $nuevaFecha = '';

    public string $nuevaHora = '';

    public ?string $errorCambio = null;

    /** Mensaje que deja otra pantalla al volver a Mis turnos (por ejemplo, después de reservar). */
    public function mount(): void
    {
        $this->aviso = session('aviso');
    }

    public function abrirCambio(int $id): void
    {
        $turno = auth()->user()->turnos()->find($id);

        if (! $turno?->clientePuedeReprogramar(Negocio::actual())) {
            $this->aviso = 'Ese turno ya no se puede cambiar desde acá. Comunicate con el negocio.';

            return;
        }

        $this->cambiandoId = $turno->id;
        $this->nuevaFecha = $turno->inicio->toDateString();
        $this->nuevaHora = '';
        $this->errorCambio = null;
        $this->aviso = null;
    }

    public function cerrarCambio(): void
    {
        $this->reset('cambiandoId', 'nuevaFecha', 'nuevaHora', 'errorCambio');
    }

    public function updatedNuevaFecha(): void
    {
        $this->nuevaHora = '';
    }

    public function elegirHora(string $hora): void
    {
        $this->nuevaHora = $hora;
        $this->errorCambio = null;
    }

    public function confirmarCambio(ReservaDeTurnos $reservas): void
    {
        // Siempre dentro de los turnos del cliente.
        $turno = $this->cambiandoId ? auth()->user()->turnos()->find($this->cambiandoId) : null;

        if (! $turno || $this->nuevaHora === '') {
            $this->errorCambio = 'Elegí el día y la hora.';

            return;
        }

        try {
            $inicio = CarbonImmutable::createFromFormat('!Y-m-d H:i', $this->nuevaFecha.' '.$this->nuevaHora);
            $turno = $reservas->reprogramar($turno, $turno->profesional, $inicio, Turno::CANCELADO_POR_CLIENTE);
        } catch (ReservaRechazada $e) {
            $this->errorCambio = $e->getMessage();
            $this->nuevaHora = '';

            return;
        } catch (\Throwable) {
            $this->errorCambio = 'Fecha u hora inválida.';

            return;
        }

        $this->cerrarCambio();
        $this->aviso = $turno->estaPendiente()
            ? 'Pediste cambiar tu turno al '.$turno->cuandoTexto().'. El negocio lo tiene que confirmar.'
            : 'Listo, tu turno ahora es el '.$turno->cuandoTexto().'. Te mandamos un email.';
    }

    /** Horarios libres para el turno que se está cambiando (mismo profesional, sin contar su propio horario). */
    private function datosCambio(): ?array
    {
        $turno = $this->cambiandoId ? auth()->user()->turnos()->with('servicio', 'profesional')->find($this->cambiandoId) : null;

        if (! $turno) {
            return null;
        }

        $disponibilidad = (new Disponibilidad)->sinContar($turno);
        $servicio = app(ReservaDeTurnos::class)->servicioConDuracionDe($turno);

        try {
            $fecha = CarbonImmutable::createFromFormat('!Y-m-d', $this->nuevaFecha);
        } catch (\Throwable) {
            $fecha = null;
        }

        // Respeta el plazo: el turno nuevo también tiene que ser después de "ahora + plazo para cancelar".
        $limite = now()->addHours(Negocio::actual()->horas_para_cancelar);

        $horas = $fecha
            ? $disponibilidad->horariosLibres($servicio, $turno->profesional, $fecha)
                ->reject(fn ($h) => $h->equalTo($turno->inicio) || $h->lte($limite))
                ->map->format('H:i')->values()
            : collect();

        return [
            'turno' => $turno,
            'horas' => $horas,
            'primerDia' => $disponibilidad->primerDia()->toDateString(),
            'ultimoDia' => $disponibilidad->ultimoDia()->toDateString(),
        ];
    }

    public function cancelar(int $id): void
    {
        // Siempre dentro de los turnos del cliente: un id ajeno no se encuentra.
        $turno = auth()->user()->turnos()->find($id);

        if (! $turno || ! $turno->clientePuedeCancelar(Negocio::actual())) {
            $this->aviso = 'Ese turno ya no se puede cancelar desde acá. Comunicate con el negocio.';

            return;
        }

        $turno->cancelar(Turno::CANCELADO_POR_CLIENTE);
        $this->aviso = 'Turno cancelado. El horario quedó libre.';
    }

    /** "Ya no me interesa": borra una anotación propia de la lista de espera (Sprint 8, HU2). */
    public function borrarEspera(int $id): void
    {
        $espera = Espera::where('cliente_id', auth()->id())->find($id);

        if ($espera) {
            $espera->delete();
            $this->aviso = 'Listo, ya no estás en la lista de espera del '.$espera->diaTexto().'.';
        }
    }

    public function render()
    {
        $turnos = auth()->user()->turnos()->with('profesional.user', 'servicio');

        return view('livewire.mis-turnos', [
            'negocio' => Negocio::actual(),
            'cambio' => $this->datosCambio(),
            'esperas' => Espera::with('servicio', 'profesional.user')
                ->where('cliente_id', auth()->id())->vigentes()->orderBy('fecha')->orderBy('id')->get(),
            'proximos' => (clone $turnos)->activos()->where('fin', '>', now())->orderBy('inicio')->get(),
            'anteriores' => (clone $turnos)
                // Sprint 8, HU1: uno marcado "Atendido" o "No vino" pasa acá aunque no haya terminado.
                ->where(fn ($q) => $q->whereIn('estado', [Turno::CANCELADO, ...Turno::ASISTENCIA])->orWhere('fin', '<=', now()))
                ->orderByDesc('inicio')->limit(self::ANTERIORES)->get(),
        ]);
    }
}
