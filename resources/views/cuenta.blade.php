<x-layout :titulo="$cuenta->mesa->nombre">
    @php
        $cop = \App\OperacionCaja::cop(...);
        $abonado = $cuenta->pagos->sum('total');
        $medios = \App\OperacionCaja::MEDIOS;
        $admin = auth()->user()->role === 'admin';
        $cobrable = $cuenta->estado === 'por_cobrar';
    @endphp
    <a class="back" href="{{ route('tablero') }}"><x-icon name="volver"/> Tablero de mesas</a>
    <header class="page-head">
        <div><p class="eyebrow">{{ $cuenta->mesa->modalidad ?? 'Zona social' }} · Cuenta #{{ $cuenta->id }}</p><h1>{{ $cuenta->mesa->nombre }}</h1></div>
        <span class="status {{ $cuenta->mesa->estado }}"><i></i>{{ $cobrable ? 'Por cobrar' : 'Ocupada' }}</span>
    </header>
    <div class="pos-layout grid gap-5 xl:grid-cols-[1.25fr_1fr] items-start">
        <div class="pos-workspace grid gap-5">
            @if (!$abonado)
                @if($cuenta->mesa->tipo === 'billar')
                    <section class="panel section" x-data="reloj({{ $cuenta->inicio_tiempo?->timestamp ?? 0 }}, {{ $cuenta->tarifa_cronometro ?? 0 }})">
                        <h2 class="section-title"><x-icon name="billar"/> Billar</h2>
                        <div class="flex flex-wrap items-end gap-3">
                            <form method="post" action="{{ route('cuentas.partidas', $cuenta) }}" data-rapido>
                                @csrf <input type="hidden" name="cantidad" value="1">
                                <button class="button primary"><x-icon name="mas"/> 1 partida · {{ $cop($cuenta->mesa->tarifa_partida) }}</button>
                            </form>
                            <form class="inline-form" method="post" action="{{ route('cuentas.partidas', $cuenta) }}" data-rapido>
                                @csrf
                                <label>Partidas<input name="cantidad" type="number" min="1" max="999" value="2" required class="w-24"></label>
                                <button class="button secondary">Agregar</button>
                            </form>
                        </div>
                        @if($cuenta->inicio_tiempo || $cuenta->mesa->tarifa_hora)
                            <div class="timer">
                                <div><b>Tiempo libre</b>
                                    @if($cuenta->inicio_tiempo)
                                        <p class="muted"><span x-text="formato"></span> · <span x-text="cop(estimado)"></span></p>
                                    @else
                                        <p class="muted">{{ $cop($cuenta->mesa->tarifa_hora) }} por hora</p>
                                    @endif
                                </div>
                                <form method="post" action="{{ route('cuentas.cronometro', $cuenta) }}" data-rapido>
                                    @csrf <input type="hidden" name="accion" value="{{ $cuenta->inicio_tiempo ? 'detener' : 'iniciar' }}">
                                    <button class="button secondary"><x-icon name="reloj"/> {{ $cuenta->inicio_tiempo ? 'Detener' : 'Iniciar' }}</button>
                                </form>
                            </div>
                        @endif
                    </section>
                @endif
                <section class="panel section" x-data="catalogo">
                    <h2 class="section-title"><x-icon name="consumo"/> Catálogo del bar</h2>
                    <div class="grid gap-3">
                        <label>Buscar producto<input type="search" placeholder="Ej. Águila" x-model="busqueda"></label>
                        <div class="catalog-categories" role="group" aria-label="Filtrar por categoría">
                            <button type="button" class="catalog-category" :aria-pressed="categoria === ''" @click="categoria = ''">Todas</button>
                            @foreach(\App\Models\Producto::CATEGORIAS as $categoria)
                                <button type="button" class="catalog-category" :aria-pressed="categoria === @js($categoria)" @click="categoria = @js($categoria)">{{ $categoria }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
                        @forelse($productos as $producto)
                            <form method="post" action="{{ route('cuentas.pedido', $cuenta) }}" data-rapido data-categoria="{{ $producto->categoria }}" data-nombre="{{ mb_strtolower($producto->nombre) }}" x-show="(!categoria || categoria === $el.dataset.categoria) && $el.dataset.nombre.includes(busqueda.trim().toLowerCase())">
                                @csrf
                                <input type="hidden" name="producto_id" value="{{ $producto->id }}"><input type="hidden" name="cantidad" value="1">
                                <button class="product-button" @disabled(!$producto->stock_actual)>
                                    <b>{{ $producto->nombre }}</b>
                                    <span>{{ $cop($producto->precio_venta) }}</span>
                                    <small>{{ $producto->stock_actual ? $producto->stock_actual.' disponibles' : 'Agotado' }}</small>
                                </button>
                            </form>
                        @empty
                            <p class="muted col-span-full">Aún no hay productos activos.</p>
                        @endforelse
                    </div>
                </section>
                <section class="panel section">
                    <h2>Transferir mesa</h2>
                    <form method="post" action="{{ route('cuentas.transferir', $cuenta) }}" class="inline-form" data-rapido>
                        @csrf
                        <label class="flex-1">Mesa de destino<select name="mesa_id" required><option value="">Seleccionar mesa libre</option>
                            @foreach($destinos as $destino)
                                @if(!$cuenta->inicio_tiempo || $destino->tipo === 'billar')<option value="{{ $destino->id }}">{{ $destino->nombre }}</option>@endif
                            @endforeach
                        </select></label>
                        <button class="button secondary">Transferir <x-icon name="flecha"/></button>
                    </form>
                </section>
            @endif
            @if($cobrable)
                <section class="panel section checkout-panel" aria-labelledby="checkout-title" x-data="cobro({{ $total }}, {{ $abonado }}, {{ $cuenta->pagos->count() }}, @js($cuenta->division), {{ $cuenta->partes ?? 0 }})">
                    <div class="checkout-heading">
                        <div><p class="eyebrow">Paso final · Cuenta #{{ $cuenta->id }}</p><h2 id="checkout-title" class="section-title"><x-icon name="caja"/> Cobrar cuenta</h2></div>
                        <span class="status por_cobrar"><i></i>{{ $cuenta->mesa->nombre }}</span>
                    </div>
                    <div class="checkout-summary" aria-label="Resumen de cuenta">
                        <div><span>Total original</span><strong>{{ $cop($total) }}</strong></div>
                        <div><span>Abonos</span><strong>{{ $cop($abonado) }}</strong></div>
                        <div class="checkout-balance"><span>Saldo pendiente</span><strong>{{ $cop($total - $abonado) }}</strong></div>
                        <div><span>Esta operación</span><strong x-text="cop(importe)"></strong></div>
                    </div>
                    <form method="post" action="{{ route('cuentas.pagar', $cuenta) }}" class="grid gap-4" data-rapido>
                        @csrf
                        <input type="hidden" name="operacion" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <label>Dividir cuenta<select name="modo" x-model="modo">
                            <option value="total">Cobrar todo el saldo</option>
                            @if(!$cuenta->division || $cuenta->division === 'igual')<option value="igual">Partes iguales</option>@endif
                            @if(!$cuenta->division || $cuenta->division === 'items')<option value="items">Cobrar ítems seleccionados</option>@endif
                        </select></label>
                        <label x-show="modo === 'igual'" x-cloak>Número de partes<input name="partes" type="number" min="2" max="30" x-model.number="partes" :disabled="modo !== 'igual'" @readonly($cuenta->partes)></label>
                        <fieldset x-show="modo === 'items'" x-cloak class="grid gap-2"><legend>Ítems pendientes</legend>
                            @foreach($cuenta->detalles->whereNull('anulado_en') as $detalle)
                                @if($detalle->pagos->isEmpty())
                                    <label class="check"><input type="checkbox" x-model="seleccionado" value="{{ $detalle->id }}:{{ $detalle->subtotal }}"> {{ $detalle->cantidad }} × {{ $detalle->descripcion }} · {{ $cop($detalle->subtotal) }}</label>
                                @endif
                            @endforeach
                            <template x-for="item in (modo === 'items' ? seleccionado : [])" :key="item"><input type="hidden" name="items[]" :value="item.split(':')[0]"></template>
                        </fieldset>
                        <fieldset class="payment-methods">
                            <legend>Medio de pago</legend>
                            <div class="payment-method-grid" role="group" aria-label="Seleccionar medio de pago">
                                @foreach($medios as $clave => $texto)
                                    <button type="button" class="payment-method" :class="medio === @js($clave) && !manual ? 'is-selected' : ''" :aria-pressed="medio === @js($clave) && !manual" @click="medio = @js($clave); manual = false; recibido = ''">{{ $texto }}</button>
                                @endforeach
                                <button type="button" class="payment-method" :class="manual ? 'is-selected' : ''" :aria-pressed="manual" @click="medio = 'mixto'; manual = true; recibido = ''">Combinar medios</button>
                            </div>
                        </fieldset>
                        <fieldset class="payment-manual" x-show="manual" x-cloak>
                            <legend>Importes por medio</legend>
                            <div class="grid grid-cols-2 gap-3">
                            @foreach($medios as $clave => $texto)
                                <label>{{ $texto }}<input type="number" min="0" step="1" inputmode="numeric" x-model.number="{{ $clave }}" :disabled="!manual"></label>
                            @endforeach
                            </div>
                        </fieldset>
                        @foreach($medios as $clave => $texto)
                            <input type="hidden" name="medios[{{ $clave }}]" :value="monto('{{ $clave }}')">
                        @endforeach
                        <div class="cash-preview" x-show="efectivoFinal > 0" x-cloak>
                            <label>Efectivo recibido<input type="number" min="0" name="recibido" x-model="recibido" :disabled="!efectivoFinal" :placeholder="efectivoFinal"></label>
                            <div class="cash-change"><span>Cambio estimado</span><strong x-text="cop(cambio)"></strong></div>
                            <p class="muted">Vista previa; el valor final se confirma al registrar el pago.</p>
                        </div>
                        <button class="button primary checkout-submit" :disabled="importe <= 0">Registrar pago · <span x-text="cop(importe)"></span></button>
                    </form>
                </section>
            @endif
        </div>
        <section class="panel section pos-ticket">
            <h2 class="section-title"><x-icon name="recibo"/> Comanda</h2>
            <p class="muted">Abierta a las {{ $cuenta->fecha_apertura->format('H:i:s') }}</p>
            <div class="line-list">
                @forelse($cuenta->detalles as $detalle)
                    <div class="line-item">
                        <div class="flex justify-between items-start gap-4">
                            <div>
                                <b @class(['line-through' => $detalle->anulado_en])>{{ $detalle->descripcion }}</b>
                                <small class="muted block">{{ $detalle->created_at->format('H:i:s') }} · {{ $detalle->tipo_item === 'tiempo' ? $detalle->cantidad.' min' : $detalle->cantidad.' × '.$cop($detalle->precio_unitario) }}</small>
                            </div>
                            <div class="text-right">
                                <b>{{ $cop($detalle->subtotal) }}</b>
                                @if($detalle->anulado_en)<small class="block text-amber-300">Anulado</small>@endif
                                @if($detalle->pagos->isNotEmpty())<small class="block text-emerald-300">Pagado</small>@endif
                            </div>
                        </div>
                        @if($admin && !$abonado && !$detalle->anulado_en)
                            <details><summary>Anular ítem</summary><form class="inline-form pt-2" method="post" action="{{ route('detalles.anular', $detalle) }}" data-rapido>
                                @csrf <label class="flex-1">Motivo<input name="motivo" minlength="4" maxlength="255" required></label>
                                <button class="button danger">Anular</button>
                            </form></details>
                        @endif
                    </div>
                @empty
                    <p class="empty">Agrega partidas o productos para iniciar la comanda.</p>
                @endforelse
            </div>
            @foreach($cuenta->pagos as $pago)
                <p class="muted text-sm">Abono {{ $pago->created_at->format('H:i:s') }} · {{ $cop($pago->total) }} · {{ collect($pago->medios)->keys()->map(fn ($medio) => $medios[$medio])->join(', ') }}</p>
            @endforeach
            <div class="total-line"><span>{{ $abonado ? 'Saldo pendiente' : 'Total de la cuenta' }}</span><strong>{{ $cop($total - $abonado) }}</strong></div>
            @if($cobrable)
                <a class="button secondary justify-center" href="{{ route('cuentas.tirilla', $cuenta) }}"><x-icon name="recibo"/> Ver pre-cuenta</a>
            @else
                <form method="post" action="{{ route('cuentas.preparar', $cuenta) }}" data-rapido>
                    @csrf <button class="button primary w-full justify-center" @disabled(!$total || $cuenta->inicio_tiempo)><x-icon name="recibo"/> Emitir pre-cuenta</button>
                </form>
                @if($cuenta->inicio_tiempo)<small class="muted">Detén el cronómetro antes de emitir la pre-cuenta.</small>@endif
            @endif
            @if($admin && !$abonado)
                <details><summary>Cancelar cuenta</summary>
                    <form class="inline-form pt-2" method="post" action="{{ route('cuentas.cancelar', $cuenta) }}" data-rapido>
                        @csrf <label class="flex-1">Motivo<input name="motivo" minlength="4" maxlength="255" required></label>
                        <button class="button danger">Cancelar cuenta</button>
                    </form>
                </details>
            @endif
        </section>
    </div>
</x-layout>
