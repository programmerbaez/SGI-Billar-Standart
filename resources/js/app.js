import Alpine from 'alpinejs';

const applyTheme = mode => {
    const dark = mode === 'dark' || (mode === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.dataset.theme = dark ? 'dark' : 'light';
};

const themeMode = localStorage.getItem('sgi-theme') || 'auto';
applyTheme(themeMode);
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if ((localStorage.getItem('sgi-theme') || 'auto') === 'auto') applyTheme('auto');
});
document.addEventListener('DOMContentLoaded', () => {
    const selector = document.querySelector('#theme-mode');
    if (selector) {
        selector.value = localStorage.getItem('sgi-theme') || 'auto';
        selector.addEventListener('change', () => {
            localStorage.setItem('sgi-theme', selector.value);
            applyTheme(selector.value);
        });
    }
    const clock = document.querySelector('[data-local-time]');
    const updateClock = () => {
        if (clock) clock.textContent = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'America/Bogota' }).format(new Date());
    };
    updateClock();
    setInterval(updateClock, 30000);
});

const cop = amount => '$ ' + String(Number(amount)).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' COP';

Alpine.data('reloj', (inicio, tarifa) => ({
    inicio, tarifa, segundos: 0, intervalo: null, cop,
    init() {
        if (!this.inicio) return;
        this.tick();
        this.intervalo = setInterval(() => this.tick(), 1000);
    },
    destroy() { clearInterval(this.intervalo); },
    tick() { this.segundos = Math.max(0, Math.floor(Date.now() / 1000) - this.inicio); },
    get formato() {
        const horas = Math.floor(this.segundos / 3600);
        const minutos = Math.floor(this.segundos / 60) % 60;
        return [horas, minutos, this.segundos % 60].map(numero => String(numero).padStart(2, '0')).join(':');
    },
    get estimado() { return this.inicio ? Math.round(Math.max(1, Math.ceil(this.segundos / 60)) * this.tarifa / 60) : 0; },
}));

Alpine.data('floorPlan', () => ({
    tables: [],
    selected: null,
    filter: '',
    query: '',
    mode: 'floor',
    grid: false,
    zoom: 1,
    pan: { x: 0, y: 0 },
    dragging: false,
    pointer: null,
    pollController: null,
    get visibleTables() {
        const query = this.query.trim().toLocaleLowerCase('es-CO');
        return this.tables.filter(table => (!this.filter || table.estado === this.filter)
            && (!query || table.name.toLocaleLowerCase('es-CO').includes(query)));
    },
    init() {
        try {
            this.tables = this.distribute(JSON.parse(this.$el.dataset.tables || '[]').map(table => this.normalize(table, false)));
        } catch {
            this.tables = [];
        }
    },
    distribute(tables) {
        const counts = { billar: 0, consumo: 0 };
        return tables.map(table => {
            const index = counts[table.tipo] ?? 0;
            counts[table.tipo] = index + 1;
            const columns = table.tipo === 'consumo' ? 2 : 3;
            const column = index % columns;
            const row = Math.floor(index / columns);
            const left = table.tipo === 'consumo' ? 72 : 8;
            const width = table.tipo === 'consumo' ? 24 : 58;
            return { ...table, x: left + (column + 0.5) * width / columns, y: 20 + row * 22 };
        });
    },
    normalize(table, fromApi = true) {
        const account = table.cuenta ?? table.cuenta_activa;
        const layout = table.layout || {};
        const x = fromApi ? Number(layout.x || 0) / 800 * 100 : Number(table.x || 0);
        const y = fromApi ? Number(layout.y || 0) / 520 * 100 : Number(table.y || 0);
        const details = account?.details ?? account?.detalles_vigentes ?? [];
        const total = Number(account?.total || 0);
        const paid = Number(account?.paid ?? account?.abonado ?? 0);
        return {
            id: Number(table.id),
            name: table.name ?? table.nombre ?? '',
            tipo: table.tipo,
            modalidad: table.modalidad,
            estado: table.estado,
            tarifas: table.tarifas ?? { partida: Number(table.tarifa_partida || 0), hora: Number(table.tarifa_hora || 0) },
            x: Math.min(94, Math.max(6, x)),
            y: Math.min(90, Math.max(12, y)),
            layout,
            cuenta: account ? {
                id: Number(account.id),
                estado: account.estado,
                openedAt: account.openedAt ?? account.fecha_apertura ?? null,
                partidas: Number(account.partidas || 0),
                total,
                paid,
                balance: Number(account.balance ?? total - paid),
                timerStart: account.timerStart ?? account.inicio_tiempo ?? null,
                timerRate: account.timerRate ?? account.tarifa_cronometro ?? 0,
                details: details.map(detail => ({
                    id: Number(detail.id),
                    description: detail.description ?? detail.descripcion ?? '',
                    quantity: Number(detail.quantity ?? detail.cantidad ?? 0),
                    total: Number(detail.total ?? detail.subtotal ?? 0),
                })),
            } : null,
        };
    },
    select(table) {
        this.selected = table;
    },
    money(value) { return cop(Number(value || 0)); },
    zoomOut() { this.zoomBy(-0.1); },
    zoomIn() { this.zoomBy(0.1); },
    zoomBy(delta) { this.zoom = Math.min(2.2, Math.max(0.65, Number((this.zoom + delta).toFixed(2)))); },
    fit() { this.zoom = 1; this.pan = { x: 0, y: 0 }; },
    reset() { this.fit(); this.filter = ''; this.query = ''; this.mode = 'floor'; },
    startPan(event) {
        if (event.target.closest('.floor-table')) return;
        this.dragging = true;
        this.pointer = { id: event.pointerId, x: event.clientX, y: event.clientY };
        event.currentTarget.setPointerCapture?.(event.pointerId);
    },
    movePan(event) {
        if (!this.dragging || !this.pointer || this.pointer.id !== event.pointerId) return;
        this.pan.x += event.clientX - this.pointer.x;
        this.pan.y += event.clientY - this.pointer.y;
        this.pointer.x = event.clientX;
        this.pointer.y = event.clientY;
    },
    endPan() { this.dragging = false; this.pointer = null; },
    panBy(dx, dy) { this.pan.x += dx; this.pan.y += dy; },
    async refresh() {
        if (this.pollController) return;
        const controller = new AbortController();
        this.pollController = controller;
        try {
            const response = await fetch(this.$el.dataset.endpoint, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok || response.redirected) return;
            const payload = await response.json();
            if (!Array.isArray(payload.data) || !this.$el.isConnected) return;
            const next = this.distribute(payload.data.map(table => this.normalize(table)));
            const previous = this.selected?.id;
            this.tables = next;
            this.selected = next.find(table => table.id === previous) || null;
        } catch (error) {
            if (error.name !== 'AbortError') console.warn('No se pudo actualizar el plano de mesas.');
        } finally {
            if (this.pollController === controller) this.pollController = null;
        }
    },
}));

