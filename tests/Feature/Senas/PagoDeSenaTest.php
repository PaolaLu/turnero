<?php

use App\Livewire\Admin\CobroDeSenas;
use App\Livewire\Agenda;
use App\Livewire\MisTurnos;
use App\Livewire\ReservarTurno;
use App\Models\Espera;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\AvisoAlNegocio;
use App\Notifications\LugarLiberado;
use App\Notifications\TurnoActualizado;
use App\Services\Disponibilidad;
use App\Services\PagoDeSena;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 8, HU4: reservar pagando la seña con Mercado Pago (simulado con Http::fake).
// "Ahora" es el lunes 7/12/2026 a las 08:00. Seña del 30 %, 15 minutos para pagar.
// Corte cuesta $ 8.000 (seña $ 2.400) y lo hace Ana, de lunes a viernes de 9 a 12.

beforeEach(function () {
    Http::preventStrayRequests();
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));

    Negocio::create([
        'nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60, 'dias_maximos' => 14,
        'sena_tipo' => Negocio::SENA_PORCENTAJE, 'sena_porcentaje' => 30, 'sena_minutos_para_pagar' => 15,
        'mp_access_token' => 'APP_USR-del-negocio', 'mp_cuenta' => 'Lola', 'mp_verificado_at' => now(),
    ]);
    foreach (range(1, 5) as $dia) {
        HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '09:00', 'cierre' => '12:00']);
    }

    $this->corte = Servicio::factory()->create(['nombre' => 'Corte', 'duracion_minutos' => 60, 'precio' => 8000]);
    $this->ana = Profesional::factory()->create();
    $this->ana->user->update(['name' => 'Ana']);
    $this->ana->servicios()->attach($this->corte);
    $this->admin = User::factory()->admin()->create();
    $this->cliente = User::factory()->create(['name' => 'Carla', 'telefono' => '11 2345 6789']);
});

function reservarConSena(?User $cliente = null, string $inicio = '2026-12-08 09:00'): Turno
{
    return app(ReservaDeTurnos::class)->reservar(
        $cliente ?? User::firstWhere('name', 'Carla'), Servicio::firstWhere('nombre', 'Corte'),
        Profesional::first(), CarbonImmutable::parse($inicio),
    );
}

function pagosDeMercadoPago(array $pagos): void
{
    Http::fake([
        'api.mercadopago.com/checkout/preferences' => Http::response([
            'id' => 'pref-123', 'init_point' => 'https://www.mercadopago.com.ar/checkout/v1/redirect?pref_id=pref-123',
            'sandbox_init_point' => 'https://sandbox.mercadopago.com.ar/checkout/v1/redirect?pref_id=pref-123',
        ], 201),
        'api.mercadopago.com/v1/payments/search*' => Http::response(['results' => $pagos]),
    ]);
}

function pagoAprobado(float $monto = 2400): array
{
    return ['id' => 987654321, 'status' => 'approved', 'transaction_amount' => $monto, 'currency_id' => 'ARS'];
}

function cambiarNegocio(array $datos): void
{
    Negocio::query()->update($datos);
    Once::flush();
}

describe('reservar', function () {
    test('con seña el turno queda esperando el pago, ocupa el horario y todavía no manda emails', function () {
        $turno = reservarConSena();

        expect($turno->estado)->toBe(Turno::ESPERANDO_PAGO)
            ->and((int) $turno->sena_monto)->toBe(2400)
            ->and($turno->sena_vence_at->toDateTimeString())->toBe('2026-12-07 08:15:00')
            ->and((new Disponibilidad)->horariosLibres($this->corte, $this->ana, CarbonImmutable::parse('2026-12-08'))->map->format('H:i')->all())
            ->toBe(['10:00', '11:00']);
        Notification::assertNothingSent();
    });

    test('sin seña configurada, sin Mercado Pago o sin precio, se reserva como siempre', function () {
        $sinPrecio = Servicio::factory()->create(['nombre' => 'Consulta', 'duracion_minutos' => 60, 'precio' => null]);
        $this->ana->servicios()->attach($sinPrecio);

        $turno = app(ReservaDeTurnos::class)->reservar($this->cliente, $sinPrecio, $this->ana, CarbonImmutable::parse('2026-12-08 10:00'));
        expect($turno->estado)->toBe(Turno::CONFIRMADO)->and($turno->sena_monto)->toBeNull();

        cambiarNegocio(['mp_access_token' => null, 'mp_verificado_at' => null]);
        expect(reservarConSena(null, '2026-12-08 11:00')->estado)->toBe(Turno::CONFIRMADO);

        cambiarNegocio(['mp_access_token' => encrypt('APP_USR-x', false), 'mp_verificado_at' => now(), 'sena_tipo' => Negocio::SENA_NINGUNA]);
        expect(reservarConSena(null, '2026-12-09 09:00')->estado)->toBe(Turno::CONFIRMADO);
    });

    test('la pantalla avisa la seña antes de confirmar y después ofrece pagarla', function () {
        Livewire::actingAs($this->cliente)->test(ReservarTurno::class)
            ->call('elegirServicio', $this->corte->id)
            ->call('elegirProfesional', (string) $this->ana->id)
            ->call('elegirDia', '2026-12-08')
            ->call('elegirHora', '09:00')
            ->assertSee('Para reservar pagás una seña de')
            ->assertSee('$ 2.400')
            ->assertSee('Tenés 15 minutos para pagar')
            ->assertSee('Reservar y pagar la seña')
            ->call('confirmar')
            ->assertSee('Falta un paso: pagá la seña')
            ->assertSee('08:15')
            ->assertSee(route('sena.pagar', Turno::sole()));
    });
});

