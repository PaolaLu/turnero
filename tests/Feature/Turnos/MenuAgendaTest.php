<?php

use App\Models\Profesional;
use App\Models\User;

// Sprint 3, HU5: el menú ofrece "Agenda" al admin y al profesional, no al cliente.

test('el menú muestra Agenda al admin y al profesional', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')
        ->assertOk()->assertSee(route('agenda'));
    $this->actingAs(Profesional::factory()->create()->user)->get('/dashboard')
        ->assertOk()->assertSee(route('agenda'));
});

test('el menú no muestra Agenda al cliente', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')
        ->assertOk()->assertDontSee(route('agenda'))->assertSee(route('mis-turnos'));
});
