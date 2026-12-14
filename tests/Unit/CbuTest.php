<?php

use App\Support\Cbu;

// Sprint 9, HU2: validación del CBU/CVU con sus dos dígitos verificadores.

test('acepta CBU y CVU con los verificadores correctos', function () {
    expect(Cbu::esValido('2850590940090418135201'))->toBeTrue()
        ->and(Cbu::esValido('0170099220000067797370'))->toBeTrue()
        ->and(Cbu::esValido('0000003100001234567815'))->toBeTrue();
});

test('rechaza un número mal copiado o con otra cantidad de dígitos', function () {
    expect(Cbu::esValido('2850590940090418135202'))->toBeFalse() // cambia el último dígito
        ->and(Cbu::esValido('2850590840090418135201'))->toBeFalse() // cambia el primer bloque
        ->and(Cbu::esValido('285059094009041813520'))->toBeFalse() // 21 dígitos
        ->and(Cbu::esValido('28505909400904181352AB'))->toBeFalse()
        ->and(Cbu::esValido(null))->toBeFalse();
});

test('acepta espacios, guiones y puntos al pegarlo', function () {
    expect(Cbu::limpiar('2850 5909-4009.0418135201'))->toBe('2850590940090418135201')
        ->and(Cbu::esValido('2850 5909 4009 0418 1352 01'))->toBeTrue();
});

test('distingue un CVU de billetera de un CBU de banco', function () {
    expect(Cbu::esCvu('0000003100001234567815'))->toBeTrue()
        ->and(Cbu::esCvu('2850590940090418135201'))->toBeFalse();
});
