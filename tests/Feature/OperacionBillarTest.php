<?php

namespace Tests\Feature;

use App\Models\Anulacion;
use App\Models\Cuenta;
use App\Models\Factura;
use App\Models\Mesa;
use App\Models\MovimientoInventario;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Turno;
use App\Models\User;
use App\OperacionCaja;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperacionBillarTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_tablero_datos_expone_mesas_y_cuenta_activa_solo_a_usuarios_autenticados(): void
    {
        $mesa = Mesa::factory()->create(['tipo' => 'billar', 'estado' => 'ocupada', 'tarifa_partida' => 2000]);
        $cuenta = Cuenta::factory()->create(['mesa_id' => $mesa->id]);
        $cuenta->detalles()->create([
            'tipo_item' => 'partida', 'mesa_id' => $mesa->id, 'descripcion' => 'Partidas de billar',
            'cantidad' => 2, 'precio_unitario' => 2000, 'subtotal' => 4000, 'user_id' => $cuenta->user_id,
        ]);
        $inactiva = Mesa::factory()->create(['activa' => false]);

        $this->get(route('tablero.datos'))->assertRedirectToRoute('login');
        $response = $this->actingAs($cuenta->usuario)->get(route('tablero.datos'))->assertOk()
            ->assertJsonPath('data.0.id', $mesa->id)
            ->assertJsonPath('data.0.tarifa_partida', 2000)
            ->assertJsonPath('data.0.layout.x', 80)
            ->assertJsonPath('data.0.cuenta_activa.id', $cuenta->id)
            ->assertJsonPath('data.0.cuenta_activa.total', 4000)
            ->assertJsonPath('data.0.cuenta_activa.partidas', 2)
            ->assertJsonPath('data.0.cuenta_activa.detalles_vigentes.0.descripcion', 'Partidas de billar')
            ->assertJsonMissingPath('data.0.cuenta_activa.detalles_vigentes.0.costo_unitario')
            ->assertJsonMissingPath('data.0.cuenta_activa.pagos')
            ->assertJsonMissingPath('data.0.activa')
            ->assertJsonMissingPath('data.0.created_at')
            ->assertJsonMissingPath('data.0.cuenta_activa.user_id')
            ->assertJsonMissingPath('data.0.cuenta_activa.created_at')
            ->assertJsonMissingPath('data.0.cuenta_activa.detalles_vigentes.0.precio_unitario')
            ->assertJsonMissingPath('data.1');
        $response->assertJsonMissing(['id' => $inactiva->id]);
    }

    public function test_el_mesero_ingresa_y_solo_el_administrador_puede_anular_y_consultar_costos(): void
    {
        $mesero = User::factory()->create(['role' => 'mesero']);
        $admin = User::factory()->create(['role' => 'admin']);
        $mesa = Mesa::factory()->create();
        $producto = Producto::factory()->create(['precio_compra' => 2657, 'stock_actual' => 2]);

        $this->post(route('entrar'), ['email' => $mesero->email, 'password' => 'password'])->assertRedirectToRoute('tablero');
        $this->get(route('tablero'))->assertOk()->assertSee($mesa->nombre);
        $this->get(route('inventario'))->assertForbidden();
        $this->get(route('finanzas'))->assertForbidden();
        $this->get(route('caja'))->assertForbidden();
        $this->get(route('gestion'))->assertForbidden();

        $this->post(route('mesas.abrir', $mesa))->assertRedirect();
        $cuenta = $mesa->cuentaActiva()->firstOrFail();
        $this->post(route('cuentas.pedido', $cuenta), ['producto_id' => $producto->id, 'cantidad' => 2])->assertRedirect();
        $detalle = $cuenta->detalles()->firstOrFail();
        $this->assertSame(0, $producto->fresh()->stock_actual);
        $this->assertSame(2657, $detalle->costo_unitario);
        $this->get(route('cuentas.ver', $cuenta))->assertOk()->assertDontSee('2.657 COP');

        $ruta = route('detalles.anular', $detalle);
        $this->post($ruta, ['motivo' => 'Pedido incorrecto'])->assertForbidden();
        $this->assertNull($detalle->fresh()->anulado_en);
        $this->actingAs($admin)->post($ruta, ['motivo' => 'Pedido incorrecto'])->assertRedirectToRoute('cuentas.ver', $cuenta);
        $this->assertSame(2, $producto->fresh()->stock_actual);
        $this->assertDatabaseHas('auditoria_anulaciones', ['detalle_cuenta_id' => $detalle->id, 'user_id' => $admin->id, 'monto' => 9000]);
        $this->post($ruta, ['motivo' => 'Pedido incorrecto'])->assertSessionHasErrors('operacion');
        $this->assertSame(2, $producto->fresh()->stock_actual);
    }

    public function test_cancelar_cuenta_vacia_libera_la_mesa_y_deja_motivo_en_auditoria(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cuenta = Cuenta::factory()->create();

        $this->actingAs($admin)->post(route('cuentas.cancelar', $cuenta), ['motivo' => 'Cliente se retiró'])
            ->assertRedirectToRoute('tablero');

        $this->assertSame('anulada', $cuenta->fresh()->estado);
        $this->assertSame('libre', $cuenta->mesa->estado);
        $this->assertDatabaseHas('auditoria_anulaciones', [
            'cuenta_id' => $cuenta->id,
            'detalle_cuenta_id' => null,
            'motivo' => 'Cliente se retiró',
        ]);
    }

    public function test_stock_insuficiente_y_mesa_ocupada_no_crean_registros_parciales(): void
    {
        $cuenta = Cuenta::factory()->create();
        $producto = Producto::factory()->create(['stock_actual' => 1]);
        $this->actingAs($cuenta->usuario);
        $this->post(route('mesas.abrir', $cuenta->mesa_id))->assertSessionHasErrors('operacion');
        $this->post(route('cuentas.pedido', $cuenta), ['producto_id' => $producto->id, 'cantidad' => 2])->assertSessionHasErrors('operacion');
        $this->assertDatabaseCount('cuentas', 1);
        $this->assertDatabaseCount('detalle_cuentas', 0);
        $this->assertDatabaseCount('movimientos_inventario', 0);
        $this->assertSame(1, $producto->fresh()->stock_actual);
    }

    public function test_transferir_conserva_juego_y_cronometro_con_tarifa_original(): void
    {
        $this->freezeTime();
        $cuenta = Cuenta::factory()->create();
        $origen = $cuenta->mesa;
        $destino = Mesa::factory()->create(['tarifa_hora' => 18000]);
        $this->actingAs($cuenta->usuario);

        $this->post(route('cuentas.partidas', $cuenta), ['cantidad' => 5])->assertRedirect();
        $this->post(route('cuentas.cronometro', $cuenta), ['accion' => 'iniciar'])->assertRedirect();
        $this->post(route('cuentas.preparar', $cuenta))->assertSessionHasErrors('operacion');
        $this->post(route('cuentas.transferir', $cuenta), ['mesa_id' => $destino->id])->assertRedirect();
        $this->travel(61)->seconds();
        $this->post(route('cuentas.cronometro', $cuenta), ['accion' => 'detener'])->assertRedirect();
        $this->assertSame('libre', $origen->fresh()->estado);
        $this->assertSame($destino->id, $cuenta->fresh()->mesa_id);
        $this->assertDatabaseHas('detalle_cuentas', ['cuenta_id' => $cuenta->id, 'mesa_id' => $origen->id, 'tipo_item' => 'partida', 'subtotal' => 10000]);
        $this->assertDatabaseHas('detalle_cuentas', ['cuenta_id' => $cuenta->id, 'mesa_id' => $origen->id, 'tipo_item' => 'tiempo', 'cantidad' => 2, 'precio_unitario' => 12000, 'subtotal' => 400]);
    }

    public function test_cobro_por_items_y_mixto_cierra_la_cuenta_con_totales_historicos(): void
    {
        $cuenta = Cuenta::factory()->create();
        $producto = Producto::factory()->create();
        $turno = Turno::factory()->create();
        $this->actingAs($cuenta->usuario);
        $this->post(route('cuentas.partidas', $cuenta), ['cantidad' => 1])->assertRedirect();
        $this->post(route('cuentas.pedido', $cuenta), ['producto_id' => $producto->id, 'cantidad' => 1])->assertRedirect();
        $producto->update(['precio_compra' => 3500, 'precio_venta' => 8000]);
        $this->post(route('cuentas.preparar', $cuenta))->assertRedirectToRoute('cuentas.tirilla', $cuenta);
        $this->get(route('cuentas.tirilla', $cuenta))->assertOk()->assertSee('Pre-cuenta')->assertSee('$ 6.500 COP');
        $this->get(route('cuentas.ver', $cuenta))->assertOk()->assertSee('Cobrar cuenta');

        $pago = [
            'operacion' => (string) Str::uuid(), 'modo' => 'items', 'medios' => ['efectivo' => 2000],
            'items' => [$cuenta->detalles()->where('tipo_item', 'partida')->firstOrFail()->id], 'recibido' => 5000,
        ];
        $this->post(route('cuentas.pagar', $cuenta), $pago)->assertRedirectToRoute('cuentas.ver', $cuenta);
        $this->post(route('cuentas.pagar', $cuenta), $pago)->assertRedirect();
        $this->assertDatabaseCount('pagos', 1);
        $this->post(route('cuentas.pagar', $cuenta), array_replace($pago, ['operacion' => (string) Str::uuid()]))->assertSessionHasErrors('operacion');
        $this->post(route('cuentas.partidas', $cuenta), ['cantidad' => 1])->assertSessionHasErrors('operacion');

        $this->post(route('cuentas.pagar', $cuenta), [
            'operacion' => (string) Str::uuid(), 'modo' => 'total', 'medios' => ['nequi' => 3000, 'daviplata' => 1500],
        ])->assertRedirectToRoute('cuentas.tirilla', $cuenta);
        $this->assertDatabaseHas('facturas', ['cuenta_id' => $cuenta->id, 'total' => 6500, 'metodo_pago' => 'mixto', 'cambio' => 3000, 'monto_efectivo' => 2000, 'monto_transferencia' => 4500]);
        $this->assertSame('libre', $cuenta->mesa->fresh()->estado);
        $this->assertSame(2000, OperacionCaja::arqueo($turno)['efectivo'] - $turno->base_efectivo);
        $this->get(route('cuentas.tirilla', $cuenta))->assertOk()->assertSee('Factura final')->assertSee('Daviplata')->assertSee('Cambio');

        $this->actingAs($turno->usuario)->get(route('finanzas'))->assertOk()->assertSee('$ 2.500 COP')->assertSee('$ 4.000 COP');
    }

    public function test_partes_iguales_liquidan_el_residuo_en_pesos_y_requieren_un_turno(): void
    {
        $cuenta = Cuenta::factory()->create(['mesa_id' => Mesa::factory(['estado' => 'ocupada', 'tarifa_partida' => 2000])]);
        $this->actingAs($cuenta->usuario);
        $this->post(route('cuentas.partidas', $cuenta), ['cantidad' => 1])->assertRedirect();
        $this->post(route('cuentas.preparar', $cuenta))->assertRedirect();
        $pago = ['modo' => 'igual', 'partes' => 3, 'medios' => ['transferencia' => 667]];
        $this->post(route('cuentas.pagar', $cuenta), $pago + ['operacion' => (string) Str::uuid()])->assertSessionHasErrors('operacion');
        Turno::factory()->create();
        foreach ([667, 667, 666] as $monto) {
            $this->post(route('cuentas.pagar', $cuenta), array_replace($pago, [
                'operacion' => (string) Str::uuid(), 'medios' => ['transferencia' => $monto],
            ]))->assertRedirect();
        }
        $this->assertSame([667, 667, 666], $cuenta->pagos()->orderBy('id')->pluck('total')->all());
        $this->assertSame(2000, Factura::firstOrFail()->total);
    }

    public function test_compras_gastos_y_cierre_de_caja_guardan_saldos_y_diferencias(): void
    {
        $this->freezeTime();
        $admin = User::factory()->create(['role' => 'admin']);
        $producto = Producto::factory()->create();
        $this->actingAs($admin);
        $this->get(route('gestion'))->assertOk();
        $this->get(route('inventario'))->assertOk();
        $this->get(route('caja'))->assertOk();
        $this->post(route('productos.movimiento', $producto), [
            'tipo' => 'entrada', 'cantidad' => 5, 'costo' => 2900, 'proveedor' => 'Bebidas Bogotá', 'motivo' => 'Compra semanal',
        ])->assertRedirect();
        $this->assertSame(29, $producto->fresh()->stock_actual);
        $this->assertDatabaseHas('movimientos_inventario', ['producto_id' => $producto->id, 'saldo' => 29, 'costo_unitario' => 2900]);
        $this->get(route('inventario'))->assertOk()->assertSee('Bebidas Bogotá');

        $this->post(route('caja.abrir'), ['base_efectivo' => 50000])->assertRedirectToRoute('caja');
        $turno = Turno::firstOrFail();
        $esperadoAnterior = OperacionCaja::arqueo($turno);
        $this->post(route('gastos.crear'), [
            'concepto' => 'Hielo', 'categoria' => 'Insumos', 'fecha' => today()->toDateString(),
            'monto' => 5000, 'metodo_pago' => 'efectivo', 'caja' => 1,
        ])->assertRedirect();
        $this->get(route('caja'))->assertOk()->assertSee('$ 45.000 COP');
        $esperadoReal = OperacionCaja::arqueo($turno);
        $real = ['efectivo' => 44800, 'nequi' => 0, 'daviplata' => 0, 'transferencia' => 0];
        $this->post(route('caja.cerrar', $turno), [
            'real' => $real, 'revision' => hash('sha256', json_encode($esperadoAnterior)),
        ])->assertSessionHasErrors('operacion');
        $this->post(route('caja.cerrar', $turno), [
            'real' => $real, 'revision' => hash('sha256', json_encode($esperadoReal)),
        ])->assertRedirectToRoute('caja');
        $this->assertNotNull($turno->fresh()->fecha_cierre);
        $this->assertSame(45000, $turno->fresh()->esperado['efectivo']);
        $this->get(route('caja'))->assertOk()->assertSee('$ -200 COP');
    }

    public function test_tendencia_financiera_usa_fecha_de_factura_y_excluye_detalles_anulados(): void
    {
        $this->freezeTime();
        $admin = User::factory()->create(['role' => 'admin']);
        $cuenta = Cuenta::factory()->create();
        $mesa = $cuenta->mesa;
        $vigenteBillar = $cuenta->detalles()->create([
            'tipo_item' => 'partida', 'mesa_id' => $mesa->id, 'descripcion' => 'Partida vigente',
            'cantidad' => 2, 'precio_unitario' => 1000, 'subtotal' => 2000, 'user_id' => $admin->id,
        ]);
        $cuenta->detalles()->create([
            'tipo_item' => 'producto', 'mesa_id' => $mesa->id, 'descripcion' => 'Producto vigente',
            'cantidad' => 1, 'precio_unitario' => 3000, 'subtotal' => 3000, 'user_id' => $admin->id,
            'producto_id' => Producto::factory(['nombre' => 'Producto financiero'])->create()->id, 'costo_unitario' => 1500,
        ]);
        $cuenta->detalles()->create([
            'tipo_item' => 'partida', 'mesa_id' => $mesa->id, 'descripcion' => 'Partida anulada',
            'cantidad' => 1, 'precio_unitario' => 9000, 'subtotal' => 9000, 'user_id' => $admin->id,
            'anulado_en' => now(),
        ]);
        $cuenta->detalles()->create([
            'tipo_item' => 'partida', 'mesa_id' => $mesa->id, 'descripcion' => 'Partida rankeable',
            'cantidad' => 1, 'precio_unitario' => 1000, 'subtotal' => 1000, 'user_id' => $admin->id,
        ]);
        $cuenta->detalles()->create([
            'tipo_item' => 'producto', 'mesa_id' => $mesa->id, 'descripcion' => 'Producto rankeable',
            'cantidad' => 1, 'precio_unitario' => 3000, 'subtotal' => 3000, 'user_id' => $admin->id,
            'producto_id' => Producto::factory(['nombre' => 'Producto rango'])->create()->id, 'costo_unitario' => 1000,
        ]);
        $cuenta->update(['estado' => 'pagada']);
        $factura = Factura::factory()->create(['cuenta_id' => $cuenta->id, 'created_at' => now()->subDay()]);
        $invoiceDayStart = now()->subDay()->startOfDay();
        $invoiceDayEnd = now()->subDay()->endOfDay();
        $factura->created_at = $invoiceDayStart->copy()->addHours(10);
        $factura->save();
        $this->travel(2)->days();
        $vigenteBillar->created_at = now();
        $vigenteBillar->save();
        $cuenta->detalles()->where('descripcion', 'Partida rankeable')->update(['created_at' => now()]);
        $cuenta->detalles()->where('descripcion', 'Producto rankeable')->update(['created_at' => now()]);
        $turno = Turno::factory()->create();
        Pago::factory()->create([
            'cuenta_id' => $cuenta->id, 'turno_id' => $turno->id, 'user_id' => $admin->id,
            'medios' => ['efectivo' => 1000], 'total' => 1000,
        ]);

        $response = $this->actingAs($admin)->get(route('finanzas', ['periodo' => 'rango', 'desde' => $invoiceDayStart->toDateString(), 'hasta' => $invoiceDayEnd->toDateString()]))->assertOk();
        $response->assertViewHas('tendencia', function ($tendencia) {
            return $tendencia->count() === 1
                && (int) $tendencia[0]->billar === 3000
                && (int) $tendencia[0]->bar === 6000;
        });
    }

    public function test_inventario_filtra_productos_kardex_y_conserva_filtros_en_paginacion(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $producto = Producto::factory()->create(['nombre' => 'Cerveza filtro', 'categoria' => 'Cervezas', 'activo' => true, 'stock_actual' => 3, 'stock_minimo' => 3]);
        Producto::factory()->create(['nombre' => 'Archivado distinto', 'categoria' => 'Licores', 'activo' => false]);
        $movimiento = MovimientoInventario::factory()->create([
            'producto_id' => $producto->id, 'user_id' => $admin->id, 'tipo' => 'entrada', 'created_at' => '2026-12-15 12:00:00',
        ]);
        MovimientoInventario::factory()->create([
            'user_id' => $admin->id, 'tipo' => 'merma', 'created_at' => '2026-12-16 12:00:00',
        ]);
        $params = [
            'categoria' => 'Cervezas', 'estado' => 'bajo', 'busqueda' => 'Cerveza',
            'producto' => $producto->id, 'tipo_movimiento' => 'entrada', 'desde' => '2026-12-15', 'hasta' => '2026-12-15',
        ];

        $response = $this->actingAs($admin)->get(route('inventario', $params))->assertOk();
        $response->assertViewHas('productos', fn ($productos) => $productos->total() === 1 && $productos->first()->is($producto));
        $response->assertViewHas('movimientos', fn ($movimientos) => $movimientos->total() === 1 && $movimientos->first()->is($movimiento));
        $this->get(route('inventario', $params + ['productos' => 2, 'kardex' => 2]))
            ->assertOk()->assertSee('categoria=Cervezas')->assertSee('tipo_movimiento=entrada');
        $this->get(route('inventario', ['estado' => 'invalid']))->assertSessionHasErrors('estado');
    }

    public function test_gestion_filtra_solo_auditoria_y_entrega_tab_validada(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cuenta = Cuenta::factory()->create();
        $cuenta->update(['estado' => 'anulada']);
        $detalle = $cuenta->detalles()->create([
            'tipo_item' => 'partida', 'mesa_id' => $cuenta->mesa_id, 'descripcion' => 'Detalle',
            'cantidad' => 1, 'precio_unitario' => 1000, 'subtotal' => 1000, 'user_id' => $admin->id,
        ]);
        $anulacion = Anulacion::create([
            'cuenta_id' => $cuenta->id, 'detalle_cuenta_id' => $detalle->id, 'detalle_descripcion' => 'Detalle',
            'monto' => 1000, 'user_id' => $admin->id, 'motivo' => 'Cliente canceló pedido',
        ]);
        $anulacion->created_at = now()->subDay();
        $anulacion->save();
        $otraAnulacion = Anulacion::create([
            'cuenta_id' => $cuenta->id, 'detalle_cuenta_id' => $detalle->id, 'detalle_descripcion' => 'Detalle',
            'monto' => 1000, 'user_id' => $admin->id, 'motivo' => 'Otro motivo',
        ]);
        $otraAnulacion->created_at = now();
        $otraAnulacion->save();

        $response = $this->actingAs($admin)->get(route('gestion', [
            'tab' => 'auditoria', 'desde' => now()->subDay()->toDateString(), 'hasta' => now()->subDay()->toDateString(), 'busqueda' => 'Cliente',
        ]))->assertOk();
        $response->assertViewHas('tab', 'auditoria');
        $response->assertViewHas('anulaciones', fn ($anulaciones) => $anulaciones->total() === 1 && $anulaciones->first()->is($anulacion));
        $response->assertViewHas('mesas', fn ($mesas) => $mesas->isNotEmpty());
        $response->assertViewHas('usuarios', fn ($usuarios) => $usuarios->contains('id', $admin->id));
        $this->get(route('gestion', ['tab' => 'invalida']))->assertSessionHasErrors('tab');
        $this->actingAs(User::factory()->create(['role' => 'mesero']))->get(route('gestion', ['tab' => 'auditoria']))->assertForbidden();
    }
}
