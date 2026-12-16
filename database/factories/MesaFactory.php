<?php

namespace Database\Factories;

use App\Models\Mesa;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Mesa> */
class MesaFactory extends Factory
{
    public function definition(): array
    {
        return ['nombre' => 'Pool '.fake()->unique()->numberBetween(10, 10000), 'tipo' => 'billar', 'modalidad' => 'Pool', 'estado' => 'libre', 'tarifa_partida' => 2000, 'tarifa_hora' => 12000, 'activa' => true];
    }
}
