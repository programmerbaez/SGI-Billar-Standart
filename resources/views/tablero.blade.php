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
                'x' => 10 + (($index % 4) * 22),
                'y' => 15 + (intdiv($index, 4) * 28),
            ];
        });
    @endphp
    <main class="floor-page" x-data="floorPlan" data-tables='@json($floorTables)' data-endpoint="{{ url('/tablero/datos') }}" data-operational-url="{{ route('planos.operativo') }}">
        <header class="page-head">
            <div><p class="eyebrow">Sala · En vivo</p><h1>Plano de mesas</h1></div>
            <div class="floor-live"><span></span> Sala abierta <span class="date">{{ now()->translatedFormat('j \\d\\e F, Y') }}</span></div>
        </header>
        <div class="floor-toolbar">
            <label class="floor-search"><span class="sr-only">Buscar mesa</span><x-icon name="buscar"/><input type="search" placeholder="Buscar mesa…" x-model="query"></label>
            <div class="floor-filters" role="group" aria-label="Filtrar mesas">
                <button :aria-pressed="filter === ''" @click="filter = ''">Todas</button>
                <button :aria-pressed="filter === 'libre'" @click="filter = filter === 'libre' ? '' : 'libre'"><i class="filter-dot free"></i>Libres</button>
                <button :aria-pressed="filter === 'ocupada'" @click="filter = filter === 'ocupada' ? '' : 'ocupada'"><i class="filter-dot busy"></i>Ocupadas</button>
                <button :aria-pressed="filter === 'por_cobrar'" @click="filter = filter === 'por_cobrar' ? '' : 'por_cobrar'"><i class="filter-dot due"></i>Por cobrar</button>
            </div>
            <div class="floor-modes" role="group" aria-label="Vista">
                <button :aria-pressed="mode === 'floor'" @click="mode = 'floor'">Plano</button>
                <button :aria-pressed="mode === 'grid'" @click="mode = 'grid'">Cuadrícula</button>
                <button :aria-pressed="mode === 'list'" @click="mode = 'list'">Lista</button>
            </div>
        </div>
        <div class="floor-layout">
            <section class="floor-viewport panel" aria-label="Plano de la sala" x-show="mode === 'floor'">
                <div class="floor-canvas" :class="{ 'show-grid': grid }" @wheel.prevent="zoomBy($event.deltaY < 0 ? 0.1 : -0.1)" @pointerdown="startPan($event)" @pointermove="movePan($event)" @pointerup="endPan()" @pointerleave="endPan()" tabindex="0" aria-label="Plano. Arrastra para mover y usa las flechas del teclado.">
                    <svg class="floor-room" viewBox="0 0 800 520" role="img" aria-label="Plano esquemático de las mesas" preserveAspectRatio="none">
                        <rect x="8" y="8" width="784" height="504" rx="16" fill="none" stroke="#ffffff35" stroke-width="2"/>
                        <rect x="24" y="38" width="520" height="450" rx="12" fill="#ffffff08" stroke="#ffffff35" stroke-dasharray="6 7"/>
                        <rect x="560" y="38" width="216" height="450" rx="12" fill="#ffffff08" stroke="#ffffff35" stroke-dasharray="6 7"/>
                        <text x="38" y="65" fill="#ffffff8a" font-size="12" letter-spacing="2">ZONA DE JUEGO</text>
                        <text x="574" y="65" fill="#ffffff8a" font-size="12" letter-spacing="2">ZONA SOCIAL</text>
                    </svg>
                    <div class="floor-room" :style="`transform: translate(${pan.x}px, ${pan.y}px) scale(${zoom})`" @keydown.arrow-up.prevent="panBy(0, 24)" @keydown.arrow-down.prevent="panBy(0, -24)" @keydown.arrow-left.prevent="panBy(24, 0)" @keydown.arrow-right.prevent="panBy(-24, 0)" tabindex="0" aria-label="Plano interactivo; usa las flechas para moverlo">
                        <template x-for="table in visibleTables" :key="table.id">
                            <button class="floor-table" :class="[table.estado, table.tipo, { selected: selected?.id === table.id }]" :style="`left:${table.x}%;top:${table.y}%`"
                                @click="select(table)" :aria-pressed="selected?.id === table.id" :aria-label="`${table.name}, ${table.estado}`">
                            <span class="table-art" :class="table.modalidad?.toLowerCase().includes('tres') || table.modalidad?.toLowerCase().includes('carambola') ? 'three-cushion' : table.tipo">
                                    <i class="pocket p1"></i><i class="pocket p2"></i><i class="pocket p3"></i><i class="pocket p4"></i>
                                    <i class="pocket p5"></i><i class="pocket p6"></i><i class="cushion-line"></i>
                                </span>
                                <span class="table-name" x-text="table.name"></span>
                                <small x-text="table.estado === 'libre' ? 'Disponible' : table.estado === 'por_cobrar' ? 'Por cobrar' : 'En juego'"></small>
                            </button>
                        </template>
                    </div>
                </div>
                <div class="floor-controls" aria-label="Controles del plano">
                    <button aria-label="Alejar" @click="zoomOut()">−</button><span x-text="`${Math.round(zoom * 100)}%`"></span>
                    <button aria-label="Acercar" @click="zoomIn()">+</button><button @click="fit()">Ajustar</button>
                    <button @click="reset()">Restablecer</button><button :aria-pressed="grid" @click="grid = !grid">Cuadrícula</button>
                </div>
            </section>
            <aside class="floor-detail panel" aria-live="polite">
                <template x-if="selected">
                    <div class="detail-content">
                        <div class="detail-heading"><div><p class="eyebrow" x-text="selected.tipo === 'consumo' ? 'Zona social' : selected.modalidad || 'Mesa de billar'"></p><h2 x-text="selected.name"></h2></div><button class="icon-button" aria-label="Cerrar detalle" @click="selected = null">×</button></div>
                        <span class="status" :class="selected.estado"><i></i><span x-text="selected.estado"></span></span>
                        <template x-if="selected.cuenta">
                            <div class="detail-balance"><small>Saldo pendiente</small><strong x-text="money(selected.cuenta.balance)"></strong><span x-text="`${selected.cuenta.partidas || 0} partidas`"></span></div>
                        </template>
                        <template x-if="!selected.cuenta"><div class="detail-balance"><small>Tarifa por partida</small><strong x-text="money(selected.tarifas?.partida)"></strong><span>Lista para iniciar</span></div></template>
                        <div class="detail-actions">
                            <template x-if="selected.cuenta"><a class="button primary" :href="`/cuentas/${selected.cuenta.id}`">Ver cuenta</a></template>
                            <template x-if="!selected.cuenta"><form method="post" :action="`/mesas/${selected.id}/abrir`">@csrf<button class="button primary w-full">Abrir cuenta</button></form></template>
                        </div>
                    </div>
                </template>
                <div class="detail-empty" x-show="!selected"><span class="detail-mark">↖</span><strong>Elige una mesa</strong><p>Selecciona cualquier mesa del plano para consultar su estado y cuenta.</p></div>
            </aside>
        </div>
        <section class="floor-table-list panel" :class="{ 'is-grid': mode === 'grid' }" x-show="mode !== 'floor'" aria-label="Mesas">
            <template x-for="table in visibleTables" :key="table.id">
                <button class="list-row" @click="select(table)"><span class="list-status" :class="table.estado"></span><strong x-text="table.name"></strong><span x-text="table.modalidad || (table.tipo === 'consumo' ? 'Zona social' : 'Billar')"></span><span x-text="table.estado"></span><span x-text="table.cuenta ? money(table.cuenta.balance) : money(table.tarifas?.partida)"></span></button>
            </template>
            <p class="empty" x-show="visibleTables.length === 0">No hay mesas para esta búsqueda.</p>
        </section>
    </main>
</x-layout>
