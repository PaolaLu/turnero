<?php

namespace App\Services;

use App\Exceptions\MercadoPagoError;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Conexión con la API de Mercado Pago (Sprint 8, decisión D1).
 *
 * Usa el cliente HTTP que ya trae Laravel (no suma paquetes): cada llamada es un pedido HTTPS
 * común a api.mercadopago.com con el Access Token del negocio. Funciona en hosting compartido
 * porque no necesita procesos que queden corriendo.
 *
 * En los tests se simula con Http::fake(): nunca se llama a Mercado Pago de verdad.
 */
class MercadoPago
{
    public const API = 'https://api.mercadopago.com';

    public function __construct(protected readonly ?string $accessToken) {}

    /**
     * El cliente para un Access Token: el real o, si está activado TURNERO_MP_SIMULADO (solo fuera
     * de producción) y el token es "SIMULADO", el simulador para probar sin Mercado Pago (HU4).
     */
    public static function conToken(?string $accessToken): self
    {
        return config('turnero.mp_simulado') && $accessToken === MercadoPagoSimulado::TOKEN
            ? new MercadoPagoSimulado($accessToken)
            : new self($accessToken);
    }

    /**
     * Datos de la cuenta dueña del Access Token ("Probar conexión", HU3).
     *
     * @return array{id: int|string, nombre: string, email: ?string, pais: ?string, prueba: bool}
     *
     * @throws MercadoPagoError
     */
    public function cuenta(): array
    {
        $datos = $this->get('/users/me');

        $nombre = trim(($datos['first_name'] ?? '').' '.($datos['last_name'] ?? ''));

        return [
            'id' => $datos['id'] ?? '',
            'nombre' => $nombre !== '' ? $nombre : (string) ($datos['nickname'] ?? 'Cuenta de Mercado Pago'),
            'email' => $datos['email'] ?? null,
            'pais' => $datos['site_id'] ?? null, // MLA = Argentina
            // Las cuentas de prueba vienen marcadas con la etiqueta "test_user".
            'prueba' => in_array('test_user', $datos['tags'] ?? [], true) || str_starts_with((string) $this->accessToken, 'TEST-'),
        ];
    }

    /**
     * Crea el link de pago de Checkout Pro (una "preferencia") (HU4).
     *
     * @param  array  $datos  cuerpo de POST /checkout/preferences (items, external_reference, back_urls...)
     * @return array{id: string, url: string}
     *
     * @throws MercadoPagoError
     */
    public function crearPreferencia(array $datos, bool $prueba = false): array
    {
        $respuesta = $this->enviar(fn (PendingRequest $http) => $http->post(self::API.'/checkout/preferences', $datos));

        // Con credenciales de una cuenta de prueba se usa el link de prueba (si viene).
        $url = $prueba ? ($respuesta['sandbox_init_point'] ?? $respuesta['init_point'] ?? null) : ($respuesta['init_point'] ?? null);

        if (! $url || empty($respuesta['id'])) {
            throw MercadoPagoError::respuestaInesperada(200);
        }

        return ['id' => (string) $respuesta['id'], 'url' => $url];
    }

    /**
     * Pago aprobado con esa referencia (el turno), el más reciente; null si todavía no hay.
     *
     * @return array{id: string, monto: float, moneda: ?string}|null
     *
     * @throws MercadoPagoError
     */
    public function pagoAprobado(string $referencia): ?array
    {
        $datos = $this->get('/v1/payments/search?'.http_build_query([
            'external_reference' => $referencia,
            'sort' => 'date_created',
            'criteria' => 'desc',
        ]));

        foreach ($datos['results'] ?? [] as $pago) {
            if (($pago['status'] ?? null) === 'approved') {
                return [
                    'id' => (string) $pago['id'],
                    'monto' => (float) ($pago['transaction_amount'] ?? 0),
                    'moneda' => $pago['currency_id'] ?? null,
                ];
            }
        }

        return null;
    }

    /**
     * Un pago por su número (HU5: el webhook solo trae el número; los datos se piden acá,
     * así un aviso falso no puede confirmar nada).
     *
     * @return array{id: string, estado: ?string, referencia: ?string, monto: float}
     *
     * @throws MercadoPagoError
     */
    public function pago(string $id): array
    {
        $pago = $this->get('/v1/payments/'.rawurlencode($id));

        return [
            'id' => (string) ($pago['id'] ?? $id),
            'estado' => $pago['status'] ?? null,
            'referencia' => $pago['external_reference'] ?? null,
            'monto' => (float) ($pago['transaction_amount'] ?? 0),
        ];
    }

    /**
     * Devuelve el pago completo (HU5). La clave de idempotencia evita devolver dos veces
     * si el pedido se repite (por ejemplo, doble clic o un corte de conexión).
     *
     * @return string número de la devolución
     *
     * @throws MercadoPagoError
     */
    public function devolver(string $pagoId): string
    {
        $respuesta = $this->enviar(fn (PendingRequest $http) => $http
            ->withHeaders(['X-Idempotency-Key' => 'devolucion-'.$pagoId])
            ->withBody('{}', 'application/json') // sin monto = devolución total
            ->post(self::API.'/v1/payments/'.rawurlencode($pagoId).'/refunds'));

        return (string) ($respuesta['id'] ?? '');
    }

    /** @throws MercadoPagoError */
    protected function get(string $ruta): array
    {
        return $this->enviar(fn (PendingRequest $http) => $http->get(self::API.$ruta));
    }

    /**
     * @param  \Closure(PendingRequest): Response  $pedido
     *
     * @throws MercadoPagoError
     */
    private function enviar(\Closure $pedido): array
    {
        try {
            $respuesta = $pedido($this->cliente());
        } catch (ConnectionException) {
            throw MercadoPagoError::sinConexion();
        }

        if (in_array($respuesta->status(), [401, 403], true)) {
            throw MercadoPagoError::credencialInvalida();
        }

        if (! $respuesta->successful()) {
            throw MercadoPagoError::respuestaInesperada($respuesta->status());
        }

        return (array) $respuesta->json();
    }

    /** @throws MercadoPagoError */
    private function cliente(): PendingRequest
    {
        if (blank($this->accessToken)) {
            throw MercadoPagoError::sinCredenciales();
        }

        return Http::withToken($this->accessToken)->acceptJson()->timeout(15)->connectTimeout(10);
    }
}
