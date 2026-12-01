<?php

use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;

// Sprint 2, HU5: servicios y profesionales en la vidriera pública.

test('muestra los servicios activos en su orden, con duración y precio', function () {
    Servicio::factory()->create(['nombre' => 'Color completo', 'duracion_minutos' => 90, 'precio' => 25000, 'orden' => 2]);
    Servicio::factory()->create(['nombre' => 'Corte de pelo', 'duracion_minutos' => 45, 'precio' => 8000, 'orden' => 1, 'descripcion' => 'Incluye lavado']);
    Servicio::factory()->create(['nombre' => 'Consulta', 'duracion_minutos' => 30, 'precio' => null, 'orden' => 3]);

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['Servicios', 'Corte de pelo', 'Incluye lavado', '45 min', '$ 8.000', 'Color completo', '1 h 30 min', '$ 25.000', 'Consulta', '30 min']);
});

test('no muestra servicios inactivos', function () {
    Servicio::factory()->create(['nombre' => 'Corte']);
    Servicio::factory()->inactivo()->create(['nombre' => 'Barba vieja']);

    $this->get('/')->assertSee('Corte')->assertDontSee('Barba vieja');
});

test('sin servicios activos no aparece la sección', function () {
    Servicio::factory()->inactivo()->create();

    $this->get('/')->assertDontSee('>Servicios<', false);
});

test('muestra los profesionales activos sin su email', function () {
    $lola = Profesional::factory()->for(User::factory()->profesional()->state(['name' => 'Lola García', 'email' => 'lola@privado.test']))
        ->create(['descripcion' => 'Colorista']);
    Profesional::factory()->inactivo()->for(User::factory()->profesional()->state(['name' => 'Ex Empleado']))->create();
    $admin = User::factory()->admin()->create(['name' => 'Paola Dueña', 'email' => 'paola@privado.test']);
    Profesional::factory()->for($admin)->create();

    $this->get('/')
        ->assertSee('Quiénes atienden')
        ->assertSee('Lola García')
        ->assertSee('Colorista')
        ->assertSee('Paola Dueña')
        ->assertDontSee('Ex Empleado')
        ->assertDontSee('lola@privado.test')
        ->assertDontSee('paola@privado.test');
});

test('sin profesionales activos no aparece la sección', function () {
    $this->get('/')->assertDontSee('Quiénes atienden');
});
