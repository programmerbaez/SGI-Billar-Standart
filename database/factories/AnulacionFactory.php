<?php

namespace Database\Factories;

use App\Models\Anulacion;
use App\Models\DetalleCuenta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Anulacion> */
class AnulacionFactory extends Factory
{
    public function definition(): array
    {
        return ['detalle_cuenta_id' => DetalleCuenta::factory(['anulado_en' => now()]), 'cuenta_id' => fn ($datos) => DetalleCuenta::findOrFail($datos['detalle_cuenta_id'])->cuenta_id, 'detalle_descripcion' => 'Partidas de billar', 'monto' => 4000, 'user_id' => User::factory(['role' => 'admin']), 'motivo' => 'Registro duplicado'];
    }
}
