<?php

namespace App\Http\Controllers;

use App\Exceptions\MercadoPagoError;
use App\Models\Negocio;
use App\Services\PagoDeSena;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Avisos (webhooks) de Mercado Pago: POST /mercadopago/avisos (Sprint 8, HU5).
 *
 * Mercado Pago avisa cada pago aunque el cliente cierre el navegador. Es un pedido HTTP común:
 * no hace falta ningún proceso corriendo en el servidor (anda en hosting compartido).
 *
 * Seguridad:
 * - El aviso solo trae el número de pago; los datos (estado, monto, turno) se piden a Mercado Pago
 *   con la credencial del negocio. Un aviso inventado no puede confirmar un turno.
 * - Si el negocio cargó la "clave secreta" de las notificaciones, además se verifica la firma
 *   (encabezado x-signature, HMAC SHA-256) y los avisos sin firma válida se rechazan.
 *
 * Se responde 200 enseguida (Mercado Pago espera hasta 22 segundos y, si no, reintenta).
 */
class AvisoMercadoPagoController extends Controller
{
    public function __invoke(Request $request, PagoDeSena $pagos): JsonResponse
    {
        $tipo = $request->input('type', $request->query('type', $request->query('topic')));
        $pagoId = (string) ($request->input('data.id') ?? $request->query('data_id') ?? $request->query('data.id') ?? $request->query('id') ?? '');

        if ($tipo !== 'payment' || ! preg_match('/^\d{1,30}$/', $pagoId)) {
            return response()->json(['ok' => true, 'ignorado' => true]);
        }

        $secreto = Negocio::actual()->mp_webhook_secret;
        if (filled($secreto) && ! self::firmaValida($request, $pagoId, $secreto)) {
            Log::warning("Aviso de Mercado Pago con firma inválida (pago {$pagoId}).");

            return response()->json(['ok' => false], 401);
        }

        try {
            $turno = $pagos->procesarAviso($pagoId);
        } catch (MercadoPagoError $e) {
            // Mercado Pago no respondió: con un error, reintenta el aviso más tarde (y el cron también revisa).
            Log::warning("Aviso de Mercado Pago (pago {$pagoId}): {$e->getMessage()}");

            return response()->json(['ok' => false], 503);
        }

        return response()->json(['ok' => true, 'turno' => $turno?->id]);
    }

    /**
     * Firma de Mercado Pago: x-signature = "ts=...,v1=..." y v1 = HMAC SHA-256 (con la clave secreta)
     * de "id:{data.id};request-id:{x-request-id};ts:{ts};" (se omiten las partes que no vienen).
     */
    public static function firmaValida(Request $request, string $pagoId, string $secreto): bool
    {
        $partes = [];
        foreach (explode(',', (string) $request->header('x-signature')) as $parte) {
            [$clave, $valor] = array_pad(explode('=', trim($parte), 2), 2, null);
            if ($clave !== null && $valor !== null) {
                $partes[$clave] = $valor;
            }
        }

        if (empty($partes['ts']) || empty($partes['v1'])) {
            return false;
        }

        $manifiesto = 'id:'.strtolower($pagoId).';';
        if ($requestId = $request->header('x-request-id')) {
            $manifiesto .= 'request-id:'.$requestId.';';
        }
        $manifiesto .= 'ts:'.$partes['ts'].';';

        return hash_equals(hash_hmac('sha256', $manifiesto, $secreto), $partes['v1']);
    }
}
