<?php

use App\Http\Controllers\AvisoMercadoPagoController;
use App\Livewire\Admin\CobroDeSenas;
use App\Livewire\Agenda;
use App\Livewire\MisTurnos;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\TurnoActualizado;
use App\Services\PagoDeSena;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request as PedidoHttp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Once;
use Livewire\Livewire;

// Sprint 8, HU5: avisos de Mercado Pago (webhook), pagos tardíos y devolución de la seña.
// "Ahora" es el lunes 7/12/2026 a las 08:00. Seña del 30 % de $ 8.000 = $ 2.400.

beforeEach(function () {
    Http::preventStrayRequests();
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00'));

    Negocio::create([
        'nombre' => 'Lola', 'anticipacion_minima_horas' => 0, 'intervalo_minutos' => 60, 'dias_maximos' => 14,
        'horas_para_cancelar' => 24,
        'sena_tipo' => Negocio::SENA_PORCENTAJE, 'sena_porcentaje' => 30, 'sena_minutos_para_pagar' => 15,
        'mp_access_token' => 'APP_USR-del-negocio', 'mp_cuenta' => 'Lola', 'mp_verificado_at' => now(),
    ]);
    foreach (range(1, 5) as $dia) {
        HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '09:00', 'cierre' => '12:00']);
    }

    $this->corte = Servicio::factory()->create(['nombre' => 'Corte', 'duracion_minutos' => 60, 'precio' => 8000]);
    $this->ana = Profesional::factory()->create();
    $this->ana->servicios()->attach($this->corte);
    $this->admin = User::factory()->admin()->create();
    $this->cliente = User::factory()->create(['name' => 'Carla']);
});

function turnoConSena(string $inicio = '2026-12-09 09:00'): Turno
{
    return app(ReservaDeTurnos::class)->reservar(
        User::firstWhere('name', 'Carla'), Servicio::first(), Profesional::first(), CarbonImmutable::parse($inicio),
    );
}

/** Mercado Pago responde por el pago 555 con estos datos. */
function pagoEnMercadoPago(Turno $turno, string $estado = 'approved', float $monto = 2400): void
{
    Http::fake([
        'api.mercadopago.com/v1/payments/555' => Http::response([
            'id' => 555, 'status' => $estado, 'external_reference' => 'turnero-'.$turno->id, 'transaction_amount' => $monto,
        ]),
        'api.mercadopago.com/v1/payments/555/refunds' => Http::response(['id' => 777, 'status' => 'approved'], 201),
    ]);
}

function senaPagada(Turno $turno): Turno
{
    $turno->update(['estado' => Turno::CONFIRMADO, 'sena_pagada_at' => now(), 'mp_pago_id' => '555']);

    return $turno->refresh();
}

