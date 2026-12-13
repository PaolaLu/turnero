<?php

namespace App\Http\Controllers;

use App\Exceptions\MercadoPagoError;
use App\Models\Turno;
use App\Services\MercadoPagoSimulado;
use App\Services\PagoDeSena;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pago de la seña de un turno (Sprint 8, HU4). Solo el cliente dueño del turno.
 *
 * - pagar: crea el link de Checkout Pro y manda al cliente a Mercado Pago.
 * - volver: Mercado Pago trae al cliente de vuelta; se consulta el pago y se muestra el resultado.
 * - simulador: pantalla de pago de prueba (solo con TURNERO_MP_SIMULADO, nunca en producción).
 */
class SenaController extends Controller
{
    public function pagar(Turno $turno, PagoDeSena $pagos): RedirectResponse
    {
        $this->soloElCliente($turno);

        if (! $turno->esperandoPago() || $turno->sena_vence_at->lte(now())) {
            return $this->aMisTurnos('Ese turno ya no espera el pago de la seña.');
        }

        try {
            return redirect()->away($pagos->linkDePago($turno));
        } catch (MercadoPagoError) {
            return $this->aMisTurnos('No pudimos abrir Mercado Pago. Probá de nuevo en un momento desde "Pagar seña".');
        }
    }

    public function volver(Turno $turno, PagoDeSena $pagos): RedirectResponse
    {
        $this->soloElCliente($turno);

        try {
            $pagado = $pagos->confirmarPago($turno);
        } catch (MercadoPagoError) {
            $pagado = false;
        }

        $turno->refresh();

        return $this->aMisTurnos(match (true) {
            $pagado && $turno->estaPendiente() => '¡Recibimos tu seña! El negocio tiene que confirmar el turno; te avisamos por email.',
            $pagado => '¡Listo! Pagaste la seña y tu turno del '.$turno->cuandoTexto().' quedó reservado.',
            $turno->esperandoPago() => 'Todavía no vemos el pago de la seña. Si pagaste, en unos minutos se confirma solo; si no, tocá "Pagar seña" antes de las '.$turno->sena_vence_at->format('H:i').'.',
            default => 'El tiempo para pagar la seña ya venció y el horario se liberó.',
        });
    }

    /** Pantalla de pago simulado. */
    public function simulador(Turno $turno): View
    {
        abort_unless(config('turnero.mp_simulado'), 404);
        $this->soloElCliente($turno);

        return view('cliente.sena-simulador', ['turno' => $turno->load('servicio', 'profesional.user')]);
    }

    /** Botones "Aprobar pago" / "Rechazar pago" del simulador. */
    public function simularPago(Request $request, Turno $turno): RedirectResponse
    {
        abort_unless(config('turnero.mp_simulado'), 404);
        $this->soloElCliente($turno);

        if ($request->input('resultado') === 'aprobado' && $turno->esperandoPago()) {
            MercadoPagoSimulado::aprobar(PagoDeSena::referencia($turno), (float) $turno->sena_monto);
        }

        return redirect()->route('sena.volver', $turno);
    }

    private function soloElCliente(Turno $turno): void
    {
        abort_unless($turno->cliente_id === auth()->id(), 404);
    }

    private function aMisTurnos(string $aviso): RedirectResponse
    {
        return redirect()->route('mis-turnos')->with('aviso', $aviso);
    }
}
