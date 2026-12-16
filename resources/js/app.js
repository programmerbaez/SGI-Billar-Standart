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

setInterval(async () => {
    const tablero = document.querySelector('[data-tablero]');
    if (!tablero || enviando || document.hidden || tablero.contains(document.activeElement)) return;
    try {
        const response = await fetch(location.href, { credentials: 'same-origin' });
        if (!response.ok || response.redirected) return;
        const pagina = new DOMParser().parseFromString(await response.text(), 'text/html');
        const nuevo = pagina.querySelector('[data-tablero]');
        if (nuevo && !enviando && tablero.isConnected && !tablero.contains(document.activeElement)) tablero.replaceWith(nuevo);
    } catch {
        // Se conserva el tablero visible hasta la siguiente consulta.
    }
}, 12000);