describe('pagar', function () {
    test('lleva a Mercado Pago con una preferencia por el monto de la seña', function () {
        pagosDeMercadoPago([]);
        $turno = reservarConSena();

        $this->actingAs($this->cliente)->get(route('sena.pagar', $turno))
            ->assertRedirect('https://www.mercadopago.com.ar/checkout/v1/redirect?pref_id=pref-123');

        Http::assertSent(function (Request $r) use ($turno) {
            return $r->method() === 'POST'
                && $r->url() === 'https://api.mercadopago.com/checkout/preferences'
                && $r->hasHeader('Authorization', 'Bearer APP_USR-del-negocio')
                && $r['external_reference'] === 'turnero-'.$turno->id
                && $r['items'][0]['unit_price'] == 2400
                && $r['items'][0]['currency_id'] === 'ARS'
                && $r['binary_mode'] === true
                && str_starts_with($r['expiration_date_to'], '2026-12-07T08:15:00')
                && $r['back_urls']['success'] === route('sena.volver', $turno);
        });
        expect($turno->fresh()->mp_preferencia_id)->toBe('pref-123');
    });

    test('con una cuenta de prueba usa el link de prueba', function () {
        pagosDeMercadoPago([]);
        cambiarNegocio(['mp_cuenta_prueba' => true]);
        $turno = reservarConSena();

        $this->actingAs($this->cliente)->get(route('sena.pagar', $turno))
            ->assertRedirect('https://sandbox.mercadopago.com.ar/checkout/v1/redirect?pref_id=pref-123');
    });

    test('otro cliente no puede pagar ni ver el turno', function () {
        $turno = reservarConSena();

        $this->actingAs(User::factory()->create())->get(route('sena.pagar', $turno))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('sena.volver', $turno))->assertNotFound();
    });

    test('vencido el tiempo ya no se puede pagar', function () {
        Http::fake();
        $turno = reservarConSena();
        $this->travel(16)->minutes();

        $this->actingAs($this->cliente)->get(route('sena.pagar', $turno))
            ->assertRedirect(route('mis-turnos'))
            ->assertSessionHas('aviso', 'Ese turno ya no espera el pago de la seña.');
        Http::assertNothingSent();
    });

    test('si Mercado Pago no responde, vuelve a Mis turnos con un aviso', function () {
        Http::fake(['*' => Http::response([], 500)]);
        $turno = reservarConSena();

        $this->actingAs($this->cliente)->get(route('sena.pagar', $turno))
            ->assertRedirect(route('mis-turnos'))
            ->assertSessionHas('aviso', fn ($a) => str_contains($a, 'No pudimos abrir Mercado Pago'));
    });
});

