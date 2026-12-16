<x-layout titulo="Mesas">
    @php
        $floorTables = $mesas->values()->map(function ($mesa, $index) {
            $cuenta = $mesa->cuentaActiva;
            return [
                'id' => $mesa->id,
                'name' => $mesa->nombre,
                'tipo' => $mesa->tipo,
                'modalidad' => $mesa->modalidad,
                'estado' => $mesa->estado,
                'tarifas' => ['partida' => $mesa->tarifa_partida, 'hora' => $mesa->tarifa_hora],
                'cuenta' => $cuenta ? [
                    'id' => $cuenta->id,
                    'openedAt' => $cuenta->fecha_apertura?->toIso8601String(),
                    'partidas' => $cuenta->partidas,
                    'total' => $cuenta->total,
                    'paid' => $cuenta->abonado,
                    'balance' => $cuenta->total - $cuenta->abonado,
                    'timerStart' => $cuenta->inicio_tiempo?->timestamp,
                    'timerRate' => $cuenta->tarifa_cronometro,
                    'details' => $cuenta->detallesVigentes->map(fn ($detalle) => ['id' => $detalle->id, 'description' => $detalle->descripcion, 'quantity' => $detalle->cantidad, 'total' => $detalle->subtotal])->values(),
                    'payments' => [],
                ] : null,
                'x' => 80 + (($index % 4) * 180),
                'y' => 80 + (intdiv($index, 4) * 140),
            ];
        });
        $isAdmin = auth()->user()?->role === 'admin';
    @endphp
    <style>
        .sgi-room { --bg:#f1f4f7; --zone:#e6eaf0; --line:#b7c0cc; --ink:#4d5a6b; --libre:#277858; --ocupada:#3466a5; --cobrar:#925911; display:grid; gap:16px; width:100%; min-width:0; }
        :root[data-theme="dark"] .sgi-room { --bg:#1d2129; --zone:#232730; --line:#454b58; --ink:#aeb5c2; --libre:#95d2ad; --ocupada:#9db8ff; --cobrar:#e8c275; }
        .sgi-room [x-cloak] { display:none!important; }
        .sgi-head, .sgi-bar, .sgi-counts, .sgi-side-head { display:flex; align-items:center; flex-wrap:wrap; gap:12px; }
        .sgi-head, .sgi-side-head { justify-content:space-between; }
        .sgi-head h1 { margin:0; font-size:clamp(22px,2.4vw,30px); font-weight:650; }
        .sgi-open { color:var(--libre); font-size:14px; }
        .sgi-bar select, .sgi-bar input, .sgi-bar a { min-height:48px; }
        .sgi-bar label { flex:1 1 200px; }
        .sgi-bar input { width:100%; }
        .sgi-counts { gap:8px 20px; font-size:14px; }
        .sgi-dot { display:inline-block; width:10px; height:10px; margin-right:6px; border-radius:50%; background:currentColor; }
        .libre { color:var(--libre); } .ocupada { color:var(--ocupada); } .por_cobrar { color:var(--cobrar); } .inactiva { color:var(--ink); }
        .sgi-stage { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; align-items:start; }
        .sgi-map { padding:12px; border:1px solid var(--borde); border-radius:12px; background:var(--bg); overflow-x:auto; }
        .sgi-map svg { display:block; width:100%; min-width:640px; height:auto; }
        .sgi-zone { fill:var(--zone); stroke:var(--line); stroke-width:2; stroke-dasharray:10 8; }
        .sgi-zone-text { fill:var(--ink); font-size:22px; font-weight:500; letter-spacing:.12em; }
        .sgi-table { cursor:pointer; outline:none; }
        .sgi-table .rail { fill:#4b505a; stroke:transparent; stroke-width:4; }
        .sgi-table .ring { stroke:#6f7d75; stroke-width:6; }
        .sgi-table .felt { fill:#3d6650; }
        .sgi-table.is-ocupada .felt { fill:#456699; }
        .sgi-table.is-por_cobrar .felt { fill:#82601f; }
        .sgi-table.is-inactiva .felt { fill:#46515f; }
        .sgi-table.is-selected .rail, .sgi-table.is-selected .ring, .sgi-table:focus-visible .rail, .sgi-table:focus-visible .ring { stroke:var(--accion); }
        .sgi-table.is-muted { opacity:.25; pointer-events:none; }
        .sgi-table .name { fill:#fff; font-size:27px; font-weight:700; }
        .sgi-table .number { fill:#fff; font-size:25px; font-weight:500; }
        .sgi-table .status { fill:currentColor; font-size:22px; }
        .sgi-table .label { fill:var(--ink); font-size:22px; }
        .sgi-side { display:grid; gap:12px; padding:16px; border:1px solid var(--borde); border-radius:12px; background:var(--panel); }
        .sgi-side h2 { margin:0; font-size:19px; font-weight:650; }
        .sgi-amount { display:grid; gap:4px; padding:12px; border-radius:8px; background:var(--fondo); }
        .sgi-amount strong { font-size:23px; }
        @media (min-width:1051px) { .sgi-stage.has-detail { grid-template-columns:minmax(0,1fr) 280px; } }
    </style>

    <section class="sgi-room" x-data="floorPlan"
        data-tables="{{ $floorTables->toJson() }}"
        data-endpoint="{{ route('tablero.datos') }}"
        data-operational-url="{{ route('planos.operativo') }}"
        data-plans="{{ json_encode($planos, JSON_THROW_ON_ERROR) }}"
        data-plan-url-base="{{ $isAdmin ? url('/admin/planos') : '' }}">

        {{-- Distribución automática: billar y zona social, 2 columnas cada una --}}
        <div style="display:grid;gap:16px;min-width:0" x-data="{
            sala(list) {
                const billar = list.filter(t => t.tipo !== 'consumo');
                const social = list.filter(t => t.tipo === 'consumo');
                const filas = Math.max(2, Math.ceil(billar.length / 2), Math.ceil(social.length / 2));
                const alto = 578 + (filas - 2) * 260;
                const items = [
                    ...billar.map((t, i) => ({ t, social: false, x: 112 + (i % 2) * 333, y: 374 + Math.floor(i / 2) * 253 })),
                    ...social.map((t, i) => ({ t, social: true, x: 874 + (i % 2) * 186, y: 449 + Math.floor(i / 2) * 260, num: String(t.name).match(/\d+/)?.[0] || i + 1 }))
                ];
                return { items, alto };
            },
            visible(t) { return this.visibleTables.some(v => v.id === t.id) },
            pick(t) { if (this.visible(t)) this.select(t) },
            stateName(s, tipo) { return ({ libre:'Disponible', ocupada: tipo === 'consumo' ? 'En consumo' : 'Ocupada', por_cobrar:'Por cobrar', inactiva:'Inactiva' })[s] || s },
            pesos(v) { return '$' + Math.round(Number(v) || 0).toLocaleString('es-CO') },
            pool(t) { return !/tres|carambola/i.test(t.modalidad || '') }
        }">
            <header class="sgi-head">
                <h1>Plano de mesas</h1>
                <span class="sgi-open"><i class="sgi-dot"></i>Sala abierta</span>
            </header>

            <div class="sgi-bar">
                @if($isAdmin)
                    <select aria-label="Seleccionar plano" x-model="selectedPlanId" @change="setPlan($event.target.value)">
                        <template x-for="p in plans" :key="p.id"><option :value="p.id" x-text="p.name"></option></template>
                    </select>
                @endif
                <label><span class="sr-only">Buscar mesa</span><input type="search" placeholder="Buscar mesa" x-model="query"></label>
                @if($isAdmin)
                    <a class="button secondary" href="{{ route('planos.editor') }}">✎ Editar plano</a>
                @endif
            </div>

            <div class="sgi-counts">
                <span class="libre"><i class="sgi-dot"></i><span x-text="tables.filter(t => t.estado === 'libre').length"></span> disponibles</span>
                <span class="ocupada"><i class="sgi-dot"></i><span x-text="tables.filter(t => t.estado === 'ocupada').length"></span> ocupadas</span>
                <span class="por_cobrar"><i class="sgi-dot"></i><span x-text="tables.filter(t => t.estado === 'por_cobrar').length"></span> por cobrar</span>
            </div>

            <div class="sgi-stage" :class="{ 'has-detail': !!selected }">
                <div class="sgi-map">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="30 229 1160 670" x-effect="$el.setAttribute('viewBox', `30 229 1160 ${sala(tables).alto + 92}`)" aria-label="Plano interactivo de mesas">
                        <rect x="46" y="245" width="1128" height="637" :height="sala(tables).alto + 59" rx="16" fill="none" stroke="var(--line)" stroke-width="4"/>
                        <rect class="sgi-zone" x="73" y="272" width="686" height="578" :height="sala(tables).alto" rx="12"/>
                        <rect class="sgi-zone" x="787" y="272" width="358" height="578" :height="sala(tables).alto" rx="12"/>
                        <text class="sgi-zone-text" x="105" y="320">BILLAR</text>
                        <text class="sgi-zone-text" x="817" y="320">ZONA SOCIAL</text>

                        <template x-for="item in sala(tables).items" :key="item.t.id">
                            <g class="sgi-table" role="button"
                                :class="`is-${item.t.estado} ${selected?.id === item.t.id ? 'is-selected' : ''} ${visible(item.t) ? '' : 'is-muted'}`"
                                :transform="`translate(${item.x} ${item.y})`"
                                :tabindex="visible(item.t) ? 0 : -1"
                                :aria-label="`${item.t.name}, ${stateName(item.t.estado, item.t.tipo)}`"
                                @click="pick(item.t)" @keydown.enter.prevent="pick(item.t)" @keydown.space.prevent="pick(item.t)">

                                <g x-show="!item.social">
                                    <rect class="rail" width="272" height="146" rx="10"/>
                                    <rect class="felt" x="12" y="12" width="248" height="122" rx="4"/>
                                    <g x-show="pool(item.t)" fill="#1a1d22">
                                        <circle cx="13" cy="13" r="9"/><circle cx="136" cy="13" r="9"/><circle cx="259" cy="13" r="9"/>
                                        <circle cx="13" cy="133" r="9"/><circle cx="136" cy="133" r="9"/><circle cx="259" cy="133" r="9"/>
                                    </g>
                                    <text class="name" x="136" y="78" text-anchor="middle" x-text="item.t.name"></text>
                                    <text class="status" :class="item.t.estado" x="136" y="184" text-anchor="middle"
                                        x-text="stateName(item.t.estado, item.t.tipo) + (item.t.cuenta ? ' · ' + pesos(item.t.cuenta.balance) : '')"></text>
                                </g>

                                <g x-show="item.social">
                                    <g fill="#656d79">
                                        <rect x="-22" y="-72" width="44" height="30" rx="7"/><rect x="-22" y="42" width="44" height="30" rx="7"/>
                                        <rect x="-72" y="-22" width="30" height="44" rx="7"/><rect x="42" y="-22" width="30" height="44" rx="7"/>
                                    </g>
                                    <circle class="ring felt" r="50"/>
                                    <text class="number" y="9" text-anchor="middle" x-text="item.num"></text>
                                    <text class="label" y="96" text-anchor="middle" x-text="item.t.name"></text>
                                </g>
                            </g>
                        </template>
                    </svg>
                </div>

                <aside class="sgi-side" x-show="selected" x-cloak aria-label="Detalle de mesa">
                    <template x-if="selected">
                        <div style="display:grid;gap:12px">
                            <div class="sgi-side-head">
                                <h2 x-text="selected.name"></h2>
                                <button type="button" class="icon-button" aria-label="Cerrar detalle" @click="selected = null">×</button>
                            </div>
                            <div :class="selected.estado"><i class="sgi-dot"></i><span x-text="stateName(selected.estado, selected.tipo)"></span></div>
                            <template x-if="selected.cuenta">
                                <div class="sgi-amount">
                                    <span>Saldo pendiente</span><strong x-text="money(selected.cuenta.balance)"></strong>
                                    <span x-show="selected.tipo !== 'consumo'" x-text="`${selected.cuenta.partidas || 0} partidas`"></span>
                                    <span x-show="selected.cuenta.timerStart">Cronómetro activo · consultar cuenta</span>
                                </div>
                            </template>
                            <template x-if="!selected.cuenta && selected.tipo !== 'consumo'">
                                <div class="sgi-amount">
                                    <span>Tarifa por partida</span><strong x-text="money(selected.tarifas?.partida)"></strong>
                                    <span x-show="selected.tarifas?.hora" x-text="`${money(selected.tarifas?.hora)} por hora`"></span>
                                </div>
                            </template>
                            <template x-if="selected.cuenta">
                                <a class="button primary" :href="`{{ url('/cuentas') }}/${selected.cuenta.id}`" x-text="selected.estado === 'por_cobrar' ? 'Ver cobro' : 'Ver cuenta'"></a>
                            </template>
                            <template x-if="!selected.cuenta && selected.estado === 'libre'">
                                <form method="post" :action="`{{ url('/mesas') }}/${selected.id}/abrir`">@csrf<button type="submit" class="button primary w-full">Abrir cuenta</button></form>
                            </template>
                        </div>
                    </template>
                </aside>
            </div>
        </div>
    </section>
</x-layout>