describe('aviso de Mercado Pago (webhook)', function () {
    test('un aviso de pago aprobado confirma el turno, consultando el pago a Mercado Pago', function () {
        $turno = turnoConSena();
        pagoEnMercadoPago($turno);

        $this->postJson('/mercadopago/avisos?data.id=555&type=payment', ['type' => 'payment', 'action' => 'payment.created', 'data' => ['id' => '555']])
            ->assertOk()->assertJson(['ok' => true, 'turno' => $turno->id]);

        Http::assertSent(fn (PedidoHttp $r) => $r->url() === 'https://api.mercadopago.com/v1/payments/555'
            && $r->hasHeader('Authorization', 'Bearer APP_USR-del-negocio'));
        expect($turno->fresh()->estado)->toBe(Turno::CONFIRMADO)
            ->and($turno->fresh()->mp_pago_id)->toBe('555');
        Notification::assertSentTo($this->cliente, TurnoActualizado::class, fn ($n) => $n->tipo === TurnoActualizado::RESERVADO);
    });

    test('no hace falta sesión ni token CSRF', function () {
        $turno = turnoConSena();
        pagoEnMercadoPago($turno);

        // post (no postJson) como un formulario externo, sin sesión
        $this->post('/mercadopago/avisos', ['type' => 'payment', 'data' => ['id' => '555']])->assertOk();

        expect($turno->fresh()->estado)->toBe(Turno::CONFIRMADO);
    });

    test('un pago rechazado, de otra cosa o por menos plata no confirma', function () {
        $turno = turnoConSena();

        pagoEnMercadoPago($turno, 'rejected');
        $this->postJson('/mercadopago/avisos', ['type' => 'payment', 'data' => ['id' => '555']])->assertOk();
        expect($turno->fresh()->esperandoPago())->toBeTrue();

        pagoEnMercadoPago($turno, 'approved', 100);
        $this->postJson('/mercadopago/avisos', ['type' => 'payment', 'data' => ['id' => '555']])->assertOk();
        expect($turno->fresh()->esperandoPago())->toBeTrue();
    });

    test('ignora avisos que no son de pagos', function () {
        Http::fake();

        $this->postJson('/mercadopago/avisos', ['type' => 'merchant_order', 'data' => ['id' => '1']])->assertOk()->assertJson(['ignorado' => true]);
        $this->postJson('/mercadopago/avisos', ['type' => 'payment', 'data' => ['id' => 'nada; drop table']])->assertOk()->assertJson(['ignorado' => true]);

        Http::assertNothingSent();
    });

    test('si Mercado Pago no responde, contesta con error para que reintente', function () {
        turnoConSena();
        Http::fake(['*' => Http::response([], 500)]);

        $this->postJson('/mercadopago/avisos', ['type' => 'payment', 'data' => ['id' => '555']])->assertStatus(503);
    });

    test('con clave secreta, exige la firma de Mercado Pago', function () {
        Negocio::query()->update(['mp_webhook_secret' => encrypt('clave-secreta', false)]);
        Once::flush();
        $turno = turnoConSena();
        pagoEnMercadoPago($turno);

        $this->postJson('/mercadopago/avisos', ['type' => 'payment', 'data' => ['id' => '555']])->assertStatus(401);
        $this->postJson('/mercadopago/avisos', ['type' => 'payment', 'data' => ['id' => '555']], ['x-signature' => 'ts=1,v1=falsa'])->assertStatus(401);
        expect($turno->fresh()->esperandoPago())->toBeTrue();

        $v1 = hash_hmac('sha256', 'id:555;request-id:req-1;ts:1704908010;', 'clave-secreta');
        $this->postJson('/mercadopago/avisos', ['type' => 'payment', 'data' => ['id' => '555']], [
            'x-signature' => "ts=1704908010,v1={$v1}", 'x-request-id' => 'req-1',
        ])->assertOk();
        expect($turno->fresh()->estado)->toBe(Turno::CONFIRMADO);
    });

    test('la firma se arma como pide Mercado Pago', function () {
        $pedido = Request::create('/mercadopago/avisos', 'POST');
        $pedido->headers->set('x-signature', 'ts=99,v1='.hash_hmac('sha256', 'id:abc;ts:99;', 's'));

        expect(AvisoMercadoPagoController::firmaValida($pedido, 'ABC', 's'))->toBeTrue()
            ->and(AvisoMercadoPagoController::firmaValida($pedido, 'ABC', 'otra'))->toBeFalse();
    });

    test('la preferencia pide los avisos solo si el sitio es público con https', function () {
        expect(PagoDeSena::urlDeAvisos())->toBeNull(); // en los tests, http://localhost

        config(['app.url' => 'https://turnos.lola.com.ar']);
        url()->forceRootUrl('https://turnos.lola.com.ar');
        url()->forceScheme('https');
        expect(PagoDeSena::urlDeAvisos())->toBe('https://turnos.lola.com.ar/mercadopago/avisos?source_news=webhooks');

        url()->forceRootUrl('https://turnero.test');
        expect(PagoDeSena::urlDeAvisos())->toBeNull();
    });
});

describe('pago que llega tarde', function () {
    test('si el horario sigue libre, recupera el turno', function () {
        $turno = turnoConSena();
        $this->travel(16)->minutes();
        $turno->cancelar(Turno::CANCELADO_POR_VENCIMIENTO);
        pagoEnMercadoPago($turno);

        app(PagoDeSena::class)->procesarAviso('555');

        $turno->refresh();
        expect($turno->estado)->toBe(Turno::CONFIRMADO)
            ->and($turno->cancelado_por)->toBeNull()
            ->and($turno->senaPagada())->toBeTrue();
    });

    test('si alguien ya tomó el horario, la seña queda para devolver', function () {
        $turno = turnoConSena();
        $this->travel(16)->minutes();
        $turno->cancelar(Turno::CANCELADO_POR_VENCIMIENTO);
        Turno::factory()->for($this->ana)->for($this->corte)->el('2026-12-09 09:00', 60)->create();
        pagoEnMercadoPago($turno);

        app(PagoDeSena::class)->procesarAviso('555');

        $turno->refresh();
        expect($turno->estaCancelado())->toBeTrue()
            ->and($turno->senaPagada())->toBeTrue()
            ->and($turno->senaADevolver(Negocio::actual()))->toBeTrue();
    });

    test('el cron también encuentra los pagos tardíos del último día', function () {
        $turno = turnoConSena();
        $this->travel(16)->minutes();
        $turno->cancelar(Turno::CANCELADO_POR_VENCIMIENTO);
        Http::fake(['api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [
            ['id' => 555, 'status' => 'approved', 'transaction_amount' => 2400],
        ]])]);

        $this->artisan('turnero:senas')->expectsOutput('Señas: 1 pagadas, 0 vencidas.');

        expect($turno->fresh()->estado)->toBe(Turno::CONFIRMADO);
    });
});

