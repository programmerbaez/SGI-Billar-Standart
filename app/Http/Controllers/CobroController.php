<?php

namespace App\Http\Controllers;

use App\Models\Cuenta;
use App\Models\Pago;
use App\Models\Turno;
use App\OperacionCaja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CobroController extends Controller
{
    public function preparar(Cuenta $cuenta): RedirectResponse
    {
        DB::transaction(function () use ($cuenta) {
            $cuenta->refresh();
            OperacionCaja::exigir(in_array($cuenta->estado, ['abierta', 'por_cobrar']) && ! $cuenta->inicio_tiempo && $cuenta->detallesVigentes()->exists(), 'Agrega un ítem y detén el cronómetro antes de emitir la pre-cuenta.');
            $cuenta->update(['estado' => 'por_cobrar']);
            $cuenta->mesa->update(['estado' => 'por_cobrar']);
        });

        return to_route('cuentas.tirilla', $cuenta);
    }

    public function tirilla(Cuenta $cuenta): View
    {
        abort_unless(in_array($cuenta->estado, ['por_cobrar', 'pagada']), 404);
        $cuenta->load(['mesa', 'factura', 'detallesVigentes', 'pagos']);

        return view('tirilla', compact('cuenta'));
    }

    public function pagar(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $datos = $request->validate([
            'operacion' => 'required|uuid', 'modo' => 'required|in:total,igual,items',
            'partes' => 'nullable|required_if:modo,igual|integer|min:2|max:30',
            'items' => 'required_if:modo,items|array|max:500', 'items.*' => 'integer|distinct',
            'medios' => 'required|array:efectivo,nequi,daviplata,transferencia',
            'medios.*' => 'nullable|integer|min:0|max:999999999999',
            'recibido' => 'nullable|integer|min:0|max:999999999999',
        ]);

        $pagada = DB::transaction(function () use ($request, $cuenta, $datos) {
            $cuenta->refresh();
            $previo = Pago::where('operacion', $datos['operacion'])->first();
            if ($previo) {
                OperacionCaja::exigir($previo->cuenta_id === $cuenta->id, 'La referencia de pago ya está en uso.');

                return $cuenta->estado === 'pagada';
            }
            OperacionCaja::exigir($cuenta->estado === 'por_cobrar' && ! $cuenta->inicio_tiempo, 'Emite la pre-cuenta antes de cobrar.');
            $turno = Turno::whereNull('fecha_cierre')->first();
            OperacionCaja::exigir($turno !== null, 'Un administrador debe abrir el turno de caja antes de cobrar.');
            $total = $cuenta->detallesVigentes()->sum('subtotal');
            $pagos = $cuenta->pagos()->get();
            $saldo = $total - $pagos->sum('total');
            $modo = $datos['modo'];
            OperacionCaja::exigir(! $cuenta->division || $modo === $cuenta->division || $modo === 'total', 'Conserva la división anterior o cobra todo el saldo.');

            $items = [];
            $importe = $saldo;
            if ($modo === 'igual') {
                $partes = (int) $datos['partes'];
                OperacionCaja::exigir((! $cuenta->partes || $partes === $cuenta->partes) && $total >= $partes, 'El número de partes debe mantenerse y cada parte debe valer al menos un peso.');
                $importe = intdiv($total, $partes) + (int) ($pagos->count() < $total % $partes);
            } elseif ($modo === 'items') {
                $items = $cuenta->detallesVigentes()->whereDoesntHave('pagos')->whereIn('id', $datos['items'])->pluck('subtotal', 'id')->all();
                OperacionCaja::exigir(count($items) === count($datos['items']), 'La selección contiene ítems ya pagados o ajenos a esta cuenta.');
                $importe = array_sum($items);
            }

            $medios = array_filter(array_map('intval', $datos['medios']));
            $efectivo = $medios['efectivo'] ?? 0;
            $recibido = (int) ($datos['recibido'] ?? $efectivo);
            OperacionCaja::exigir($importe > 0 && $importe <= $saldo && array_sum($medios) === $importe, 'Los medios de pago deben sumar exactamente el importe a cobrar.');
            OperacionCaja::exigir($efectivo ? $recibido >= $efectivo : $recibido === 0, 'Revisa el efectivo entregado por el cliente.');

            $pago = $cuenta->pagos()->create([
                'operacion' => $datos['operacion'], 'turno_id' => $turno->id, 'user_id' => $request->user()->id,
                'medios' => $medios, 'total' => $importe, 'monto_recibido' => $recibido, 'cambio' => $recibido - $efectivo,
            ]);
            $pago->detalles()->attach(array_keys($items));

            if ($importe < $saldo) {
                $cuenta->update(['division' => $modo, 'partes' => $partes ?? null]);

                return false;
            }

            $pagos->push($pago);
            $totales = array_filter(OperacionCaja::recaudo($pagos));
            $cuenta->factura()->create([
                'numero_factura' => sprintf('SB-%06d', $cuenta->id), 'mesa_nombre' => $cuenta->mesa->nombre,
                'subtotal' => $total, 'total' => $total, 'metodo_pago' => count($totales) > 1 ? 'mixto' : array_key_first($totales),
                'monto_efectivo' => $totales['efectivo'] ?? 0, 'monto_transferencia' => $total - ($totales['efectivo'] ?? 0),
                'monto_recibido' => $pagos->sum('monto_recibido'), 'cambio' => $pagos->sum('cambio'), 'user_id' => $request->user()->id,
            ]);
            $cuenta->update(['estado' => 'pagada', 'fecha_cierre' => now()]);
            $cuenta->mesa->update(['estado' => 'libre']);

            return true;
        });

        return $pagada ? to_route('cuentas.tirilla', $cuenta) : to_route('cuentas.ver', $cuenta)->with('aviso', 'Abono registrado.');
    }
}