describe('volver de Mercado Pago', function () {
    test('con el pago aprobado, el turno queda confirmado y salen los emails', function () {
        pagosDeMercadoPago([['id' => 1, 'status' => 'rejected', 'transaction_amount' => 2400], pagoAprobado()]);
        $turno = reservarConSena();

        $this->actingAs($this->cliente)->get(route('sena.volver', $turno).'?collection_status=approved&payment_id=987654321')
            ->assertRedirect(route('mis-turnos'))
            ->assertSessionHas('aviso', '¡Listo! Pagaste la seña y tu turno del Martes 8/12 a las 09:00 quedó reservado.');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/v1/payments/search')
            && $r['external_reference'] === 'turnero-'.$turno->id);

        $turno->refresh();
        expect($turno->estado)->toBe(Turno::CONFIRMADO)
            ->and($turno->sena_pagada_at)->not->toBeNull()
            ->and($turno->mp_pago_id)->toBe('987654321');
        Notification::assertSentTo($this->cliente, TurnoActualizado::class, fn ($n) => $n->tipo === TurnoActualizado::RESERVADO);
        Notification::assertSentTo($this->admin, AvisoAlNegocio::class, fn ($n) => $n->tipo === AvisoAlNegocio::NUEVO);
    });

    test('con confirmación manual, queda para aprobar', function () {
        cambiarNegocio(['confirmacion' => Negocio::CONFIRMACION_MANUAL]);
        pagosDeMercadoPago([pagoAprobado()]);
        $turno = reservarConSena();

        $this->actingAs($this->cliente)->get(route('sena.volver', $turno))
            ->assertSessionHas('aviso', fn ($a) => str_contains($a, 'El negocio tiene que confirmar'));

        expect($turno->fresh()->estado)->toBe(Turno::PENDIENTE);
    });

    test('sin pago todavía, sigue esperando', function () {
        pagosDeMercadoPago([]);
        $turno = reservarConSena();

        $this->actingAs($this->cliente)->get(route('sena.volver', $turno))
            ->assertSessionHas('aviso', fn ($a) => str_contains($a, 'Todavía no vemos el pago') && str_contains($a, '08:15'));

        expect($turno->fresh()->estado)->toBe(Turno::ESPERANDO_PAGO);
        Notification::assertNothingSent();
    });

    test('un pago por menos que la seña no confirma', function () {
        pagosDeMercadoPago([pagoAprobado(100)]);
        $turno = reservarConSena();

        expect(app(PagoDeSena::class)->confirmarPago($turno))->toBeFalse()
            ->and($turno->fresh()->estado)->toBe(Turno::ESPERANDO_PAGO);
    });

    test('confirmar dos veces no repite los emails', function () {
        pagosDeMercadoPago([pagoAprobado()]);
        $turno = reservarConSena();

        app(PagoDeSena::class)->confirmarPago($turno);
        app(PagoDeSena::class)->confirmarPago($turno->fresh());

        Notification::assertSentToTimes($this->cliente, TurnoActualizado::class, 1);
    });

    test('Mis turnos muestra el aviso de la vuelta', function () {
        session()->flash('aviso', 'Hola desde Mercado Pago');

        Livewire::actingAs($this->cliente)->test(MisTurnos::class)->assertSee('Hola desde Mercado Pago');
    });
});

describe('cron', function () {
    test('confirma los pagados, cancela los vencidos y deja los que todavía están a tiempo', function () {
        $pagado = reservarConSena();
        $vencido = reservarConSena(User::factory()->create(), '2026-12-08 10:00');
        $this->travel(10)->minutes();
        $aTiempo = reservarConSena(User::factory()->create(), '2026-12-08 11:00');
        $this->travel(6)->minutes(); // 08:16: los dos primeros vencieron (08:15), el tercero vence 08:25

        Http::fake(function (Request $r) use ($pagado) {
            return Http::response(['results' => $r['external_reference'] === 'turnero-'.$pagado->id ? [pagoAprobado()] : []]);
        });

        $this->artisan('turnero:senas')->expectsOutput('Señas: 1 pagadas, 1 vencidas.')->assertSuccessful();

        expect($pagado->fresh()->estado)->toBe(Turno::CONFIRMADO)
            ->and($vencido->fresh()->estado)->toBe(Turno::CANCELADO)
            ->and($vencido->fresh()->cancelado_por)->toBe(Turno::CANCELADO_POR_VENCIMIENTO)
            ->and($aTiempo->fresh()->estado)->toBe(Turno::ESPERANDO_PAGO);
        Notification::assertSentTo($vencido->cliente, TurnoActualizado::class, fn ($n) => $n->tipo === TurnoActualizado::SENA_VENCIDA);
        Notification::assertNotSentTo($this->admin, AvisoAlNegocio::class, fn ($n) => $n->turno->is($vencido));
    });

    test('al vencer, avisa a la lista de espera', function () {
        $turno = reservarConSena(null, '2026-12-08 09:00');
        foreach (['10:00', '11:00'] as $hora) {
            Turno::factory()->for($this->ana)->for($this->corte)->el("2026-12-08 {$hora}", 60)->create();
        }
        $espera = User::factory()->create();
        Espera::create(['cliente_id' => $espera->id, 'servicio_id' => $this->corte->id, 'fecha' => '2026-12-08']);
        pagosDeMercadoPago([]);
        $this->travel(16)->minutes();

        app(PagoDeSena::class)->revisarPendientes();

        expect($turno->fresh()->estaCancelado())->toBeTrue();
        Notification::assertSentTo($espera, LugarLiberado::class);
    });

    test('si Mercado Pago no responde, espera media hora antes de liberar el horario', function () {
        Http::fake(['*' => Http::response([], 503)]);
        $turno = reservarConSena();

        $this->travel(20)->minutes();
        app(PagoDeSena::class)->revisarPendientes();
        expect($turno->fresh()->esperandoPago())->toBeTrue();

        $this->travel(30)->minutes();
        app(PagoDeSena::class)->revisarPendientes();
        expect($turno->fresh()->estaCancelado())->toBeTrue();
    });
});

