<?php

use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;

// Sprint 2, HU5: servicios y profesionales en la vidriera pública.

/** Crea un servicio que hace un profesional activo (así se muestra en la vidriera). */
function servicioOfrecido(array $datos = [], bool $activo = true): Servicio
{
    $servicio = $activo ? Servicio::factory()->create($datos) : Servicio::factory()->inactivo()->create($datos);
    Profesional::factory()->create()->servicios()->attach($servicio);

    return $servicio;
}

test('muestra los servicios activos en su orden, con duración y precio', function () {
    servicioOfrecido(['nombre' => 'Color completo', 'duracion_minutos' => 90, 'precio' => 25000, 'orden' => 2]);
    servicioOfrecido(['nombre' => 'Corte de pelo', 'duracion_minutos' => 45, 'precio' => 8000, 'orden' => 1, 'descripcion' => 'Incluye lavado']);
    servicioOfrecido(['nombre' => 'Consulta', 'duracion_minutos' => 30, 'precio' => null, 'orden' => 3]);

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['Servicios', 'Corte de pelo', 'Incluye lavado', '45 min', '$ 8.000', 'Color completo', '1 h 30 min', '$ 25.000', 'Consulta', '30 min']);
});

test('no muestra servicios inactivos', function () {
    servicioOfrecido(['nombre' => 'Corte']);
    servicioOfrecido(['nombre' => 'Barba vieja'], activo: false);

    $this->get('/')->assertSee('Corte')->assertDontSee('Barba vieja');
});

test('no muestra servicios que no hace ningún profesional activo', function () {
    servicioOfrecido(['nombre' => 'Corte']);
    Servicio::factory()->create(['nombre' => 'Barba sin nadie']);
    $soloInactivo = Servicio::factory()->create(['nombre' => 'Masaje de ex empleado']);
    Profesional::factory()->inactivo()->create()->servicios()->attach($soloInactivo);

    $this->get('/')->assertSee('Corte')->assertDontSee('Barba sin nadie')->assertDontSee('Masaje de ex empleado');
});

test('sin servicios ofrecidos no aparece la sección', function () {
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
