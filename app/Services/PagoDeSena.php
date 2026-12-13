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
 * 5. HU5: Mercado Pago avisa cada pago a /mercadopago/avisos (webhook) y procesarAviso() lo registra.
 *    Un pago que llega tarde (turno ya liberado) recupera el turno si el horario sigue libre;
 *    si no, queda la seña para devolver con devolver().
 *
 * Decisión D4: la confirmación no depende de un solo camino (vuelta, cron y webhook).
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

        // HU5: avisos de pago (webhook). Solo con una dirección pública: Mercado Pago no llega a
        // turnero.test ni a localhost (en Laragon alcanzan la vuelta y el cron).
        if ($aviso = self::urlDeAvisos()) {
            $datos['notification_url'] = $aviso;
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

        return $this->registrarPago($turno, $pago['id']);
    }

    /**
     * Registra una seña pagada. Si el turno esperaba el pago, lo da. Si ya se había cancelado por
     * vencimiento (el pago llegó tarde), lo recupera si el horario sigue libre; si no, la seña
     * queda para devolver (aparece en la Agenda).
     */
    public function registrarPago(Turno $turno, string $pagoId): bool
    {
        if ($turno->esperandoPago()) {
            return $this->darTurno($turno, $pagoId);
        }

        if (! $turno->estaCancelado() || $turno->senaPagada()) {
            return $turno->senaPagada();
        }

        if ($turno->cancelado_por === Turno::CANCELADO_POR_VENCIMIENTO && $this->horarioSigueLibre($turno)) {
            $turno->update(['estado' => Turno::ESPERANDO_PAGO, 'cancelado_por' => null, 'cancelado_at' => null]);

            return $this->darTurno($turno->refresh(), $pagoId);
        }

        $turno->update(['sena_pagada_at' => now(), 'mp_pago_id' => $pagoId]);

        return true;
    }

    private function horarioSigueLibre(Turno $turno): bool
    {
        $servicio = app(ReservaDeTurnos::class)->servicioConDuracionDe($turno);

        return (new Disponibilidad)->estaLibre($servicio, $turno->profesional, $turno->inicio);
    }

    /** Dirección del webhook, o null si el sitio no es público (http, .test, localhost). */
    public static function urlDeAvisos(): ?string
    {
        $url = route('mercadopago.avisos', ['source_news' => 'webhooks']);
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (! str_starts_with($url, 'https://') || $host === 'localhost' || str_ends_with($host, '.test') || filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        }

        return $url;
    }

    /**
     * Aviso de Mercado Pago (webhook, HU5): trae solo el número de pago. Se piden los datos a
     * Mercado Pago con la credencial del negocio y, si es la seña aprobada de un turno, se registra.
     * Devuelve el turno afectado (o null si el aviso no era de una seña).
     *
     * @throws MercadoPagoError
     */
    public function procesarAviso(string $pagoId): ?Turno
    {
        $pago = MercadoPago::conToken(Negocio::actual()->mp_access_token)->pago($pagoId);

        if ($pago['estado'] !== 'approved' || ! preg_match('/^turnero-(\d+)$/', (string) $pago['referencia'], $m)) {
            return null;
        }

        $turno = Turno::find((int) $m[1]);

        if (! $turno || $turno->sena_monto === null || (float) $turno->sena_monto > $pago['monto'] + 0.01) {
            return null;
        }

        $this->registrarPago($turno, $pago['id']);

        return $turno->refresh();
    }

    /**
     * Devuelve la seña completa por Mercado Pago y le avisa al cliente (botón "Devolver seña", HU5).
     *
     * @throws MercadoPagoError
     */
    public function devolver(Turno $turno): void
    {
        if (! $turno->senaPagada() || $turno->senaDevuelta() || ! $turno->mp_pago_id) {
            return;
        }

        $devolucion = MercadoPago::conToken(Negocio::actual()->mp_access_token)->devolver($turno->mp_pago_id);

        $turno->update(['sena_devuelta_at' => now(), 'mp_devolucion_id' => $devolucion]);
        $turno->avisarAlCliente(TurnoActualizado::SENA_DEVUELTA);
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

        // HU5: pagos que llegaron después de vencer (por si no llegó el aviso de Mercado Pago).
        Turno::where('estado', Turno::CANCELADO)
            ->where('cancelado_por', Turno::CANCELADO_POR_VENCIMIENTO)
            ->whereNull('sena_pagada_at')
            ->where('cancelado_at', '>', now()->subDay())
            ->get()
            ->each(function (Turno $turno) use (&$pagados) {
                try {
                    $pago = MercadoPago::conToken(Negocio::actual()->mp_access_token)->pagoAprobado(self::referencia($turno));
                } catch (MercadoPagoError) {
                    return;
                }

                if ($pago && (float) $turno->sena_monto <= $pago['monto'] + 0.01 && $this->registrarPago($turno, $pago['id'])) {
                    $pagados++;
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
