<x-layout :titulo="$cuenta->factura ? 'Factura final' : 'Pre-cuenta'">
    @php
        $factura = $cuenta->factura;
        $cop = \App\OperacionCaja::cop(...);
        $medios = \App\OperacionCaja::MEDIOS;
        $total = $cuenta->detallesVigentes->sum('subtotal');
        $abonado = $cuenta->pagos->sum('total');
    @endphp
    <div class="receipt-page" x-data="{ ancho: '80' }">
        <header class="page-head receipt-actions">
            <a class="back" href="{{ $factura ? route('tablero') : route('cuentas.ver', $cuenta) }}"><x-icon name="volver"/> {{ $factura ? 'Tablero de mesas' : 'Volver a la cuenta' }}</a>
            <div class="inline-form">
                <label>Papel térmico<select x-model="ancho"><option value="58">58 mm</option><option value="80">80 mm</option></select></label>
                <button class="button secondary" @click="window.print()"><x-icon name="impresora"/> Imprimir</button>
                @unless($factura)<a class="button primary" href="{{ route('cuentas.ver', $cuenta) }}"><x-icon name="caja"/> Cobrar</a>@endunless
            </div>
        </header>
        <article class="receipt" :class="ancho === '58' ? 'receipt-58' : 'receipt-80'">
            <header>@if($establecimiento->logoUrl())<img class="receipt-logo" src="{{ $establecimiento->logoUrl() }}" alt="">@else<x-icon name="marca"/>@endif<h1>{{ $establecimiento->nombre_comercial }}</h1><b>{{ $factura ? 'Factura final '.$factura->numero_factura : 'Pre-cuenta #'.$cuenta->id }}</b>
                <small class="receipt-notice">Comprobante interno · No es documento fiscal</small>
                @if($establecimiento->comprobante_direccion)<div>{{ $establecimiento->comprobante_direccion }}</div>@endif
                @if($establecimiento->comprobante_telefono)<div>{{ $establecimiento->comprobante_telefono }}</div>@endif
                <div>{{ $factura?->mesa_nombre ?? $cuenta->mesa->nombre }}</div>
                <div>{{ ($factura?->created_at ?? now())->format('d/m/Y H:i:s') }}</div>
            </header>
            @foreach(['Juego de billar' => $cuenta->detallesVigentes->whereIn('tipo_item', ['partida', 'tiempo']), 'Consumos de bar' => $cuenta->detallesVigentes->where('tipo_item', 'producto')] as $seccion => $detalles)
                @if($detalles->isNotEmpty())
                    <section>
                        <h2>{{ $seccion }}</h2>
                        @foreach($detalles->groupBy(fn ($d) => $d->tipo_item.'|'.$d->descripcion.'|'.$d->precio_unitario) as $grupo)
                            @php($item = $grupo->first())
                            <div class="ticket-item"><div><b>{{ $item->descripcion }}</b><div>{{ $grupo->sum('cantidad') }} {{ $item->tipo_item === 'tiempo' ? 'min · '.$cop($item->precio_unitario).'/h' : '× '.$cop($item->precio_unitario) }}</div></div><b>{{ $cop($grupo->sum('subtotal')) }}</b></div>
                        @endforeach
                        <div class="ticket-row"><span>Subtotal</span><span>{{ $cop($detalles->sum('subtotal')) }}</span></div>
                    </section>
                @endif
            @endforeach
            <section>
                <div class="ticket-row ticket-total"><b>Total</b><b>{{ $cop($total) }}</b></div>
                @if($factura)
                    @foreach(\App\OperacionCaja::recaudo($cuenta->pagos) as $medio => $monto)
                        @if($monto)<div class="ticket-row"><span>{{ $medios[$medio] }}</span><span>{{ $cop($monto) }}</span></div>@endif
                    @endforeach
                    @if($factura->monto_efectivo)
                        <div class="ticket-row"><span>Efectivo recibido</span><span>{{ $cop($factura->monto_recibido) }}</span></div>
                        <div class="ticket-row"><span>Cambio</span><span>{{ $cop($factura->cambio) }}</span></div>
                    @endif
                @else
                    @if($abonado)<div class="ticket-row"><span>Abonos</span><span>{{ $cop($abonado) }}</span></div>@endif
                    <div class="ticket-row"><b>Saldo pendiente</b><b>{{ $cop($total - $abonado) }}</b></div>
                @endif
            </section>
            @if($establecimiento->comprobante_mensaje)
                <footer class="receipt-notice">{{ $establecimiento->comprobante_mensaje }}</footer>
            @endif
        </article>
    </div>
</x-layout>
