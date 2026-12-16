<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_la_portada_presenta_el_billar_sin_pedir_inicio_de_sesion(): void
    {
        $this->get(route('portada'))
            ->assertOk()
            ->assertSee('Billar y bar')
            ->assertSee(route('login'))
            ->assertDontSee('Contraseña');
    }

    public function test_el_tablero_redirige_al_ingreso_si_no_hay_sesion(): void
    {
        $response = $this->get(route('tablero'));

        $response->assertRedirectToRoute('login');
        $this->get(route('login'))->assertOk()->assertSee('Iniciar sesión');
    }
}
