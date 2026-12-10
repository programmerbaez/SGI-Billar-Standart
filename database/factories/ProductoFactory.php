<?php

namespace Database\Factories;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Producto> */
class ProductoFactory extends Factory
{
    public function definition(): array
    {
        return ['nombre' => 'Cerveza '.fake()->unique()->word(), 'categoria' => 'Cervezas', 'precio_compra' => 2500, 'precio_venta' => 4500, 'stock_actual' => 24, 'stock_minimo' => 6, 'activo' => true];
    }
}
