<x-layout titulo="Mesas">
    <header class="page-head">
        <div><h1>Tablero de mesas</h1></div>
        <div class="date"><x-icon name="calendario"/> {{ now()->translatedFormat('j \\d\\e F, Y') }}</div>
    </header>
    <div x-data="{ filtro: '' }">
        <div class="flex items-center justify-between mb-3">
            <span class="muted text-sm">Filtrar por estado</span>
            <button class="reset-filter" x-cloak x-show="filtro" @click="filtro = ''">Ver todas</button>
        </div>
        <div data-tablero>
        @php($estados = ['libre' => 'Libres', 'ocupada' => 'Ocupadas', 'por_cobrar' => 'Por cobrar'])
        <div class="grid grid-cols-3 gap-2 md:gap-4 mb-8" role="group" aria-label="Filtrar por estado">
            @foreach($estados as $estado => $texto)
                <button class="panel metric status-filter {{ $estado }}" :aria-pressed="filtro === '{{ $estado }}' ? 'true' : 'false'" @click="filtro = filtro === '{{ $estado }}' ? '' : '{{ $estado }}'">
                    <span class="status {{ $estado }}"><i></i>{{ $texto }}</span>
                    <strong>{{ $mesas->where('estado', $estado)->count() }}</strong>
                </button>
            @endforeach
        </div>
        @foreach(['billar' => 'Mesas de billar', 'consumo' => 'Zona social'] as $tipo => $zona)
            @php($mesasZona = $mesas->where('tipo', $tipo))
            @php($cantidades = $mesasZona->countBy('estado'))
            <section class="mb-8" aria-label="{{ $zona }}" x-data="{ cantidades: @js($cantidades) }">
                <h2 class="section-title"><x-icon :name="$tipo"/> {{ $zona }} <span class="zone-count" x-text="filtro ? cantidades[filtro] || 0 : {{ $mesasZona->count() }}">{{ $mesasZona->count() }}</span></h2>
                <div class="mesa-grid">
                    @forelse($mesasZona as $mesa)
                        @php($cuenta = $mesa->cuentaActiva)
                        <article class="mesa-card {{ $mesa->estado }}" x-show="!filtro || filtro === '{{ $mesa->estado }}'">
                            <div class="flex items-center justify-between gap-2">
                                <p class="muted">{{ $mesa->modalidad ?? 'Consumo' }}</p>
                                <span class="status {{ $mesa->estado }}"><i></i>{{ ['libre' => 'Libre', 'ocupada' => 'Ocupada', 'por_cobrar' => 'Por cobrar'][$mesa->estado] }}</span>
                            </div>
                            <h3>{{ $mesa->nombre }}</h3>
                            @if($cuenta)
                                <div class="grid gap-1" x-data="reloj({{ $cuenta->inicio_tiempo?->timestamp ?? 0 }}, {{ $cuenta->tarifa_cronometro ?? 0 }})">
                                    <strong x-text="cop({{ $cuenta->total - $cuenta->abonado }} + estimado)" class="table-total">{{ \App\OperacionCaja::cop($cuenta->total - $cuenta->abonado) }}</strong>
                                    <small class="muted">{{ $cuenta->partidas ?? 0 }} partidas · Desde {{ $cuenta->fecha_apertura->format('H:i') }} <span x-show="inicio" x-cloak>· <span x-text="formato"></span></span></small>
                                </div>
                                <a class="button secondary justify-between" href="{{ route('cuentas.ver', $cuenta) }}">{{ $mesa->estado === 'por_cobrar' ? 'Ver cobro' : 'Ver cuenta' }} <span class="sr-only">de {{ $mesa->nombre }}</span><x-icon name="flecha"/></a>
                            @else
                                <p class="muted">{{ $tipo === 'billar' ? \App\OperacionCaja::cop($mesa->tarifa_partida).' por partida' : 'Disponible' }}</p>
                                <form method="post" action="{{ route('mesas.abrir', $mesa) }}" data-rapido>@csrf<button class="button open w-full justify-between">Abrir cuenta <span class="sr-only">de {{ $mesa->nombre }}</span><x-icon name="mas"/></button></form>
                            @endif
                        </article>
                    @empty
                        <p class="muted">No hay mesas activas en esta zona.</p>
                    @endforelse
                    @if($mesasZona->isNotEmpty())
                        <p class="empty col-span-full" x-cloak x-show="filtro && !cantidades[filtro]">No hay mesas con este estado en la zona.</p>
                    @endif
                </div>
            </section>
        @endforeach
        </div>
    </div>
</x-layout>
