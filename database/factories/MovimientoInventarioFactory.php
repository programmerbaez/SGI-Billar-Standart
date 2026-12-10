<?php

namespace Database\Factories;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MovimientoInventario> */
class MovimientoInventarioFactory extends Factory
{
    public function definition(): array
    {
        return ['producto_id' => Producto::factory(), 'user_id' => User::factory(['role' => 'admin']), 'tipo' => 'entrada', 'cantidad' => 24, 'saldo' => 24, 'costo_unitario' => 2500, 'proveedor' => 'Distribuidora local', 'motivo' => 'Compra semanal'];
    }
}
