<?php

namespace Database\Factories;

use App\Models\Cuenta;
use App\Models\Mesa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cuenta> */
class CuentaFactory extends Factory
{
    public function definition(): array
    {
        return ['mesa_id' => Mesa::factory(['estado' => 'ocupada']), 'user_id' => User::factory(), 'fecha_apertura' => now(), 'estado' => 'abierta'];
    }
}
