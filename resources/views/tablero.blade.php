<x-layout titulo="Mesas">
    <header class="page-head">
        <div><h1>Tablero de mesas</h1></div>
        <div class="date"><x-icon name="reloj"/> {{ now()->translatedFormat('j \\d\\e F, Y') }}</div>
    </header>
    <div data-tablero>
        @php($estados = ['libre' => 'Libres', 'ocupada' => 'Ocupadas', 'por_cobrar' => 'Por cobrar'])
        <div class="grid grid-cols-3 gap-3 md:gap-4 mb-8">
            @foreach($estados as $estado => $texto)
                <div class="panel metric"><span class="status {{ $estado }}"><i></i>{{ $texto }}</span><strong>{{ $mesas->where('estado', $estado)->count() }}</strong></div>
            @endforeach
        </div>
        @foreach(['billar' => 'Mesas de billar', 'consumo' => 'Zona social'] as $tipo => $zona)
            <section class="mb-8" aria-label="{{ $zona }}">
                <h2 class="section-title"><x-icon :name="$tipo"/> {{ $zona }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @forelse($mesas->where('tipo', $tipo) as $mesa)
                        @php($cuenta = $mesa->cuentaActiva)
                        <article class="mesa-card {{ $mesa->estado }}">
                            <div class="flex items-start justify-between gap-2">
                                <span class="table-icon"><x-icon :name="$tipo"/></span>
                                <span class="status {{ $mesa->estado }}"><i></i>{{ ['libre' => 'Libre', 'ocupada' => 'Ocupada', 'por_cobrar' => 'Por cobrar'][$mesa->estado] }}</span>
                            </div>
                            <div>
                                <h3>{{ $mesa->nombre }}</h3>
                                <p class="muted">{{ $mesa->modalidad ?? 'Consumo' }}</p>
                            </div>
                            @if($cuenta)
                                <div class="grid gap-1" x-data="reloj({{ $cuenta->inicio_tiempo?->timestamp ?? 0 }}, {{ $cuenta->tarifa_cronometro ?? 0 }})">
                                    <strong x-text="cop({{ $cuenta->total - $cuenta->abonado }} + estimado)" class="table-total">{{ \App\OperacionCaja::cop($cuenta->total - $cuenta->abonado) }}</strong>
                                    <small class="muted">{{ $cuenta->partidas ?? 0 }} partidas · Desde {{ $cuenta->fecha_apertura->format('H:i') }} <span x-show="inicio" x-cloak>· <span x-text="formato"></span></span></small>
                                </div>
                                <a class="button secondary justify-between" href="{{ route('cuentas.ver', $cuenta) }}">{{ $mesa->estado === 'por_cobrar' ? 'Ver cobro' : 'Ver cuenta' }} <x-icon name="flecha"/></a>
                            @else
                                <p class="muted">{{ $tipo === 'billar' ? \App\OperacionCaja::cop($mesa->tarifa_partida).' por partida' : 'Disponible' }}</p>
                                <form method="post" action="{{ route('mesas.abrir', $mesa) }}" data-rapido>@csrf<button class="button open w-full justify-between">Abrir cuenta <x-icon name="mas"/></button></form>
                            @endif
                        </article>
                    @empty
                        <p class="muted">No hay mesas activas en esta zona.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
</x-layout>
