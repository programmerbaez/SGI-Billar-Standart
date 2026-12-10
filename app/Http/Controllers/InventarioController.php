<?php

namespace App\Http\Controllers;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\OperacionCaja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventarioController extends Controller
{
    public function index(Request $request): View
    {
        $productos = Producto::orderByDesc('activo')->orderBy('nombre')->paginate(20, pageName: 'productos')->withQueryString();
        $producto = $request->filled('producto') ? Producto::findOrFail($request->integer('producto')) : null;
        $movimientos = MovimientoInventario::with(['producto', 'usuario'])
            ->when($producto, fn ($query) => $query->whereBelongsTo($producto, 'producto'))
            ->latest('id')->paginate(25, pageName: 'kardex')->withQueryString();

        return view('inventario', compact('productos', 'movimientos', 'producto'));
    }

    public function crear(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglas() + ['stock_actual' => 'required|integer|min:0|max:999999']);
        DB::transaction(function () use ($request, $datos) {
            $producto = Producto::create(array_replace($datos, ['stock_actual' => 0, 'activo' => true]));
            if ($datos['stock_actual']) {
                OperacionCaja::moverStock($producto, $datos['stock_actual'], 'entrada', $request->user()->id, 'Inventario inicial');
            }
        });

        return to_route('inventario')->with('aviso', 'Producto creado.');
    }

    public function editar(Request $request, Producto $producto): RedirectResponse
    {
        $datos = $request->validate($this->reglas($producto) + ['activo' => 'required|boolean']);
        $producto->update($datos);

        return to_route('inventario')->with('aviso', 'Producto actualizado.');
    }

    public function archivar(Producto $producto): RedirectResponse
    {
        $producto->update(['activo' => false]);

        return to_route('inventario')->with('aviso', 'Producto archivado.');
    }

    public function movimiento(Request $request, Producto $producto): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => 'required|in:entrada,merma,ajuste', 'cantidad' => 'required|integer|between:-999999,999999|not_in:0',
            'motivo' => 'required|string|max:255', 'proveedor' => 'nullable|required_if:tipo,entrada|string|max:120',
            'costo' => 'nullable|required_if:tipo,entrada|integer|min:0|max:999999999',
        ]);

        DB::transaction(function () use ($request, $producto, $datos) {
            $producto->refresh();
            $cantidad = (int) $datos['cantidad'];
            if ($datos['tipo'] === 'entrada') {
                OperacionCaja::exigir($cantidad > 0, 'La cantidad de una compra debe ser positiva.');
                $producto->update(['precio_compra' => $datos['costo']]);
            } elseif ($datos['tipo'] === 'merma') {
                $cantidad = -abs($cantidad);
            }
            OperacionCaja::moverStock($producto, $cantidad, $datos['tipo'], $request->user()->id, $datos['motivo'], $datos['tipo'] === 'entrada' ? $datos['proveedor'] : null);
        });

        return to_route('inventario', ['producto' => $producto->id])->with('aviso', 'Movimiento registrado.');
    }

    private function reglas(?Producto $producto = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120', Rule::unique('productos')->ignore($producto?->id)],
            'categoria' => ['required', Rule::in(Producto::CATEGORIAS)],
            'precio_compra' => 'required|integer|min:0|max:999999999',
            'precio_venta' => 'required|integer|min:1|max:999999999',
            'stock_minimo' => 'required|integer|min:0|max:999999',
        ];
    }
}
