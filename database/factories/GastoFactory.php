<?php

namespace Database\Factories;

use App\Models\Gasto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Gasto> */
class GastoFactory extends Factory
{
    public function definition(): array
    {
        return ['concepto' => 'Cambio de paño', 'categoria' => 'Mantenimiento', 'monto' => 150000, 'metodo_pago' => 'transferencia', 'user_id' => User::factory(['role' => 'admin']), 'fecha' => today()];
    }
}
