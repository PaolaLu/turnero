<?php

namespace App\Support;

/**
 * Colores de marca que el admin puede elegir en "Mi negocio" (Sprint 7, HU1, decisión D1).
 *
 * Son 8 paletas probadas, sacadas de los colores de Tailwind. Cada una tiene 10 tonos
 * (50 = el más claro, 900 = el más oscuro) guardados como "R G B" para usarlos en
 * variables CSS: Tailwind arma las clases bg-marca-600, text-marca-700, etc. leyendo
 * esas variables, así el color cambia sin volver a compilar (decisión D2).
 *
 * En las paletas turquesa, verde, rosa y naranja los tonos 400 a 900 están corridos un
 * paso más oscuro que en Tailwind, para que el texto blanco sobre el botón (tono 600) y
 * el texto del tono 600 sobre el fondo claro (tono 50) se lean bien: contraste AA, 4.5 a 1
 * o más (lo controla un test).
 */
class ColoresDeMarca
{
    /** Color que se usa si el admin no eligió ninguno (el de siempre del sistema). */
    public const POR_DEFECTO = 'indigo';

    /**
     * @var array<string, array{nombre: string, tonos: array<int, string>}>
     */
    public const PALETAS = [
        'indigo' => [
            'nombre' => 'Índigo',
            'tonos' => [
                50 => '238 242 255',
                100 => '224 231 255',
                200 => '199 210 254',
                300 => '165 180 252',
                400 => '129 140 248',
                500 => '99 102 241',
                600 => '79 70 229',
                700 => '67 56 202',
                800 => '55 48 163',
                900 => '49 46 129',
            ],
        ],
        'azul' => [
            'nombre' => 'Azul',
            'tonos' => [
                50 => '239 246 255',
                100 => '219 234 254',
                200 => '191 219 254',
                300 => '147 197 253',
                400 => '96 165 250',
                500 => '59 130 246',
                600 => '37 99 235',
                700 => '29 78 216',
                800 => '30 64 175',
                900 => '30 58 138',
            ],
        ],
        'turquesa' => [
            'nombre' => 'Turquesa',
            'tonos' => [
                50 => '240 253 250',
                100 => '204 251 241',
                200 => '153 246 228',
                300 => '94 234 212',
                400 => '20 184 166',
                500 => '13 148 136',
                600 => '15 118 110',
                700 => '17 94 89',
                800 => '19 78 74',
                900 => '4 47 46',
            ],
        ],
        'verde' => [
            'nombre' => 'Verde',
            'tonos' => [
                50 => '240 253 244',
                100 => '220 252 231',
                200 => '187 247 208',
                300 => '134 239 172',
                400 => '34 197 94',
                500 => '22 163 74',
                600 => '21 128 61',
                700 => '22 101 52',
                800 => '20 83 45',
                900 => '5 46 22',
            ],
        ],
        'rosa' => [
            'nombre' => 'Rosa',
            'tonos' => [
                50 => '253 242 248',
                100 => '252 231 243',
                200 => '251 207 232',
                300 => '249 168 212',
                400 => '236 72 153',
                500 => '219 39 119',
                600 => '190 24 93',
                700 => '157 23 77',
                800 => '131 24 67',
                900 => '80 7 36',
            ],
        ],
        'violeta' => [
            'nombre' => 'Violeta',
            'tonos' => [
                50 => '245 243 255',
                100 => '237 233 254',
                200 => '221 214 254',
                300 => '196 181 253',
                400 => '167 139 250',
                500 => '139 92 246',
                600 => '124 58 237',
                700 => '109 40 217',
                800 => '91 33 182',
                900 => '76 29 149',
            ],
        ],
        'naranja' => [
            'nombre' => 'Naranja',
            'tonos' => [
                50 => '255 247 237',
                100 => '255 237 213',
                200 => '254 215 170',
                300 => '253 186 116',
                400 => '249 115 22',
                500 => '234 88 12',
                600 => '194 65 12',
                700 => '154 52 18',
                800 => '124 45 18',
                900 => '67 20 7',
            ],
        ],
        'grafito' => [
            'nombre' => 'Grafito',
            'tonos' => [
                50 => '248 250 252',
                100 => '241 245 249',
                200 => '226 232 240',
                300 => '203 213 225',
                400 => '148 163 184',
                500 => '100 116 139',
                600 => '71 85 105',
                700 => '51 65 85',
                800 => '30 41 59',
                900 => '15 23 42',
            ],
        ],
    ];

    /** ¿Es un color de la lista? */
    public static function existe(?string $color): bool
    {
        return $color !== null && array_key_exists($color, self::PALETAS);
    }

    /** Lista para el formulario: clave => nombre visible. */
    public static function opciones(): array
    {
        return array_map(fn (array $paleta) => $paleta['nombre'], self::PALETAS);
    }

    /** Tonos del color (si no existe, los del color por defecto). */
    public static function tonos(?string $color): array
    {
        return self::PALETAS[self::existe($color) ? $color : self::POR_DEFECTO]['tonos'];
    }

    /**
     * Variables CSS del color, para poner dentro de un style="" o de :root { }.
     * Ej: "--marca-50: 238 242 255; --marca-100: ...;"
     */
    public static function variablesCss(?string $color): string
    {
        $variables = [];
        foreach (self::tonos($color) as $tono => $rgb) {
            $variables[] = "--marca-{$tono}: {$rgb};";
        }

        return implode(' ', $variables);
    }

    /** Un tono en formato #rrggbb (para la barra del celular y el manifest de la PWA). */
    public static function hex(?string $color, int $tono = 600): string
    {
        $rgb = array_map('intval', explode(' ', self::tonos($color)[$tono]));

        return sprintf('#%02x%02x%02x', ...$rgb);
    }

    /**
     * Contraste entre dos colores "R G B" según WCAG (1 = iguales, 21 = negro sobre blanco).
     * Se usa en los tests para asegurar que todas las paletas se leen bien.
     */
    public static function contraste(string $rgbA, string $rgbB): float
    {
        $luminancia = function (string $rgb): float {
            $canales = array_map(function (string $valor) {
                $c = ((int) $valor) / 255;

                return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
            }, explode(' ', $rgb));

            return 0.2126 * $canales[0] + 0.7152 * $canales[1] + 0.0722 * $canales[2];
        };

        $a = $luminancia($rgbA);
        $b = $luminancia($rgbB);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }
}