describe('cuándo corresponde devolver', function () {
    test('si cancela el negocio, siempre', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        expect($turno->fresh()->senaADevolver(Negocio::actual()))->toBeTrue();
    });

    test('si cancela el cliente a tiempo, según la regla', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_CLIENTE);

        expect($turno->fresh()->senaADevolver(Negocio::actual()))->toBeTrue();

        Negocio::query()->update(['sena_devolucion' => Negocio::DEVOLVER_NUNCA]);
        Once::flush();
        expect($turno->fresh()->senaADevolver(Negocio::actual()))->toBeFalse();
    });

    test('si cancela tarde, no vino o no pagó, no', function () {
        $tarde = senaPagada(turnoConSena('2026-12-07 11:00'));
        $tarde->update(['estado' => Turno::CANCELADO, 'cancelado_por' => Turno::CANCELADO_POR_CLIENTE, 'cancelado_at' => now()]);
        $ausente = senaPagada(turnoConSena('2026-12-08 09:00'));
        $ausente->update(['estado' => Turno::AUSENTE]);
        $sinPagar = turnoConSena('2026-12-08 10:00');
        $sinPagar->cancelar(Turno::CANCELADO_POR_CLIENTE);

        $negocio = Negocio::actual();
        expect($tarde->fresh()->senaADevolver($negocio))->toBeFalse()
            ->and($ausente->fresh()->senaADevolver($negocio))->toBeFalse()
            ->and($sinPagar->fresh()->senaADevolver($negocio))->toBeFalse();
    });

    test('el email de cancelación le dice al cliente si se la devuelven', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        $mail = (new TurnoActualizado($turno->fresh(), TurnoActualizado::CANCELADO_POR_NEGOCIO))->toMail($this->cliente);
        expect(implode(' ', $mail->introLines))->toContain('Te vamos a devolver la seña de $ 2.400');
    });
});

describe('devolver la seña', function () {
    test('el admin la devuelve desde la Agenda y el cliente recibe un email', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
        pagoEnMercadoPago($turno);

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->assertSee('Señas para devolver (1)')
            ->call('devolverSena', $turno->id)
            ->assertSee('le devolvimos a Carla la seña de $ 2.400')
            ->assertDontSee('Señas para devolver');

        Http::assertSent(fn (PedidoHttp $r) => $r->method() === 'POST'
            && $r->url() === 'https://api.mercadopago.com/v1/payments/555/refunds'
            && $r->hasHeader('X-Idempotency-Key', 'devolucion-555'));
        $turno->refresh();
        expect($turno->senaDevuelta())->toBeTrue()->and($turno->mp_devolucion_id)->toBe('777');
        Notification::assertSentTo($this->cliente, TurnoActualizado::class, fn ($n) => $n->tipo === TurnoActualizado::SENA_DEVUELTA);
    });

    test('no se devuelve dos veces', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
        pagoEnMercadoPago($turno);

        app(PagoDeSena::class)->devolver($turno->fresh());
        app(PagoDeSena::class)->devolver($turno->fresh());

        Http::assertSentCount(1);
    });

    test('el profesional no puede devolver', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
        Http::fake();

        Livewire::actingAs($this->ana->user)->test(Agenda::class)->call('devolverSena', $turno->id);

        Http::assertNothingSent();
        expect($turno->fresh()->senaDevuelta())->toBeFalse();
    });

    test('si Mercado Pago falla, avisa y no la marca devuelta', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
        Http::fake(['*' => Http::response(['message' => 'error'], 400)]);

        Livewire::actingAs($this->admin)->test(Agenda::class)
            ->call('devolverSena', $turno->id)
            ->assertSee('No se pudo devolver la seña');

        expect($turno->fresh()->senaDevuelta())->toBeFalse();
    });

    test('el inicio del admin avisa las señas para devolver', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        $this->actingAs($this->admin)->get('/dashboard')->assertSee('Hay 1 seña para devolver');
        $this->actingAs($this->ana->user)->get('/dashboard')->assertDontSee('para devolver');
    });

    test('el cliente ve en Mis turnos que se la van a devolver y después que se devolvió', function () {
        $turno = senaPagada(turnoConSena());
        $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        Livewire::actingAs($this->cliente)->test(MisTurnos::class)
            ->assertSee('El negocio te va a devolver la seña de $ 2.400');

        $turno->update(['sena_devuelta_at' => now()]);

        Livewire::actingAs($this->cliente)->test(MisTurnos::class)
            ->assertSee('Te devolvimos la seña de $ 2.400');
    });
});

describe('Cobro de señas', function () {
    test('muestra la dirección de los avisos y guarda la clave secreta cifrada', function () {
        Livewire::actingAs($this->admin)->test(CobroDeSenas::class)
            ->assertSee('Avisos automáticos de pago')
            ->assertSee(route('mercadopago.avisos'))
            ->assertSee('Este sitio no es público todavía')
            ->set('claveWebhook', 'mi-clave')
            ->call('guardarClaveWebhook')
            ->assertSee('Guardamos la clave secreta')
            ->assertSet('claveWebhook', '');

        expect(Negocio::first()->mp_webhook_secret)->toBe('mi-clave')
            ->and(Negocio::first()->toArray())->not->toHaveKey('mp_webhook_secret');
    });
});
