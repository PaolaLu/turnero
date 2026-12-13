<?php

namespace App\Services;

use App\Exceptions\MercadoPagoError;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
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

    public function __construct(private readonly ?string $accessToken) {}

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

    /** @throws MercadoPagoError */
    private function get(string $ruta): array
    {
        try {
            $respuesta = $this->cliente()->get(self::API.$ruta);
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
