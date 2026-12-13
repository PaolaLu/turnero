<?php

use App\Exceptions\MercadoPagoError;
use App\Livewire\Admin\CobroDeSenas;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use App\Services\MercadoPago;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 8, HU3: pantalla "Cobro de señas" (conectar Mercado Pago y reglas de la seña).
// Mercado Pago se simula con Http::fake(): los tests nunca salen a internet.

beforeEach(function () {
    Http::preventStrayRequests();
    Negocio::create(['nombre' => 'Lola']);
    $this->admin = User::factory()->admin()->create();
});

function cuentaMercadoPago(array $datos = []): array
{
    return array_merge([
        'id' => 123456, 'nickname' => 'LOLA.PELU', 'first_name' => 'Lola', 'last_name' => 'Peluquería',
        'email' => 'lola@test.com', 'site_id' => 'MLA', 'tags' => ['normal'],
    ], $datos);
}

function conectarMercadoPago(): void
{
    Negocio::query()->update([
        'mp_access_token' => encrypt('APP_USR-guardado', false),
        'mp_cuenta' => 'Lola Peluquería', 'mp_verificado_at' => now(),
    ]);
    Once::flush();
}

describe('acceso', function () {
    test('solo el admin entra, y lo encuentra en el inicio y el menú', function () {
        $this->actingAs($this->admin)->get('/admin/senas')->assertOk()->assertSeeLivewire(CobroDeSenas::class);
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('Cobro de señas')->assertSee(route('admin.senas'));

        $this->actingAs(Profesional::factory()->create()->user)->get('/admin/senas')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/senas')->assertForbidden();
    });
});

describe('conectar Mercado Pago', function () {
    test('con un Access Token bueno, guarda la cuenta y el token cifrado', function () {
        Http::fake(['api.mercadopago.com/users/me' => Http::response(cuentaMercadoPago())]);

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('accessToken', '  APP_USR-1234-abcd  ')
            ->call('conectar')
            ->assertSee('Mercado Pago quedó conectado con la cuenta de Lola Peluquería')
            ->assertSee('Conectado')
            ->assertSet('accessToken', '')
            ->assertDontSee('APP_USR-1234-abcd');

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.mercadopago.com/users/me'
            && $r->hasHeader('Authorization', 'Bearer APP_USR-1234-abcd'));

        $negocio = Negocio::first();
        expect($negocio->mp_access_token)->toBe('APP_USR-1234-abcd')
            ->and($negocio->mp_cuenta)->toBe('Lola Peluquería (lola@test.com)')
            ->and($negocio->mp_cuenta_prueba)->toBeFalse()
            ->and($negocio->mercadoPagoConectado())->toBeTrue()
            // En la base queda cifrado, no el texto original.
            ->and(DB::table('negocio')->value('mp_access_token'))->not->toContain('APP_USR-1234-abcd')
            // Y nunca sale en JSON.
            ->and($negocio->toArray())->not->toHaveKey('mp_access_token');
    });

    test('avisa cuando la cuenta es de prueba', function () {
        Http::fake(['api.mercadopago.com/users/me' => Http::response(cuentaMercadoPago(['tags' => ['test_user']]))]);

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('accessToken', 'APP_USR-prueba')
            ->call('conectar')
            ->assertSee('Cuenta de prueba: los pagos no son reales');

        expect(Negocio::first()->mp_cuenta_prueba)->toBeTrue();
    });

    test('avisa si la cuenta no es de Argentina', function () {
        Http::fake(['api.mercadopago.com/users/me' => Http::response(cuentaMercadoPago(['site_id' => 'MLB']))]);

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('accessToken', 'APP_USR-brasil')
            ->call('conectar')
            ->assertSee('la cuenta no es de Argentina (MLB)');
    });

    test('con un Access Token malo no guarda nada', function () {
        Http::fake(['api.mercadopago.com/users/me' => Http::response(['message' => 'invalid access token'], 401)]);

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('accessToken', 'cualquier-cosa')
            ->call('conectar')
            ->assertSee('Mercado Pago no aceptó el Access Token');

        expect(Negocio::first()->mp_access_token)->toBeNull();
    });

    test('vacío pide que lo pegue, sin llamar a Mercado Pago', function () {
        Http::fake();

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->call('conectar')
            ->assertSee('Pegá el Access Token');

        Http::assertNothingSent();
    });

    test('"Probar la conexión" usa el token guardado', function () {
        conectarMercadoPago();
        Http::fake(['api.mercadopago.com/users/me' => Http::response(cuentaMercadoPago())]);

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->call('probarDeNuevo')
            ->assertSee('La conexión con Mercado Pago anda bien');

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer APP_USR-guardado'));
    });

    test('"Quitar credenciales" borra el token y apaga la seña', function () {
        conectarMercadoPago();
        Negocio::query()->update(['sena_tipo' => Negocio::SENA_PORCENTAJE]);

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->call('desconectar')
            ->assertSee('Quitamos las credenciales')
            ->assertSet('sena_tipo', Negocio::SENA_NINGUNA);

        $negocio = Negocio::first();
        expect($negocio->mp_access_token)->toBeNull()
            ->and($negocio->sena_tipo)->toBe(Negocio::SENA_NINGUNA)
            ->and($negocio->cobraSena())->toBeFalse();
    });
});

