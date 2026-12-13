<?php

use App\Livewire\Admin\CobroDeSenas;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use Livewire\Livewire;

// Sprint 8, HU3: pantalla "Cobro de señas" (reglas de la seña).
// Sprint 9, paso 1: sin Mercado Pago. La seña no se activa hasta cargar los datos para transferir (paso 2).

beforeEach(function () {
    Negocio::create(['nombre' => 'Lola']);
    $this->admin = User::factory()->admin()->create();
});

describe('acceso', function () {
    test('solo el admin entra, y lo encuentra en el inicio y el menú', function () {
        $this->actingAs($this->admin)->get('/admin/senas')->assertOk()->assertSeeLivewire(CobroDeSenas::class);
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('Cobro de señas')->assertSee(route('admin.senas'));

        $this->actingAs(Profesional::factory()->create()->user)->get('/admin/senas')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/senas')->assertForbidden();
    });
});

describe('reglas de la seña', function () {
    test('viene sin seña, con 30 % sugerido y devolución si cancela a tiempo', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->assertSet('sena_tipo', Negocio::SENA_NINGUNA)
            ->assertSet('sena_porcentaje', 30)
            ->assertSet('sena_devolucion', Negocio::DEVOLVER_A_TIEMPO);
    });

    test('ya no habla de Mercado Pago y explica que la seña se cobra a mano', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->assertSee('Las señas ahora se cobran a mano')
            ->assertDontSee('Mercado Pago')
            ->assertDontSee('Access Token');
    });

    test('no se puede activar sin datos para transferir', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_tipo', Negocio::SENA_PORCENTAJE)
            ->call('guardar')
            ->assertHasErrors(['sena_tipo'])
            ->assertSee('Primero cargá tus datos para transferir');

        expect(Negocio::first()->sena_tipo)->toBe(Negocio::SENA_NINGUNA);
    });

    test('muestra cómo queda la seña de cada servicio antes de guardar', function () {
        $profesional = Profesional::factory()->create();
        $profesional->servicios()->attach([
            Servicio::factory()->create(['nombre' => 'Corte', 'precio' => 8000])->id,
            Servicio::factory()->create(['nombre' => 'Consulta', 'precio' => null])->id,
        ]);

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_tipo', Negocio::SENA_PORCENTAJE)
            ->set('sena_porcentaje', 50)
            ->assertSee('Corte ($ 8.000): seña $ 4.000')
            ->assertSee('Los servicios sin precio no piden seña');
    });

    test('"Sin seña" y la regla de devolución se guardan', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_devolucion', Negocio::DEVOLVER_NUNCA)
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertDispatched('senas-guardadas');

        expect(Negocio::first()->sena_devolucion)->toBe(Negocio::DEVOLVER_NUNCA);
    });

    test('un monto fijo acepta puntos de miles y pide un mínimo', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_tipo', Negocio::SENA_FIJA)
            ->set('sena_monto', '')
            ->call('guardar')
            ->assertHasErrors(['sena_monto' => 'required'])
            ->set('sena_monto', '50')
            ->call('guardar')
            ->assertHasErrors(['sena_monto' => 'min'])
            ->set('sena_monto', '$ 5.000')
            ->call('guardar')
            ->assertHasNoErrors(['sena_monto'])
            ->assertSet('sena_monto', '5000');
    });

    test('rechaza opciones que no están en la lista', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_tipo', 'regalado')
            ->set('sena_porcentaje', 33)
            ->call('guardar')
            ->assertHasErrors(['sena_tipo', 'sena_porcentaje']);
    });
});

describe('cálculo de la seña', function () {
    test('porcentaje redondeado a pesos enteros', function () {
        $negocio = new Negocio(['sena_tipo' => Negocio::SENA_PORCENTAJE, 'sena_porcentaje' => 30]);

        expect($negocio->senaPara(8000))->toBe(2400)
            ->and($negocio->senaPara('7999.50'))->toBe(2400)
            ->and($negocio->senaPara(null))->toBeNull()
            ->and($negocio->senaPara(0))->toBeNull();
    });

    test('monto fijo, sin pasar el precio del servicio', function () {
        $negocio = new Negocio(['sena_tipo' => Negocio::SENA_FIJA, 'sena_monto' => 5000]);

        expect($negocio->senaPara(8000))->toBe(5000)
            ->and($negocio->senaPara(3000))->toBe(3000);
    });

    test('sin seña o sin datos para transferir no se cobra', function () {
        $sinSena = new Negocio(['sena_tipo' => Negocio::SENA_NINGUNA]);
        $sinDatos = new Negocio(['sena_tipo' => Negocio::SENA_PORCENTAJE]);

        expect($sinSena->senaPara(8000))->toBeNull()
            ->and($sinDatos->cobraSena())->toBeFalse();
    });
});