Alpine.data('arqueo', real => ({ real, cop }));

const filtrosCatalogo = new Map();
Alpine.data('catalogo', () => ({
    categoria: '', busqueda: '',
    init() {
        const cuenta = location.pathname;
        const anteriores = filtrosCatalogo.get(cuenta);
        if (anteriores) {
            this.categoria = anteriores.categoria;
            this.busqueda = anteriores.busqueda;
        }
        const guardar = () => filtrosCatalogo.set(cuenta, { categoria: this.categoria, busqueda: this.busqueda });
        this.$watch('categoria', guardar);
        this.$watch('busqueda', guardar);
    },
}));
Alpine.data('cobro', (total, abonado, pagos, anterior, partes) => ({
    total, abonado, pagos, anterior, partes: partes || 2,
    modo: anterior || 'total', seleccionado: [], efectivo: 0, nequi: 0, daviplata: 0,
    transferencia: 0, recibido: '', cop, medio: 'efectivo', manual: false,
    get importe() {
        if (this.modo === 'igual') {
            const partes = Number(this.partes);
            if (partes < 2 || partes > 30) return 0;
            return Math.floor(this.total / partes) + Number(this.pagos < this.total % partes);
        }
        if (this.modo === 'items') return this.seleccionado.reduce((suma, item) => suma + Number(item.split(':')[1]), 0);
        return this.total - this.abonado;
    },
    get efectivoFinal() { return this.manual ? Number(this.efectivo) : (this.medio === 'efectivo' ? this.importe : 0); },
    get cambio() { return this.efectivoFinal ? Math.max(0, Number(this.recibido || this.efectivoFinal) - this.efectivoFinal) : 0; },
    monto(medio) { return this.manual ? Number(this[medio]) : (this.medio === medio ? this.importe : 0); },
}));

Alpine.start();

let enviando = false;

document.addEventListener('submit', async event => {
    const form = event.target;
    if (!form.matches('[data-rapido]')) return;
    event.preventDefault();
    if (enviando) return;
    const data = new FormData(form, event.submitter);
    const boton = event.submitter;
    enviando = true;
    if (boton) boton.disabled = true;
    try {
        const response = await fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin' });
        if (!response.ok) throw new Error();
        const pagina = new DOMParser().parseFromString(await response.text(), 'text/html');
        const actual = document.querySelector('#contenido');
        const siguiente = pagina.querySelector('#contenido');
        if (!actual || !siguiente) {
            window.location.assign(response.url);
            return;
        }
        if (response.url !== location.href) {
            history.pushState(null, '', response.url);
            window.scrollTo(0, 0);
        }
        document.title = pagina.title;
        actual.replaceChildren(...siguiente.childNodes);
    } catch {
        document.querySelector('[data-error-red]')?.remove();
        const aviso = document.createElement('p');
        aviso.className = 'notice error';
        aviso.dataset.errorRed = '';
        aviso.setAttribute('role', 'alert');
        aviso.textContent = 'No se pudo confirmar la operación. Actualiza la cuenta antes de intentarlo otra vez.';
        document.querySelector('#contenido')?.prepend(aviso);
    } finally {
        enviando = false;
        if (boton) boton.disabled = false;
    }
});

window.addEventListener('popstate', () => location.reload());

setInterval(() => {
    const tablero = document.querySelector('.floor-page');
    if (!tablero || enviando || document.hidden) return;
    Alpine.$data(tablero).refresh();
}, 12000);
