<?php

namespace App\Services;

/**
 * Mercado Pago "de mentira" para probar las señas en Laragon sin cuenta ni plata (Sprint 8, HU4).
 *
 * Solo existe si TURNERO_MP_SIMULADO=true y APP_ENV no es production (config turnero.mp_simulado),
 * y solo con el Access Token "SIMULADO". El link de pago lleva a una pantalla del propio turnero
 * (/sena/simulador/{turno}) con los botones "Aprobar pago" y "Rechazar pago". El pago aprobado se
 * guarda en la caché y pagoAprobado() lo devuelve igual que la API real.
 */
class MercadoPagoSimulado extends MercadoPago
{
    public const TOKEN = 'SIMULADO';

    public function cuenta(): array
    {
        return ['id' => 0, 'nombre' => 'Cuenta simulada (solo para probar)', 'email' => null, 'pais' => 'MLA', 'prueba' => true];
    }

    public function crearPreferencia(array $datos, bool $prueba = false): array
    {
        $turnoId = (int) str_replace('turnero-', '', (string) ($datos['external_reference'] ?? '0'));

        return ['id' => 'simulada-'.$turnoId, 'url' => route('sena.simulador', $turnoId)];
    }

    public function pagoAprobado(string $referencia): ?array
    {
        return cache()->get(self::clave($referencia));
    }

    public function pago(string $id): array
    {
        return ['id' => $id, 'estado' => null, 'referencia' => null, 'monto' => 0.0];
    }

    public function devolver(string $pagoId): string
    {
        return 'sim-devolucion-'.$pagoId;
    }

    /** El botón "Aprobar pago" del simulador. */
    public static function aprobar(string $referencia, float $monto): void
    {
        cache()->put(self::clave($referencia), ['id' => 'sim-'.random_int(100000, 999999), 'monto' => $monto, 'moneda' => 'ARS'], now()->addDay());
    }

    private static function clave(string $referencia): string
    {
        return 'mp-simulado-pago-'.$referencia;
    }
}
