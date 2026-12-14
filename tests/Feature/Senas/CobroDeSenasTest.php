<?php

use App\Livewire\Admin\CobroDeSenas;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 8, HU3: pantalla "Cobro de señas" (reglas de la seña).
// Sprint 9, HU2: sin Mercado Pago. Datos para transferir (alias o CBU/CVU) y plazo en horas.

beforeEach(function () {
    Negocio::create(['nombre' => 'Lola']);
    $this->admin = User::factory()->admin()->create();
});

function cargarAlias(): void
{
    Negocio::query()->update(['transferencia_alias' => 'lola.peluqueria']);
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

describe('datos para transferir', function () {
    test('guarda alias, CBU, titular, banco e instrucciones y muestra cómo lo ve el cliente', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->assertDontSee('Así lo ve el cliente')
            ->set('transferencia_alias', ' lola.peluqueria ')
            ->set('transferencia_cbu', '2850 5909 4009 0418 1352 01')
            ->set('transferencia_titular', 'Lola Pérez')
            ->set('transferencia_banco', 'Banco Macro')
            ->set('transferencia_instrucciones', 'Mandá el comprobante por WhatsApp.')
            ->call('guardarDatos')
            ->assertHasNoErrors()
            ->assertDispatched('datos-guardados')
            ->assertSee('Así lo ve el cliente')
            ->assertSee('CBU: ', false);

        $negocio = Negocio::first();
        expect($negocio->transferencia_alias)->toBe('lola.peluqueria')
            ->and($negocio->transferencia_cbu)->toBe('2850590940090418135201')
            ->and($negocio->transferencia_titular)->toBe('Lola Pérez')
            ->and($negocio->transferencia_banco)->toBe('Banco Macro')
            ->and($negocio->transferencia_instrucciones)->toBe('Mandá el comprobante por WhatsApp.')
            ->and($negocio->tieneDatosParaTransferir())->toBeTrue();
    });

    test('alcanza con el alias o con el CBU/CVU, pero uno hace falta', function () {
        $pantalla = Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('transferencia_titular', 'Lola')
            ->call('guardarDatos')
            ->assertHasErrors(['transferencia_alias' => 'required_without'])
            ->assertSee('Cargá el alias o el CBU/CVU');

        $pantalla->set('transferencia_cbu', '0000003100001234567815')->call('guardarDatos')->assertHasNoErrors()
            ->assertSee('CVU: ', false);
        expect(Negocio::first()->transferencia_alias)->toBeNull();
    });

    test('rechaza un alias con formato inválido y un CBU mal copiado', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('transferencia_alias', 'peña')
            ->set('transferencia_cbu', '2850590940090418135202')
            ->call('guardarDatos')
            ->assertHasErrors(['transferencia_alias' => 'regex', 'transferencia_cbu'])
            ->assertSee('El CBU/CVU no es válido')
            ->set('transferencia_cbu', '123')
            ->call('guardarDatos')
            ->assertSee('El CBU/CVU tiene 22 números');

        expect(Negocio::first()->tieneDatosParaTransferir())->toBeFalse();
    });

    test('al volver a entrar se ven los datos guardados', function () {
        cargarAlias();

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->assertSet('transferencia_alias', 'lola.peluqueria')
            ->assertSet('transferencia_cbu', '');
    });
});

describe('reglas de la seña', function () {
    test('viene sin seña, con 30 %, 24 horas para mandarla y devolución si cancela a tiempo', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->assertSet('sena_tipo', Negocio::SENA_NINGUNA)
            ->assertSet('sena_porcentaje', 30)
            ->assertSet('sena_horas_para_pagar', 24)
            ->assertSet('sena_devolucion', Negocio::DEVOLVER_A_TIEMPO);
    });

    test('no pide nada de Mercado Pago', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->assertSee('¿A dónde te transfieren?')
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

    test('con datos para transferir guarda un porcentaje, el plazo y la devolución', function () {
        cargarAlias();

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_tipo', Negocio::SENA_PORCENTAJE)
            ->set('sena_porcentaje', 50)
            ->set('sena_horas_para_pagar', 12)
            ->set('sena_devolucion', Negocio::DEVOLVER_NUNCA)
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertDispatched('senas-guardadas');

        $negocio = Negocio::first();
        expect($negocio->sena_tipo)->toBe(Negocio::SENA_PORCENTAJE)
            ->and($negocio->sena_porcentaje)->toBe(50)
            ->and($negocio->sena_horas_para_pagar)->toBe(12)
            ->and($negocio->sena_devolucion)->toBe(Negocio::DEVOLVER_NUNCA)
            ->and($negocio->cobraSena())->toBeTrue();
    });

    test('al reservar, el horario se guarda por el plazo elegido en horas', function () {
        Notification::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));
        Negocio::query()->update([
            'transferencia_alias' => 'lola.peluqueria', 'sena_tipo' => Negocio::SENA_PORCENTAJE, 'sena_horas_para_pagar' => 12,
            'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60,
        ]);
        Once::flush();
        HorarioAtencion::create(['dia_semana' => 2, 'apertura' => '09:00', 'cierre' => '12:00']);
        $corte = Servicio::factory()->create(['duracion_minutos' => 60, 'precio' => 8000]);
        $ana = Profesional::factory()->create();
        $ana->servicios()->attach($corte);

        $turno = app(ReservaDeTurnos::class)->reservar(User::factory()->create(), $corte, $ana, CarbonImmutable::parse('2026-12-08 09:00'));

        expect($turno->estado)->toBe(Turno::ESPERANDO_PAGO)
            ->and((int) $turno->sena_monto)->toBe(2400)
            ->and($turno->sena_vence_at->toDateTimeString())->toBe('2026-12-07 20:00:00');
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

    test('un monto fijo se guarda con datos para transferir', function () {
        cargarAlias();

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_tipo', Negocio::SENA_FIJA)
            ->set('sena_monto', '$ 5.000')
            ->call('guardar')
            ->assertHasNoErrors();

        expect((int) Negocio::first()->sena_monto)->toBe(5000);
    });

    test('rechaza opciones que no están en la lista', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->set('sena_tipo', 'regalado')
            ->set('sena_porcentaje', 33)
            ->set('sena_horas_para_pagar', 5)
            ->call('guardar')
            ->assertHasErrors(['sena_tipo', 'sena_porcentaje', 'sena_horas_para_pagar']);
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