describe('reglas de la seña', function () {
    test('viene sin seña, con 30 % y 15 minutos sugeridos', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->assertSet('sena_tipo', Negocio::SENA_NINGUNA)
            ->assertSet('sena_porcentaje', 30)
            ->assertSet('sena_minutos_para_pagar', 15)
            ->assertSet('sena_devolucion', Negocio::DEVOLVER_A_TIEMPO);
    });

    test('no se puede activar sin Mercado Pago conectado', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_tipo', Negocio::SENA_PORCENTAJE)
            ->call('guardar')
            ->assertHasErrors(['sena_tipo'])
            ->assertSee('Primero conectá Mercado Pago');

        expect(Negocio::first()->sena_tipo)->toBe(Negocio::SENA_NINGUNA);
    });

    test('con Mercado Pago conectado guarda un porcentaje y muestra cómo queda', function () {
        conectarMercadoPago();
        $profesional = Profesional::factory()->create();
        $profesional->servicios()->attach([
            Servicio::factory()->create(['nombre' => 'Corte', 'precio' => 8000])->id,
            Servicio::factory()->create(['nombre' => 'Consulta', 'precio' => null])->id,
        ]);

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_tipo', Negocio::SENA_PORCENTAJE)
            ->set('sena_porcentaje', 50)
            ->assertSee('Corte ($ 8.000): seña $ 4.000')
            ->assertSee('Los servicios sin precio no piden seña')
            ->set('sena_minutos_para_pagar', 30)
            ->set('sena_devolucion', Negocio::DEVOLVER_NUNCA)
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertDispatched('senas-guardadas');

        $negocio = Negocio::first();
        expect($negocio->sena_tipo)->toBe(Negocio::SENA_PORCENTAJE)
            ->and($negocio->sena_porcentaje)->toBe(50)
            ->and($negocio->sena_minutos_para_pagar)->toBe(30)
            ->and($negocio->sena_devolucion)->toBe(Negocio::DEVOLVER_NUNCA)
            ->and($negocio->cobraSena())->toBeTrue();
    });

    test('un monto fijo acepta puntos de miles y pide un mínimo', function () {
        conectarMercadoPago();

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
            ->assertHasNoErrors();

        expect((int) Negocio::first()->sena_monto)->toBe(5000);
    });

    test('rechaza opciones que no están en la lista', function () {
        conectarMercadoPago();

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_tipo', 'regalado')
            ->set('sena_porcentaje', 33)
            ->set('sena_minutos_para_pagar', 5)
            ->call('guardar')
            ->assertHasErrors(['sena_tipo', 'sena_porcentaje', 'sena_minutos_para_pagar']);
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

    test('sin seña o sin Mercado Pago no se cobra', function () {
        $sinSena = new Negocio(['sena_tipo' => Negocio::SENA_NINGUNA]);
        $sinMp = new Negocio(['sena_tipo' => Negocio::SENA_PORCENTAJE]);

        expect($sinSena->senaPara(8000))->toBeNull()
            ->and($sinMp->cobraSena())->toBeFalse();
    });
});

describe('cliente de Mercado Pago', function () {
    test('sin conexión da un mensaje claro', function () {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        expect(fn () => (new MercadoPago('APP_USR-x'))->cuenta())
            ->toThrow(MercadoPagoError::class, 'No pudimos conectarnos con Mercado Pago');
    });

    test('un error del servidor de Mercado Pago también', function () {
        Http::fake(['*' => Http::response([], 500)]);

        expect(fn () => (new MercadoPago('APP_USR-x'))->cuenta())
            ->toThrow(MercadoPagoError::class, 'respondió con un error (500)');
    });

    test('sin token no llama', function () {
        Http::fake();

        expect(fn () => (new MercadoPago(null))->cuenta())->toThrow(MercadoPagoError::class, 'Todavía no cargaste');
        Http::assertNothingSent();
    });
});
