<?php

namespace Database\Factories;

use App\Models\Cuenta;
use App\Models\Factura;
use App\Models\Mesa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Factura> */
class FacturaFactory extends Factory
{
    public function definition(): array
    {
        return ['cuenta_id' => Cuenta::factory(['estado' => 'pagada', 'fecha_cierre' => now(), 'mesa_id' => Mesa::factory()]), 'numero_factura' => 'SB-'.fake()->unique()->numberBetween(1000, 999999), 'mesa_nombre' => fn ($datos) => Cuenta::findOrFail($datos['cuenta_id'])->mesa->nombre, 'subtotal' => 4000, 'total' => 4000, 'metodo_pago' => 'efectivo', 'monto_efectivo' => 4000, 'monto_recibido' => 5000, 'cambio' => 1000, 'user_id' => User::factory()];
    }
}
