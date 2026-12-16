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
        <main class="floor-page" x-data="floorPlan" data-tables='@json($floorTables)' data-endpoint="{{ url('/tablero/datos') }}" data-operational-url="{{ route('planos.operativo') }}" data-plans='@json($planos)' data-plan-url-base="{{ $isAdmin ? url('/admin/planos') : '' }}">
        <header class="page-head">
            <div><p class="eyebrow">Sala · En vivo</p><h1>Plano de mesas</h1></div>
            <div class="floor-live"><span></span> Sala abierta <span class="date">{{ now()->translatedFormat('j \\d\\e F, Y') }}</span></div>
        </header>
        <div class="floor-toolbar">
            @if($isAdmin)
                <label class="floor-plan-select"><span class="sr-only">Seleccionar plano</span><select aria-label="Seleccionar plano" x-model="selectedPlanId" @change="setPlan($event.target.value)"><template x-for="plan in plans" :key="plan.id"><option :value="plan.id" x-text="plan.name"></option></template></select></label>
            @endif
            <label class="floor-search"><span class="sr-only">Buscar mesa</span><x-icon name="buscar"/><input type="search" placeholder="Buscar mesa…" x-model="query"></label>
            <div class="floor-filters" role="group" aria-label="Filtrar mesas">
                <button :aria-pressed="filter === ''" @click="filter = ''">Todas</button>
                <button :aria-pressed="filter === 'libre'" @click="filter = filter === 'libre' ? '' : 'libre'"><i class="filter-dot free"></i>Libres</button>
                <button :aria-pressed="filter === 'ocupada'" @click="filter = filter === 'ocupada' ? '' : 'ocupada'"><i class="filter-dot busy"></i>Ocupadas</button>
                <button :aria-pressed="filter === 'por_cobrar'" @click="filter = filter === 'por_cobrar' ? '' : 'por_cobrar'"><i class="filter-dot due"></i>Por cobrar</button>
            </div>
            <div class="floor-modes" role="group" aria-label="Vista">
                <button :aria-pressed="mode === 'floor'" @click="setMode('floor')">Plano</button>
                <button :aria-pressed="mode === 'grid'" @click="setMode('grid')">Cuadrícula</button>
                <button :aria-pressed="mode === 'list'" @click="setMode('list')">Lista</button>
            </div>
        </div>
        <div class="floor-layout" :class="{ 'has-selection': !!selected && mode === 'floor', 'is-nonfloor': mode !== 'floor' }">
            <section class="floor-viewport panel" aria-label="Plano de la sala" x-show="mode === 'floor'" x-ref="floorViewport">
                <div class="floor-canvas" data-floor-viewport :class="{ 'show-grid': grid }" @wheel="if ($event.ctrlKey || $event.metaKey) zoomAtPointer($event, $event.deltaY < 0 ? 0.1 : -0.1)" @pointerdown="startPan($event)" @pointermove="movePan($event)" @pointerup="endPan()" @pointerleave="endPan()" @pointercancel="endPan()" @touchstart.passive="startPinch($event)" @touchmove.prevent="movePinch($event)" @touchend="endPinch()" @keydown="keydown($event)" tabindex="0" aria-label="Plano. Arrastra para desplazar; usa Ctrl + rueda o los controles para acercar.">
                    <svg class="floor-room" data-floor-svg role="img" aria-label="Plano interactivo de la sala" preserveAspectRatio="xMidYMid meet">
                        <g data-floor-scene :transform="sceneTransform">
                            <rect data-floor-background x="0" y="0" :width="Math.max(1, Number(plan?.width) || 1200)" :height="Math.max(1, Number(plan?.height) || 800)" rx="18"/>
                            <rect class="floor-boundary" x="12" y="12" :width="Math.max(1, (Number(plan?.width) || 1200) - 24)" :height="Math.max(1, (Number(plan?.height) || 800) - 24)" rx="16"/>
                            <template x-for="(zone, index) in zones || []" :key="zone.id ?? zone.client_key ?? index">
                                <g class="floor-zone-svg" :transform="`translate(${zone.x} ${zone.y}) rotate(${zone.rotation || 0} ${zone.width / 2} ${zone.height / 2})`">
                                    <rect :width="zone.width" :height="zone.height" rx="14"/>
                                    <text :x="12" y="24" x-text="zone.name"></text>
                                </g>
                            </template>
                            <template x-for="table in mapTables" :key="table.id">
                                <g class="floor-table-svg" role="button" tabindex="0" :class="[table.estado, { selected: selected?.id === table.id }]" :transform="`translate(${table.x ?? table.layout?.x ?? 100} ${table.y ?? table.layout?.y ?? 100}) rotate(${table.rotation || 0})`" @click="select(table)" @keydown.enter.prevent="select(table)" @keydown.space.prevent="select(table)" :aria-label="`${table.name}, ${table.estado}`" :aria-pressed="selected?.id === table.id">
                                    <rect class="table-surface" :x="-(Number(table.width) || 180) / 2" :y="-(Number(table.height) || 120) / 2" :width="Number(table.width) || 180" :height="Number(table.height) || 120" :rx="Math.max(4, Math.min(Number(table.width) || 180, Number(table.height) || 120) * 0.055)"/>
                                    <rect class="table-felt" :x="-(Number(table.width) || 180) * 0.42" :y="-(Number(table.height) || 120) * 0.38" :width="(Number(table.width) || 180) * 0.84" :height="(Number(table.height) || 120) * 0.76" :rx="Math.max(2, Math.min(Number(table.width) || 180, Number(table.height) || 120) * 0.025)"/>
                                    <template x-if="!String(table.modalidad || '').toLowerCase().match(/tres|carambola/) && table.tipo !== 'consumo'">
                                        <g class="table-pockets">
                                            <circle :cx="-(Number(table.width) || 180) * 0.42" :cy="-(Number(table.height) || 120) * 0.38" r="5"/>
                                            <circle cx="0" :cy="-(Number(table.height) || 120) * 0.38" r="5"/>
                                            <circle :cx="(Number(table.width) || 180) * 0.42" :cy="-(Number(table.height) || 120) * 0.38" r="5"/>
                                            <circle :cx="-(Number(table.width) || 180) * 0.42" :cy="(Number(table.height) || 120) * 0.38" r="5"/>
                                            <circle cx="0" :cy="(Number(table.height) || 120) * 0.38" r="5"/>
                                            <circle :cx="(Number(table.width) || 180) * 0.42" :cy="(Number(table.height) || 120) * 0.38" r="5"/>
                                        </g>
                                    </template>
                                    <circle class="table-state-mark" :cx="(Number(table.width) || 180) * 0.45" :cy="-(Number(table.height) || 120) * 0.45" r="8"/>
                                    <text class="table-label" x="0" y="0" text-anchor="middle" dominant-baseline="central" :textLength="(Number(table.width) || 180) * 0.68" lengthAdjust="spacingAndGlyphs" x-text="table.name"></text>
                                    <text class="table-state-label" x="0" :y="(Number(table.height) || 120) * 0.19" text-anchor="middle" x-text="table.estado === 'libre' ? 'Disponible' : table.estado === 'por_cobrar' ? 'Por cobrar' : table.estado === 'inactiva' ? 'Inactiva' : 'En juego'"></text>
                                    <text class="table-balance-label" x="0" :y="(Number(table.height) || 120) * 0.31" text-anchor="middle" x-show="table.cuenta" x-text="money(table.cuenta?.balance)"></text>
                                </g>
                            </template>
                        </g>
                    </svg>
                </div>
                <div class="floor-unplaced-notice" x-cloak x-show="mode === 'floor' && visibleTables.some(table => table.unplaced)" role="status">
                    <span><strong x-text="visibleTables.filter(table => table.unplaced).length"></strong> mesas no caben en el plano actual.</span>
                    <button type="button" class="button secondary" @click="setMode('list')">Ver lista</button>
                </div>
                <div class="floor-controls" aria-label="Controles del plano">
                    <button type="button" aria-label="Alejar" title="Alejar" @click="zoomBy(-0.1)">−</button>
                    <button type="button" class="auto-indicator" :aria-pressed="camera.autoFitEnabled" :aria-label="camera.autoFitEnabled ? 'Ajuste automático activo' : 'Volver al ajuste automático'" :title="camera.autoFitEnabled ? 'Ajuste automático activo' : 'Volver al ajuste automático'" @click="resetCamera()" x-text="camera.autoFitEnabled ? 'Auto' : 'Manual'"></button>
                    <button type="button" aria-label="Acercar" title="Acercar" @click="zoomBy(0.1)">+</button>
                    <button type="button" aria-label="Ajustar a pantalla" title="Ajustar a pantalla" @click="resetCamera()">⤢</button>
                    <button type="button" aria-label="Pantalla completa del plano" title="Pantalla completa" @click="$refs.floorViewport.requestFullscreen?.()">⛶</button>
                </div>
                @if($isAdmin)<a class="floor-editor-link" href="{{ route('planos.editor') }}">Editar plano</a>@endif
            </section>
            <aside class="floor-detail panel" :class="{ 'is-open': !!selected }" x-show="selected" x-cloak aria-live="polite">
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
            </aside>
        </div>
        <section class="floor-table-list panel" :class="{ 'is-grid': mode === 'grid' }" x-show="mode !== 'floor'" aria-label="Mesas">
            <template x-for="table in visibleTables" :key="table.id">
                <button class="list-row" @click="select(table)" :aria-label="`${table.name}, ${table.estado}${table.unplaced ? ', sin ubicación en el plano' : ''}`"><span class="list-status" :class="table.estado"></span><strong class="list-name"><span x-text="table.name"></span><small class="unplaced-label" x-show="table.unplaced">Sin ubicación</small></strong><span x-text="table.modalidad || (table.tipo === 'consumo' ? 'Zona social' : 'Billar')"></span><span x-text="table.estado"></span><span x-text="table.cuenta ? money(table.cuenta.balance) : money(table.tarifas?.partida)"></span></button>
            </template>
            <p class="empty" x-show="visibleTables.length === 0">No hay mesas para esta búsqueda.</p>
        </section>
    </main>
</x-layout>
