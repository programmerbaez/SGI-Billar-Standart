<?php

namespace App\Http\Controllers;

use App\Models\Anulacion;
use App\Models\Cuenta;
use App\Models\DetalleCuenta;
use App\Models\Mesa;
use App\Models\Plano;
use App\Models\Producto;
use App\OperacionCaja;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MesaController extends Controller
{
    public function index(): View
    {
        $mesas = Mesa::where('activa', true)->with(['cuentaActiva' => fn ($query) => $query
            ->withSum('detallesVigentes as total', 'subtotal')
            ->withSum(['detallesVigentes as partidas' => fn ($q) => $q->where('tipo_item', 'partida')], 'cantidad')
            ->withSum('pagos as abonado', 'total')])->orderBy('id')->get();
        $planos = collect();
        if (auth()->user()?->role === 'admin') {
            $planos = Plano::query()->with('elementos:id,plan_id,mesa_id')->orderBy('id')->get()
                ->map(fn (Plano $plano): array => [
                    'id' => $plano->id,
                    'name' => $plano->name,
                    'active' => $plano->active,
                    'mesa_ids' => $plano->elementos->pluck('mesa_id')->filter()->values()->all(),
                ])->values();
        }

        return view('tablero', compact('mesas', 'planos'));
    }

    public function datos(): JsonResponse
    {
        $mesas = DB::transaction(function () {
            return Mesa::where('activa', true)->with(['cuentaActiva' => fn ($query) => $query
                ->withSum('detallesVigentes as total', 'subtotal')
                ->withSum(['detallesVigentes as partidas' => fn ($q) => $q->where('tipo_item', 'partida')], 'cantidad')
                ->withSum('pagos as abonado', 'total')
                ->with(['detallesVigentes:id,cuenta_id,tipo_item,descripcion,cantidad,subtotal'])])
                ->orderBy('tipo')->orderBy('modalidad')->orderBy('id')->get();
        }, 3);
        $data = $mesas->map(function (Mesa $mesa, int $index): array {
            $cuenta = $mesa->cuentaActiva;

            return [
                'id' => $mesa->id,
                'nombre' => $mesa->nombre,
                'tipo' => $mesa->tipo,
                'modalidad' => $mesa->modalidad,
                'estado' => $mesa->estado,
                'tarifa_partida' => $mesa->tarifa_partida,
                'layout' => ['group' => $mesa->tipo.'-'.$mesa->modalidad, 'x' => 80 + ($index % 4) * 180, 'y' => 80 + intdiv($index, 4) * 140],
                'cuenta_activa' => $cuenta ? [
                    'id' => $cuenta->id,
                    'estado' => $cuenta->estado,
                    'fecha_apertura' => $cuenta->fecha_apertura,
                    'inicio_tiempo' => $cuenta->inicio_tiempo,
                    'tarifa_cronometro' => $cuenta->tarifa_cronometro,
                    'total' => $cuenta->total,
                    'partidas' => $cuenta->partidas,
                    'abonado' => $cuenta->abonado,
                    'detalles_vigentes' => $cuenta->detallesVigentes->map(fn (DetalleCuenta $detalle): array => [
                        'id' => $detalle->id,
                        'tipo_item' => $detalle->tipo_item,
                        'descripcion' => $detalle->descripcion,
                        'cantidad' => $detalle->cantidad,
                        'subtotal' => $detalle->subtotal,
                    ])->values(),
                ] : null,
            ];
        })->values();

        return response()->json(['data' => $data, 'snapshot_at' => now()->toISOString()]);
    }

    public function ver(Cuenta $cuenta): View|RedirectResponse
    {
        if ($cuenta->estado === 'pagada') {
            return to_route('cuentas.tirilla', $cuenta);
        }
        abort_if($cuenta->estado === 'anulada', 404);
        $cuenta->load(['mesa', 'detalles.pagos:id', 'pagos']);
        $productos = Producto::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'categoria', 'precio_venta', 'stock_actual']);
        $destinos = Mesa::where('activa', true)->where('estado', 'libre')->orderBy('nombre')->get();
        $total = $cuenta->detalles->whereNull('anulado_en')->sum('subtotal');

        return view('cuenta', compact('cuenta', 'productos', 'destinos', 'total'));
    }

    public function abrir(Request $request, Mesa $mesa): RedirectResponse
    {
        $cuenta = DB::transaction(function () use ($request, $mesa) {
            $mesa->refresh();
            OperacionCaja::exigir($mesa->activa && $mesa->estado === 'libre', 'La mesa ya no está disponible.');
            $mesa->update(['estado' => 'ocupada']);

            return $mesa->cuentas()->create([
                'user_id' => $request->user()->id, 'fecha_apertura' => now(), 'estado' => 'abierta',
            ]);
        });

        return to_route('cuentas.ver', $cuenta);
    }

    public function partidas(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $datos = $request->validate(['cantidad' => 'required|integer|min:1|max:999']);
        DB::transaction(function () use ($request, $cuenta, $datos) {
            $this->editable($cuenta);
            $mesa = $cuenta->mesa;
            OperacionCaja::exigir($mesa->tipo === 'billar', 'Esta mesa es de consumo.');
            $cuenta->detalles()->create([
                'tipo_item' => 'partida', 'mesa_id' => $mesa->id, 'descripcion' => 'Partidas de billar',
                'cantidad' => $datos['cantidad'], 'precio_unitario' => $mesa->tarifa_partida,
                'subtotal' => $datos['cantidad'] * $mesa->tarifa_partida, 'user_id' => $request->user()->id,
            ]);
        });

        return to_route('cuentas.ver', $cuenta);
    }

    public function pedido(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $datos = $request->validate(['producto_id' => 'required|integer', 'cantidad' => 'required|integer|min:1|max:999']);
        DB::transaction(function () use ($request, $cuenta, $datos) {
            $this->editable($cuenta);
            $producto = Producto::findOrFail($datos['producto_id']);
            OperacionCaja::exigir((bool) $producto->activo, 'El producto está archivado.');
            OperacionCaja::moverStock($producto, -$datos['cantidad'], 'venta', $request->user()->id, "Pedido de la cuenta #{$cuenta->id}");
            $cuenta->detalles()->create([
                'tipo_item' => 'producto', 'producto_id' => $producto->id, 'mesa_id' => $cuenta->mesa_id,
                'descripcion' => $producto->nombre, 'cantidad' => $datos['cantidad'],
                'precio_unitario' => $producto->precio_venta, 'costo_unitario' => $producto->precio_compra,
                'subtotal' => $datos['cantidad'] * $producto->precio_venta, 'user_id' => $request->user()->id,
            ]);
        });

        return to_route('cuentas.ver', $cuenta);
    }

    public function cronometro(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $datos = $request->validate(['accion' => 'required|in:iniciar,detener']);
        DB::transaction(function () use ($cuenta, $request, $datos) {
            $this->editable($cuenta);
            if ($datos['accion'] === 'iniciar') {
                OperacionCaja::exigir(! $cuenta->inicio_tiempo && $cuenta->mesa->tipo === 'billar' && $cuenta->mesa->tarifa_hora > 0, 'El cronómetro no se puede iniciar en esta mesa.');
                $cuenta->update([
                    'inicio_tiempo' => now(), 'tarifa_cronometro' => $cuenta->mesa->tarifa_hora,
                    'mesa_cronometro_id' => $cuenta->mesa_id,
                ]);

                return;
            }

            OperacionCaja::exigir($cuenta->inicio_tiempo !== null, 'No hay un cronómetro activo.');
            [$minutos, $total] = OperacionCaja::montoTiempo($cuenta);
            $cuenta->detalles()->create([
                'tipo_item' => 'tiempo', 'mesa_id' => $cuenta->mesa_cronometro_id, 'descripcion' => 'Tiempo libre',
                'cantidad' => $minutos, 'precio_unitario' => $cuenta->tarifa_cronometro,
                'subtotal' => $total, 'user_id' => $request->user()->id,
            ]);
            $cuenta->update(['inicio_tiempo' => null, 'tarifa_cronometro' => null, 'mesa_cronometro_id' => null]);
        });

        return to_route('cuentas.ver', $cuenta);
    }

    public function transferir(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $datos = $request->validate(['mesa_id' => 'required|integer|exists:mesas,id']);
        DB::transaction(function () use ($cuenta, $datos) {
            $this->editable($cuenta);
            $destino = Mesa::findOrFail($datos['mesa_id']);
            OperacionCaja::exigir($destino->activa && $destino->estado === 'libre', 'La mesa de destino ya no está disponible.');
            OperacionCaja::exigir(! $cuenta->inicio_tiempo || $destino->tipo === 'billar', 'Detén el cronómetro antes de transferir a una mesa de consumo.');
            $cuenta->mesa->update(['estado' => 'libre']);
            $destino->update(['estado' => 'ocupada']);
            $cuenta->update(['mesa_id' => $destino->id]);
        });

        return to_route('cuentas.ver', $cuenta);
    }

    public function anular(Request $request, DetalleCuenta $detalle): RedirectResponse
    {
        $datos = $request->validate(['motivo' => 'required|string|min:4|max:255']);
        DB::transaction(function () use ($request, $detalle, $datos) {
            $detalle->refresh();
            $this->editable($detalle->cuenta);
            OperacionCaja::exigir(! $detalle->anulado_en, 'El ítem ya fue anulado.');
            $this->registrarAnulacion($detalle, $request->user()->id, $datos['motivo']);
        });

        return to_route('cuentas.ver', $detalle->cuenta_id);
    }

    public function cancelar(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $datos = $request->validate(['motivo' => 'required|string|min:4|max:255']);
        DB::transaction(function () use ($request, $cuenta, $datos) {
            $this->editable($cuenta);
            foreach ($cuenta->detallesVigentes()->get() as $detalle) {
                $this->registrarAnulacion($detalle, $request->user()->id, $datos['motivo']);
            }
            Anulacion::create([
                'cuenta_id' => $cuenta->id, 'detalle_descripcion' => 'Cancelación de la cuenta',
                'monto' => 0, 'user_id' => $request->user()->id, 'motivo' => $datos['motivo'],
            ]);
            $cuenta->update(['estado' => 'anulada', 'fecha_cierre' => now(), 'inicio_tiempo' => null, 'tarifa_cronometro' => null, 'mesa_cronometro_id' => null]);
            $cuenta->mesa->update(['estado' => 'libre']);
        });

        return to_route('tablero')->with('aviso', 'Cuenta cancelada.');
    }

    private function editable(Cuenta $cuenta): void
    {
        $cuenta->refresh();
        OperacionCaja::exigir(in_array($cuenta->estado, ['abierta', 'por_cobrar']) && ! $cuenta->pagos()->exists(), 'La cuenta ya tiene pagos o está cerrada.');
        if ($cuenta->estado === 'por_cobrar') {
            $cuenta->update(['estado' => 'abierta']);
            $cuenta->mesa->update(['estado' => 'ocupada']);
        }
    }

    private function registrarAnulacion(DetalleCuenta $detalle, int $usuario, string $motivo): void
    {
        if ($detalle->producto_id) {
            OperacionCaja::moverStock($detalle->producto, $detalle->cantidad, 'ajuste', $usuario, "Anulación del ítem #{$detalle->id}");
        }
        $detalle->update(['anulado_en' => now()]);
        Anulacion::create([
            'cuenta_id' => $detalle->cuenta_id, 'detalle_cuenta_id' => $detalle->id,
            'detalle_descripcion' => $detalle->descripcion, 'monto' => $detalle->subtotal,
            'user_id' => $usuario, 'motivo' => $motivo,
        ]);
    }
}
