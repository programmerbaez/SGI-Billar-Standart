<?php

namespace App\Http\Controllers;

use App\Models\DetalleCuenta;
use App\Models\Factura;
use App\Models\Gasto;
use App\Models\Pago;
use App\Models\Turno;
use App\OperacionCaja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanzasController extends Controller
{
    public function index(Request $request): View
    {
        $datos = $request->validate([
            'periodo' => 'nullable|in:hoy,semana,mes,rango',
            'desde' => 'required_if:periodo,rango|nullable|date_format:Y-m-d',
            'hasta' => 'required_if:periodo,rango|nullable|date_format:Y-m-d|after_or_equal:desde',
        ]);
        $periodo = $datos['periodo'] ?? 'hoy';
        [$desde, $hasta] = match ($periodo) {
            'semana' => [today()->startOfWeek(), today()->endOfWeek()],
            'mes' => [today()->startOfMonth(), today()->endOfMonth()],
            'rango' => [Carbon::parse($datos['desde']), Carbon::parse($datos['hasta'])],
            default => [today(), today()],
        };
        $fechas = [$desde->toDateString(), $hasta->toDateString()];
        $horas = [$desde->startOfDay()->toDateTimeString(), $hasta->endOfDay()->toDateTimeString()];

        $ventas = DetalleCuenta::query()
            ->join('facturas', 'facturas.cuenta_id', '=', 'detalle_cuentas.cuenta_id')
            ->whereBetween('facturas.created_at', $horas)->whereNull('anulado_en');
        $tendencia = (clone $ventas)->selectRaw("DATE(facturas.created_at) AS fecha, COALESCE(SUM(CASE WHEN tipo_item IN ('tiempo', 'partida') THEN detalle_cuentas.subtotal ELSE 0 END), 0) AS billar, COALESCE(SUM(CASE WHEN tipo_item = 'producto' THEN detalle_cuentas.subtotal ELSE 0 END), 0) AS bar")
            ->groupByRaw('DATE(facturas.created_at)')->orderByRaw('DATE(facturas.created_at)')->get();
        $billar = (clone $ventas)->whereIn('tipo_item', ['tiempo', 'partida'])->sum('detalle_cuentas.subtotal');
        $bar = (clone $ventas)->where('tipo_item', 'producto');
        $totalesBar = (clone $bar)->selectRaw('COALESCE(SUM(detalle_cuentas.subtotal), 0) AS bar, COALESCE(SUM(cantidad * costo_unitario), 0) AS costo')->first();
        $ranking = $bar->selectRaw('producto_id, MAX(descripcion) AS nombre, SUM(cantidad) AS unidades, SUM(detalle_cuentas.subtotal - cantidad * costo_unitario) AS margen')->groupBy('producto_id');
        $vendidos = (clone $ranking)->orderByDesc('unidades')->limit(10)->get();
        $margenes = $ranking->orderByDesc('margen')->limit(10)->get();
        $mesas = (clone $ventas)->join('mesas', 'mesas.id', '=', 'detalle_cuentas.mesa_id')
            ->whereIn('tipo_item', ['partida', 'tiempo'])
            ->selectRaw("mesas.nombre, SUM(CASE WHEN tipo_item = 'partida' THEN cantidad ELSE 0 END) AS partidas, SUM(detalle_cuentas.subtotal) AS ingreso")
            ->groupBy('mesas.id', 'mesas.nombre')->orderByDesc('ingreso')->limit(10)->get();
        $gastos = Gasto::whereBetween('fecha', $fechas);
        $totalGastos = (clone $gastos)->sum('monto');
        $listaGastos = $gastos->latest('fecha')->latest('id')->paginate(15, pageName: 'gastos')->withQueryString();
        $recaudo = OperacionCaja::recaudo(Pago::whereBetween('created_at', $horas)->cursor());
        $facturas = Factura::whereBetween('created_at', $horas)->latest('id')->paginate(15, pageName: 'facturas')->withQueryString();

        return view('finanzas', compact('periodo', 'fechas', 'tendencia', 'billar', 'totalesBar', 'vendidos', 'margenes', 'mesas', 'totalGastos', 'listaGastos', 'recaudo', 'facturas'));
    }

    public function gasto(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'concepto' => 'required|string|max:255', 'categoria' => 'required|string|max:100',
            'monto' => 'required|integer|min:1|max:999999999', 'fecha' => 'required|date_format:Y-m-d|before_or_equal:today',
            'metodo_pago' => ['required', Rule::in(array_keys(OperacionCaja::MEDIOS))], 'caja' => 'nullable|boolean',
        ]);
        DB::transaction(function () use ($request, $datos) {
            $turno = null;
            if ($request->boolean('caja')) {
                $turno = Turno::whereNull('fecha_cierre')->first();
                OperacionCaja::exigir($turno && $datos['fecha'] === today()->toDateString(), 'Para descontar el gasto de caja, registra un gasto de hoy y abre un turno.');
            }
            unset($datos['caja']);
            Gasto::create($datos + ['user_id' => $request->user()->id, 'turno_id' => $turno?->id]);
        });

        return back()->with('aviso', 'Gasto registrado.');
    }

    public function caja(): View
    {
        $turno = Turno::whereNull('fecha_cierre')->first();
        $esperado = $turno ? OperacionCaja::arqueo($turno) : [];
        $ventas = $turno ? OperacionCaja::recaudo($turno->pagos()->cursor()) : [];
        $historial = Turno::whereNotNull('fecha_cierre')->latest('id')->paginate(12);

        return view('caja', compact('turno', 'esperado', 'ventas', 'historial'));
    }

    public function abrir(Request $request): RedirectResponse
    {
        $datos = $request->validate(['base_efectivo' => 'required|integer|min:0|max:999999999']);
        DB::transaction(function () use ($request, $datos) {
            OperacionCaja::exigir(! Turno::whereNull('fecha_cierre')->exists(), 'Ya hay un turno abierto.');
            Turno::create($datos + ['user_id' => $request->user()->id]);
        });

        return to_route('caja')->with('aviso', 'Turno abierto.');
    }

    public function cerrar(Request $request, Turno $turno): RedirectResponse
    {
        $reglas = array_fill_keys(array_map(fn ($medio) => "real.$medio", array_keys(OperacionCaja::MEDIOS)), 'required|integer|min:-999999999999|max:999999999999');
        $datos = $request->validate(array_replace($reglas, ['real.efectivo' => 'required|integer|min:0|max:999999999999', 'revision' => 'required|string|size:64']));
        DB::transaction(function () use ($request, $turno, $datos) {
            $turno->refresh();
            OperacionCaja::exigir(! $turno->fecha_cierre, 'El turno ya está cerrado.');
            $esperado = OperacionCaja::arqueo($turno);
            OperacionCaja::exigir(hash_equals(hash('sha256', json_encode($esperado)), $datos['revision']), 'Los movimientos de caja cambiaron. Revisa el arqueo actualizado antes de cerrar.');
            $turno->update([
                'fecha_cierre' => now(), 'cerrado_por' => $request->user()->id,
                'esperado' => $esperado, 'real' => array_map('intval', $datos['real']),
            ]);
        });

        return to_route('caja')->with('aviso', 'Turno cerrado.');
    }
}
