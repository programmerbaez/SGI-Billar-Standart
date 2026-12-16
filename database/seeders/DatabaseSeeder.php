<?php

namespace Database\Seeders;

use App\Models\Mesa;
use App\Models\Producto;
use App\Models\User;
use App\OperacionCaja;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $admin = User::firstOrCreate(['email' => 'admin@billar.com'], [
                'name' => 'Administrador', 'role' => 'admin', 'password' => 'password',
            ]);
            User::firstOrCreate(['email' => 'mesero@billar.com'], [
                'name' => 'Mesero', 'role' => 'mesero', 'password' => 'password',
            ]);

            foreach (['Pool 1' => 'Pool', 'Pool 2' => 'Pool', 'Pool 3' => 'Pool', 'Tres Bandas 1' => 'Tres Bandas'] as $nombre => $modalidad) {
                Mesa::firstOrCreate(['nombre' => $nombre], ['tipo' => 'billar', 'modalidad' => $modalidad, 'tarifa_partida' => 2000, 'tarifa_hora' => 12000]);
            }
            foreach (range(1, 4) as $numero) {
                Mesa::firstOrCreate(['nombre' => "Social $numero"], ['tipo' => 'consumo', 'tarifa_hora' => 0]);
            }

            $catalogo = [
                ['Águila', 'Cervezas', 2500, 4500, 48, 12],
                ['Poker', 'Cervezas', 2400, 4500, 48, 12],
                ['Club Colombia', 'Cervezas', 3400, 6000, 24, 8],
                ['Costeñita', 'Cervezas', 2000, 3500, 36, 12],
                ['Aguardiente', 'Licores', 51000, 80000, 8, 3],
                ['Ron', 'Licores', 56000, 90000, 6, 2],
                ['Gaseosa', 'Gaseosas/Aguas', 1800, 3500, 24, 6],
                ['Agua', 'Gaseosas/Aguas', 1200, 2500, 24, 6],
                ['De Todito', 'Mecato/Snacks', 2200, 4000, 18, 5],
                ['Papas', 'Mecato/Snacks', 1700, 3200, 18, 5],
                ['Tiza azul', 'Accesorios', 2500, 5000, 16, 4],
                ['Guante', 'Accesorios', 9000, 15000, 5, 2],
            ];

            foreach ($catalogo as [$nombre, $categoria, $costo, $precio, $cantidad, $minimo]) {
                $producto = Producto::firstOrCreate(['nombre' => $nombre], [
                    'categoria' => $categoria, 'precio_compra' => $costo, 'precio_venta' => $precio,
                    'stock_actual' => 0, 'stock_minimo' => $minimo,
                ]);
                if ($producto->wasRecentlyCreated) {
                    OperacionCaja::moverStock($producto, $cantidad, 'entrada', $admin->id, 'Inventario inicial de demostración');
                }
            }
        });
    }
}
