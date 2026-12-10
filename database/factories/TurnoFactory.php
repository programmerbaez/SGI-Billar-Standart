<?php

namespace Database\Factories;

use App\Models\Turno;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Turno> */
class TurnoFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(['role' => 'admin']), 'base_efectivo' => 50000];
    }
}
