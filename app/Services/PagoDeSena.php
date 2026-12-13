<?php

namespace App\Services;

use App\Exceptions\MercadoPagoError;
use App\Models\Negocio;
use App\Models\Turno;
use App\Notifications\AvisoAlNegocio;
use App\Notifications\TurnoActualizado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Cobro de la seña de un turno con Mercado Pago Checkout Pro (Sprint 8, HU4).
 *
 * Flujo:
 * 1. Al reservar, si el negocio cobra seña, el turno queda "esperando_pago" con sena_vence_at.
 * 2. linkDePago() crea la preferencia de Checkout Pro y el cliente paga en Mercado Pago.
 * 3. Al volver (o en la próxima pasada del cron) confirmarPago() busca un pago aprobado con la
 *    referencia del turno: si lo hay, el turno queda confirmado (o pendiente, con confirmación manual)
 *    y salen los emails de siempre.
 * 4. revisarPendientes() (cron, cada minuto) confirma los que pagaron y cancela los vencidos:
 *    el horario se libera y se avisa a la lista de espera.
 *
 * Decisión D4: la confirmación no depende de un solo camino (vuelta, cron y, en el paso 5, webhook).
 */
class PagoDeSena
{
    /**
     * Si Mercado Pago no responde, un turno vencido se cancela igual pasado este margen
     * (para no dejar un horario bloqueado para siempre).
     */
    public const MINUTOS_DE_GRACIA = 30;

    /** Referencia que va en el pago para saber de qué turno es. */
    public static function referencia(Turno $turno): string
    {
        return 'turnero-'.$turno->id;
    }

    /**
     * Link de Checkout Pro para pagar la seña.
     *
     * @throws MercadoPagoError
     */
    public function linkDePago(Turno $turno): string
    {
        $negocio = Negocio::actual();
        $turno->loadMissing('servicio', 'cliente');
        $volver = route('sena.volver', $turno);

        $datos = [
            'items' => [[
                'id' => 'turno-'.$turno->id,
                'title' => mb_substr("Seña: {$turno->servicio->nombre}, {$turno->cuandoTexto()}", 0, 250),
                'quantity' => 1,
                'unit_price' => (float) $turno->sena_monto,
                'currency_id' => 'ARS',
            ]],
            'payer' => ['email' => $turno->cliente->email, 'name' => $turno->cliente->name],
            'external_reference' => self::referencia($turno),
            'back_urls' => ['success' => $volver, 'failure' => $volver, 'pending' => $volver],
            // Solo aprobado o rechazado, sin pagos "pendientes" (efectivo en Rapipago, etc.):
            // el horario está reservado por pocos minutos.
            'binary_mode' => true,
            'expires' => true,
            'expiration_date_from' => now()->format('Y-m-d\TH:i:s.vP'),
            'expiration_date_to' => $turno->sena_vence_at->format('Y-m-d\TH:i:s.vP'),
            'statement_descriptor' => mb_substr($negocio->nombre, 0, 22),
        ];

        // Volver solo a la página del turnero después de pagar (Mercado Pago lo pide con https).
        if (str_starts_with($volver, 'https://')) {
            $datos['auto_return'] = 'approved';
        }

        $preferencia = MercadoPago::conToken($negocio->mp_access_token)->crearPreferencia($datos, $negocio->mp_cuenta_prueba);
        $turno->update(['mp_preferencia_id' => $preferencia['id']]);

        return $preferencia['url'];
    }

    /**
     * ¿La seña ya está pagada? Si el turno espera pago, le pregunta a Mercado Pago y, si encuentra
     * el pago aprobado por el monto de la seña, da el turno.
     *
     * @throws MercadoPagoError
     */
    public function confirmarPago(Turno $turno): bool
    {
        if (! $turno->esperandoPago()) {
            return $turno->senaPagada();
        }

        $pago = MercadoPago::conToken(Negocio::actual()->mp_access_token)->pagoAprobado(self::referencia($turno));

        if (! $pago || (float) $turno->sena_monto > $pago['monto'] + 0.01) {
            return false;
        }

        return $this->darTurno($turno, $pago['id']);
    }

    /**
     * Cron: confirma los que pagaron y cancela los que se vencieron sin pagar.
     *
     * @return array{pagados: int, vencidos: int}
     */
    public function revisarPendientes(): array
    {
        $pagados = 0;
        $vencidos = 0;

        Turno::where('estado', Turno::ESPERANDO_PAGO)->orderBy('id')->get()->each(function (Turno $turno) use (&$pagados, &$vencidos) {
            try {
                if ($this->confirmarPago($turno)) {
                    $pagados++;

                    return;
                }
            } catch (MercadoPagoError $e) {
                Log::warning("Seña del turno {$turno->id}: {$e->getMessage()}");

                // Sin respuesta de Mercado Pago no se puede saber si pagó: se espera un rato más.
                if ($turno->sena_vence_at->gt(now()->subMinutes(self::MINUTOS_DE_GRACIA))) {
                    return;
                }
            }

            if ($turno->sena_vence_at->lte(now())) {
                $turno->cancelar(Turno::CANCELADO_POR_VENCIMIENTO);
                $vencidos++;
            }
        });

        return ['pagados' => $pagados, 'vencidos' => $vencidos];
    }

    /** Seña pagada: el turno queda dado y salen los emails de una reserva común. */
    private function darTurno(Turno $turno, string $pagoId): bool
    {
        $negocio = Negocio::actual();

        $dado = DB::transaction(function () use ($turno, $pagoId, $negocio) {
            // Bloqueo: la vuelta del cliente y el cron pueden llegar a la vez.
            $fila = Turno::whereKey($turno->id)->lockForUpdate()->first();

            if (! $fila?->esperandoPago()) {
                return false;
            }

            $fila->update([
                'estado' => $negocio->confirmacionManual() ? Turno::PENDIENTE : Turno::CONFIRMADO,
                'sena_pagada_at' => now(),
                'mp_pago_id' => $pagoId,
            ]);

            return true;
        });

        $turno->refresh();

        if ($dado) {
            $turno->avisarAlCliente($turno->estaPendiente() ? TurnoActualizado::PENDIENTE : TurnoActualizado::RESERVADO);
            $turno->avisarAlNegocio($turno->estaPendiente() ? AvisoAlNegocio::PARA_APROBAR : AvisoAlNegocio::NUEVO);
        }

        return $turno->senaPagada();
    }
}