describe('mientras espera el pago', function () {
    test('el cliente lo ve en Mis turnos con el botón para pagar y puede desistir sin avisar al negocio', function () {
        $turno = reservarConSena();

        Livewire::actingAs($this->cliente)->test(MisTurnos::class)
            ->assertSee('Falta pagar la seña')
            ->assertSee('Pagar seña con Mercado Pago')
            ->assertSee(route('sena.pagar', $turno))
            ->assertDontSee('Cambiar día u hora')
            ->call('cancelar', $turno->id)
            ->assertSee('Turno cancelado');

        Notification::assertNotSentTo($this->admin, AvisoAlNegocio::class);
    });

    test('la Agenda lo muestra como esperando pago y después con la seña pagada', function () {
        pagosDeMercadoPago([pagoAprobado()]);
        $turno = reservarConSena();

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('irA', '2026-12-08')
            ->assertSee('Esperando pago')
            ->assertSee('Seña de $ 2.400 sin pagar')
            ->assertDontSee('Reprogramar');

        app(PagoDeSena::class)->confirmarPago($turno);

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('irA', '2026-12-08')
            ->assertSee('Seña pagada $ 2.400 con Mercado Pago. Resta $ 5.600.');
    });

    test('no se puede reprogramar ni marcar asistencia', function () {
        $turno = reservarConSena();
        $this->travelTo(CarbonImmutable::parse('2026-12-08 09:05'));

        expect($turno->sePuedeReprogramar())->toBeFalse()
            ->and($turno->sePuedeMarcarAsistencia())->toBeFalse();
    });
});

describe('emails', function () {
    test('el de turno reservado dice cuánto pagó y cuánto resta', function () {
        pagosDeMercadoPago([pagoAprobado()]);
        $turno = reservarConSena();
        app(PagoDeSena::class)->confirmarPago($turno);

        $mail = (new TurnoActualizado($turno->fresh(), TurnoActualizado::RESERVADO))->toMail($this->cliente);
        $negocio = (new AvisoAlNegocio($turno->fresh(), AvisoAlNegocio::NUEVO))->toMail($this->admin);

        expect(implode(' ', $mail->introLines))->toContain('pagaste $ 2.400 de seña; en el local abonás $ 5.600')
            ->and(implode(' ', $negocio->introLines))->toContain('Seña pagada con Mercado Pago:** $ 2.400');
    });

    test('el de seña vencida invita a reservar de nuevo', function () {
        $turno = reservarConSena();
        $mail = (new TurnoActualizado($turno, TurnoActualizado::SENA_VENCIDA))->toMail($this->cliente);

        expect($mail->subject)->toBe('Se venció el tiempo para pagar la seña: Martes 8/12 a las 09:00')
            ->and($mail->actionText)->toBe('Reservar otro turno');
    });
});

describe('modo simulado', function () {
    test('sin TURNERO_MP_SIMULADO, el simulador no existe', function () {
        $turno = reservarConSena();

        $this->actingAs($this->cliente)->get(route('sena.simulador', $turno))->assertNotFound();
    });

    test('con TURNERO_MP_SIMULADO se prueba todo sin Mercado Pago', function () {
        config(['turnero.mp_simulado' => true]);
        Http::fake();
        cambiarNegocio(['mp_access_token' => null, 'mp_verificado_at' => null]);

        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->assertSee('Modo de prueba activado')
            ->set('accessToken', 'SIMULADO')
            ->call('conectar')
            ->assertSee('Cuenta simulada');
        Once::flush();

        $turno = reservarConSena();
        $this->actingAs($this->cliente)->get(route('sena.pagar', $turno))->assertRedirect(route('sena.simulador', $turno));
        $this->actingAs($this->cliente)->get(route('sena.simulador', $turno))->assertOk()->assertSee('$ 2.400')->assertSee('Aprobar pago');
        $this->actingAs($this->cliente)->post(route('sena.simular', $turno), ['resultado' => 'aprobado'])
            ->assertRedirect(route('sena.volver', $turno));
        $this->actingAs($this->cliente)->get(route('sena.volver', $turno))
            ->assertSessionHas('aviso', fn ($a) => str_contains($a, 'Pagaste la seña'));

        expect($turno->fresh()->estado)->toBe(Turno::CONFIRMADO);
        Http::assertNothingSent();
    });
});
