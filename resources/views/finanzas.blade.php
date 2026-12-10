<x-layout titulo="Finanzas">
    @php
        $cop = \App\OperacionCaja::cop(...);
        $medios = \App\OperacionCaja::MEDIOS;
        $bruto = $billar + $totalesBar->bar;
        $ganancia = $bruto - $totalesBar->costo - $totalGastos;
    @endphp
    <header class="page-head"><div><h1>Panel financiero</h1></div></header>
    <form method="get" action="{{ route('finanzas') }}" class="panel section mb-5" x-data="{ periodo: @js($periodo) }">
        <div class="inline-form">
            <label>Periodo<select name="periodo" x-model="periodo">@foreach(['hoy'=>'Hoy','semana'=>'Esta semana','mes'=>'Este mes','rango'=>'Rango personalizado'] as $valor=>$texto)<option value="{{ $valor }}">{{ $texto }}</option>@endforeach</select></label>
            <label x-show="periodo === 'rango'" x-cloak>Desde<input name="desde" type="date" value="{{ $fechas[0] }}" :disabled="periodo !== 'rango'" required></label>
            <label x-show="periodo === 'rango'" x-cloak>Hasta<input name="hasta" type="date" value="{{ $fechas[1] }}" :disabled="periodo !== 'rango'" required></label>
            <button class="button secondary">Aplicar filtro</button>
        </div>
    </form>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 mb-5">
        @foreach(['Ingresos brutos' => $bruto, 'Ingresos de billar' => $billar, 'Ventas del bar' => $totalesBar->bar, 'Costo de mercancía vendida' => $totalesBar->costo, 'Gastos operativos' => $totalGastos, 'Ganancia neta' => $ganancia] as $nombre => $valor)
            <div class="panel metric"><span class="muted">{{ $nombre }}</span><strong @class(['text-emerald-300' => $nombre === 'Ganancia neta' && $valor >= 0, 'text-amber-300' => $valor < 0])>{{ $cop($valor) }}</strong></div>
        @endforeach
    </div>
    <div class="grid gap-5 lg:grid-cols-2 mb-5">
        <x-ranking titulo="Productos más vendidos" :moneda="false" :filas="$vendidos->map(fn ($p) => ['nombre' => $p->nombre, 'valor' => $p->unidades])"/>
        <x-ranking titulo="Margen por producto" :filas="$margenes->map(fn ($p) => ['nombre' => $p->nombre, 'valor' => $p->margen])"/>
        <x-ranking titulo="Ingresos por mesa de billar" :filas="$mesas->map(fn ($m) => ['nombre' => $m->nombre, 'valor' => $m->ingreso, 'detalle' => $m->partidas.' partidas'])"/>
        <x-ranking titulo="Recaudo por medio de pago" :filas="collect($recaudo)->map(fn ($valor, $medio) => ['nombre' => $medios[$medio], 'valor' => $valor])"/>
    </div>
    <section class="panel section mb-5">
        <h2>Gastos operativos</h2>
        <form method="post" action="{{ route('gastos.crear') }}" class="grid gap-3">
            @csrf
            <div class="field-grid">
                <label>Concepto<input name="concepto" required maxlength="255"></label>
                <label>Categoría<input name="categoria" placeholder="Ej. mantenimiento" maxlength="100" required></label>
                <label>Monto (COP)<input name="monto" type="number" min="1" required></label>
                <label>Fecha<input name="fecha" type="date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></label>
                <label>Medio de pago<select name="metodo_pago">@foreach($medios as $clave => $texto)<option value="{{ $clave }}">{{ $texto }}</option>@endforeach</select></label>
            </div>
            <label class="check"><input type="checkbox" name="caja" value="1"> Descontar del turno de caja abierto</label>
            <button class="button primary justify-self-start">Registrar gasto</button>
        </form>
        <div class="table-wrap"><table><thead><tr><th>Fecha</th><th>Concepto</th><th>Categoría</th><th>Medio</th><th>Monto</th></tr></thead><tbody>
            @forelse($listaGastos as $gasto)
                <tr><td>{{ $gasto->fecha->format('d/m/Y') }}</td><td>{{ $gasto->concepto }}</td><td>{{ $gasto->categoria }}</td><td>{{ $medios[$gasto->metodo_pago] }}</td><td>{{ $cop($gasto->monto) }}</td></tr>
            @empty
                <tr><td colspan="5">Sin gastos registrados en este periodo.</td></tr>
            @endforelse
        </tbody></table></div>
        {{ $listaGastos->links() }}
    </section>
    <section class="panel section">
        <h2>Facturas del periodo</h2>
        <div class="table-wrap"><table><thead><tr><th>Factura</th><th>Fecha</th><th>Mesa</th><th>Total</th></tr></thead><tbody>
            @forelse($facturas as $factura)
                <tr><td><a class="back" href="{{ route('cuentas.tirilla', $factura->cuenta_id) }}">{{ $factura->numero_factura }}</a></td><td>{{ $factura->created_at->format('d/m/Y H:i') }}</td><td>{{ $factura->mesa_nombre }}</td><td>{{ $cop($factura->total) }}</td></tr>
            @empty
                <tr><td colspan="4">Sin facturas emitidas en este periodo.</td></tr>
            @endforelse
        </tbody></table></div>
        {{ $facturas->links() }}
    </section>
</x-layout>
