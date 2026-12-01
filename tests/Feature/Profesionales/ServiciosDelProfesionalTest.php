<?php

use App\Livewire\Admin\Profesionales;
use App\Livewire\Admin\Servicios;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

// Sprint 2, HU3: qué servicios hace cada profesional.

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->corte = Servicio::factory()->create(['nombre' => 'Corte', 'orden' => 1]);
    $this->color = Servicio::factory()->create(['nombre' => 'Color', 'orden' => 2]);
});

test('al crear un profesional se marcan sus servicios', function () {
    Livewire::actingAs($this->admin)->test(Profesionales::class)
        ->call('nuevo')
        ->assertSee('Servicios que hace')
        ->set('nombre', 'Lola')->set('email', 'lola@ejemplo.test')
        ->set('serviciosElegidos', [$this->corte->id, $this->color->id])
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSee('Hace: Corte, Color');

    expect(Profesional::sole()->servicios->pluck('nombre')->sort()->values()->all())->toBe(['Color', 'Corte']);
});

test('al editar se cargan los servicios marcados y se pueden quitar', function () {
    $profesional = Profesional::factory()->create();
    $profesional->servicios()->attach([$this->corte->id, $this->color->id]);

    Livewire::actingAs($this->admin)->test(Profesionales::class)
        ->call('editar', $profesional->id)
        ->assertSet('serviciosElegidos', fn ($ids) => collect($ids)->sort()->values()->all() === collect([$this->corte->id, $this->color->id])->sort()->values()->all())
        ->set('serviciosElegidos', [$this->corte->id])
        ->call('guardar')
        ->assertHasNoErrors();

    expect($profesional->servicios()->pluck('nombre')->all())->toBe(['Corte']);
});

test('el formulario solo ofrece servicios activos y conserva los inactivos ya asignados', function () {
    $barba = Servicio::factory()->inactivo()->create(['nombre' => 'Barba']);
    $profesional = Profesional::factory()->create();
    $profesional->servicios()->attach([$barba->id, $this->corte->id]);

    Livewire::actingAs($this->admin)->test(Profesionales::class)
        ->call('editar', $profesional->id)
        ->assertDontSee('Barba')
        ->set('serviciosElegidos', [$this->color->id])
        ->call('guardar');

    expect($profesional->servicios()->pluck('nombre')->sort()->values()->all())->toBe(['Barba', 'Color']);
});

test('no acepta servicios que no existen', function () {
    Livewire::actingAs($this->admin)->test(Profesionales::class)
        ->call('nuevo')
        ->set('nombre', 'Lola')->set('email', 'lola@ejemplo.test')
        ->set('serviciosElegidos', [9999])
        ->call('guardar')
        ->assertHasErrors('serviciosElegidos.0');

    expect(Profesional::count())->toBe(0);
});

test('sin servicios activos, el formulario invita a cargarlos', function () {
    Servicio::query()->update(['activo' => false]);

    Livewire::actingAs($this->admin)->test(Profesionales::class)
        ->call('nuevo')
        ->assertSee('Todavía no hay servicios activos');
});

test('el profesional sin servicios se marca en la lista', function () {
    Profesional::factory()->create();

    Livewire::actingAs($this->admin)->test(Profesionales::class)->assertSee('Sin servicios asignados');
});

describe('lista de servicios', function () {
    test('avisa si un servicio activo no lo hace nadie', function () {
        Livewire::actingAs($this->admin)->test(Servicios::class)
            ->assertSee('Nadie lo hace todavía: no aparece en el inicio ni se va a poder reservar.');
    });

    test('cuenta solo profesionales activos', function () {
        $activo = Profesional::factory()->create();
        $inactivo = Profesional::factory()->inactivo()->create();
        $activo->servicios()->attach($this->corte);
        $inactivo->servicios()->attach($this->corte);
        $inactivo->servicios()->attach($this->color);

        Livewire::actingAs($this->admin)->test(Servicios::class)
            ->assertSee('Lo hace 1 profesional')
            ->assertSeeInOrder(['Color', 'Nadie lo hace todavía']);
    });

    test('dice cuántos lo hacen', function () {
        Profesional::factory()->count(2)->create()->each(fn ($p) => $p->servicios()->attach($this->corte));

        Livewire::actingAs($this->admin)->test(Servicios::class)->assertSee('Lo hacen 2 profesionales');
    });

    test('un servicio inactivo no muestra el aviso', function () {
        Servicio::query()->update(['activo' => false]);

        Livewire::actingAs($this->admin)->test(Servicios::class)->assertDontSee('Nadie lo hace');
    });
});
