@props(['titulo', 'filas', 'moneda' => true])
@php($maximo = max(1, collect($filas)->pluck('valor')->map(fn ($valor) => abs($valor))->max() ?? 0))
<section class="panel section">
    <h2>{{ $titulo }}</h2>
    @forelse($filas as $fila)
        <div class="chart-row">
            <div class="flex justify-between gap-3"><span>{{ $fila['nombre'] }}</span><b>{{ $moneda ? \App\OperacionCaja::cop($fila['valor']) : $fila['valor'] }}</b></div>
            @isset($fila['detalle'])<small class="muted">{{ $fila['detalle'] }}</small>@endisset
            <div class="chart-track" aria-hidden="true"><div @class(['chart-bar','negative' => $fila['valor'] < 0]) style="width: {{ 100 * abs($fila['valor']) / $maximo }}%"></div></div>
        </div>
    @empty
        <p class="empty">Sin datos en este periodo.</p>
    @endforelse
</section>
