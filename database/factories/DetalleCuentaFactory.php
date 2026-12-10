<?php

namespace Database\Factories;

use App\Models\Cuenta;
use App\Models\DetalleCuenta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DetalleCuenta> */
class DetalleCuentaFactory extends Factory
{
    public function definition(): array
    {
        return ['cuenta_id' => Cuenta::factory(), 'mesa_id' => fn ($datos) => Cuenta::findOrFail($datos['cuenta_id'])->mesa_id, 'tipo_item' => 'partida', 'descripcion' => 'Partidas de billar', 'cantidad' => 2, 'precio_unitario' => 2000, 'subtotal' => 4000, 'user_id' => User::factory()];
    }
}
