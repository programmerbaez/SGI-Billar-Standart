<?php

namespace Database\Factories;

use App\Models\Cuenta;
use App\Models\Pago;
use App\Models\Turno;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pago> */
class PagoFactory extends Factory
{
    public function definition(): array
    {
        return ['operacion' => fake()->uuid(), 'cuenta_id' => Cuenta::factory(['estado' => 'por_cobrar']), 'turno_id' => Turno::factory(), 'user_id' => User::factory(), 'medios' => ['efectivo' => 4000], 'total' => 4000, 'monto_recibido' => 5000, 'cambio' => 1000];
    }
}
