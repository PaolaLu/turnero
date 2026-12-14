<?php

namespace App\Support;

/**
 * CBU y CVU argentinos (Sprint 9, HU2): 22 dígitos con dos dígitos verificadores.
 *
 * - Bloque 1 (8 dígitos): banco (3) + sucursal (4) + verificador.
 * - Bloque 2 (14 dígitos): cuenta (13) + verificador.
 * Cada verificador sale de multiplicar los dígitos por 7, 1, 3, 9 (repetidos desde la derecha).
 * El CVU (billeteras como Mercado Pago o Ualá) usa el mismo cálculo y empieza con 000.
 * Así se detecta un número mal copiado antes de mostrárselo a los clientes.
 */
class Cbu
{
    /** Saca espacios, guiones y puntos: "0170 0995-..." -> "01700995...". */
    public static function limpiar(?string $numero): string
    {
        return preg_replace('/[\s.\-]/', '', (string) $numero) ?? '';
    }

    public static function esValido(?string $numero): bool
    {
        $numero = self::limpiar($numero);

        if (! preg_match('/^\d{22}$/', $numero)) {
            return false;
        }

        return self::verificador(substr($numero, 0, 7)) === (int) $numero[7]
            && self::verificador(substr($numero, 8, 13)) === (int) $numero[21];
    }

    /** ¿Es un CVU (cuenta de una billetera virtual)? */
    public static function esCvu(?string $numero): bool
    {
        return str_starts_with(self::limpiar($numero), '000');
    }

    /** Dígito verificador de un bloque: pesos 3, 1, 7, 9 aplicados desde la derecha (7, 1, 3, 9 desde la izquierda). */
    private static function verificador(string $digitos): int
    {
        $pesos = [3, 1, 7, 9];
        $suma = 0;

        foreach (array_reverse(str_split($digitos)) as $i => $digito) {
            $suma += (int) $digito * $pesos[$i % 4];
        }

        return (10 - $suma % 10) % 10;
    }
}
