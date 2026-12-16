import Alpine from 'alpinejs';

// SVG has no native HTMLTemplateElement. Preserve the SVG children while
// giving Alpine x-for/x-if a real template.content DocumentFragment.
function prepareSvgTemplates(root) {
    const templates = [...root.querySelectorAll('svg template')].reverse();
    for (const original of templates) {
        if (original instanceof HTMLTemplateElement) continue;
        const template = original.ownerDocument.createElement('template');
        for (const attribute of original.attributes) template.setAttribute(attribute.name, attribute.value);
        template.content.append(...original.childNodes);
        original.replaceWith(template);
    }
}


const validThemes = ['auto', 'light', 'dark'];
let savedTheme = null;
try {
    savedTheme = localStorage.getItem('sgi-theme');
} catch {}
let themeMode = document.documentElement.dataset.themeMode
    || (validThemes.includes(savedTheme) ? savedTheme : null)
    || (validThemes.includes(document.documentElement.dataset.themeDefault) ? document.documentElement.dataset.themeDefault : 'auto');
const applyTheme = mode => {
    themeMode = validThemes.includes(mode) ? mode : 'auto';
    const root = document.documentElement;
    const dark = themeMode === 'dark' || (themeMode === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    root.dataset.theme = dark ? 'dark' : 'light';
    root.dataset.themeMode = themeMode;
    const accent = dark ? root.dataset.accentDark : root.dataset.accentLight;
    if (accent) root.style.setProperty('--accion', accent);
};

applyTheme(themeMode);
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if (themeMode === 'auto') applyTheme('auto');
});
document.addEventListener('DOMContentLoaded', () => {
    const selector = document.querySelector('#theme-mode');
    if (selector) {
        selector.value = themeMode;
        selector.addEventListener('change', () => {
            try {
                localStorage.setItem('sgi-theme', selector.value);
            } catch {}
            applyTheme(selector.value);
        });
    }
    const clock = document.querySelector('[data-local-time]');
    if (!clock) return;
    const updateClock = () => {
        clock.textContent = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'America/Bogota' }).format(new Date());
    };
    updateClock();
    setInterval(updateClock, 30000);
});

Alpine.data('appShell', () => ({
    collapsed: false,
    mobileOpen: false,
    mobileViewport: false,
    mobileTrigger: null,
    previousBodyOverflow: '',
    init() {
        try {
            this.collapsed = localStorage.getItem('sgi-sidebar') === 'collapsed';
        } catch {}
        this.syncViewport();
        this.onKeydown = event => {
            if (event.key === 'Escape' && this.mobileOpen) {
                event.preventDefault();
                this.closeMobileNav();
                return;
            }
            if (event.key !== 'Tab' || !this.mobileOpen) return;
            const sidebar = this.$el.querySelector('.sidebar');
            const focusable = [...sidebar.querySelectorAll('a[href], area[href], button:not(:disabled), input:not(:disabled), select:not(:disabled), textarea:not(:disabled), summary, [contenteditable="true"], [tabindex]:not([tabindex="-1"])')]
                .filter(element => element.getClientRects().length > 0);
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (!sidebar.contains(document.activeElement)) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
            } else if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        };
        this.onResize = () => {
            const wasMobile = this.mobileViewport;
            const focusWasInSidebar = this.$el.querySelector('.sidebar')?.contains(document.activeElement);
            this.syncViewport();
            if (!wasMobile && this.mobileViewport && focusWasInSidebar) {
                this.$nextTick(() => this.$refs.mobileNavTrigger?.focus());
            }
            if (!this.mobileViewport && this.mobileOpen) this.closeMobileNav();
        };
        window.addEventListener('keydown', this.onKeydown);
        window.addEventListener('resize', this.onResize, { passive: true });
    },
    destroy() {
        window.removeEventListener('keydown', this.onKeydown);
        window.removeEventListener('resize', this.onResize);
        document.body.style.overflow = this.previousBodyOverflow;
    },
    syncViewport() {
        this.mobileViewport = window.matchMedia('(max-width: 810px)').matches;
    },
    toggleSidebar() {
        this.collapsed = !this.collapsed;
        try {
            localStorage.setItem('sgi-sidebar', this.collapsed ? 'collapsed' : 'expanded');
        } catch {}
    },
    openMobileNav(trigger) {
        if (this.mobileOpen) return;
        this.mobileTrigger = trigger || document.activeElement;
        this.mobileOpen = true;
        this.previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        this.$nextTick(() => this.$refs.mobileNavClose?.focus());
    },
    closeMobileNav(restoreFocus = true) {
        if (!this.mobileOpen) return;
        this.mobileOpen = false;
        document.body.style.overflow = this.previousBodyOverflow;
        if (restoreFocus) this.$nextTick(() => this.mobileTrigger?.focus());
    },
}));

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

Alpine.data('floorEditor', () => ({
    plan: {}, plans: [], zones: [], elements: [], mesas: [], tablePalette: [],
    decorPalette: [
        { type: 'bar', label: 'Barra' }, { type: 'wall', label: 'Muro' },
        { type: 'plant', label: 'Planta' }, { type: 'label', label: 'Rótulo' },
    ],
    planId: '', selectedZone: null, selectedElement: null,
    pending: false, saving: false, previewing: false, grid: true, guides: true, editorEnabled: true,
    zoom: 1, pan: { x: 0, y: 0 }, history: [], future: [], gesture: null, dragItem: null, saved: '',
    get canUndo() { return this.history.length > 0; },
    get canRedo() { return this.future.length > 0; },
    init() {
        const initial = JSON.parse(this.$root.dataset.initial || '{}');
        this.plan = initial.plan || {};
        this.editorEnabled = true;
        this.planId = String(this.plan.id || '');
        this.plans = initial.plans || [];
        this.zones = (initial.zones || []).map(zone => ({ ...zone, client_key: zone.client_key || this.key() }));
        this.elements = (initial.elements || []).map(element => ({ ...element, client_key: element.client_key || this.key() }));
        this.mesas = initial.mesas || initial.mesaPalette || [];
        this.tablePalette = this.mesas.map(mesa => ({ id: Number(mesa.id), label: mesa.nombre || mesa.label, tipo: mesa.tipo, activa: mesa.activa }));
        this.selectedZone = this.zones[0] || null;
        this.saved = this.snapshotString();
        this.$watch(() => this.snapshotString(), value => {
            this.pending = value !== this.saved;
        });
        this.$root.addEventListener('keydown', event => this.editorKeydown(event));
        this.$root.addEventListener('focusin', event => {
            if (event.target.matches('.plan-property-fields input, .plan-property-fields select')) this.beginInspectorEdit();
        });
    },
    key() { return `zone-${crypto.randomUUID?.() || `${Date.now()}-${Math.random()}`}`; },
    snapshot() {
        return {
            plan: { ...this.plan },
            zones: this.zones.map(zone => ({ ...zone })),
            elements: this.elements.map(element => ({ ...element })),
            selectedZoneId: this.selectedZone?.id ?? null,
            selectedZoneKey: this.selectedZone?.client_key ?? null,
            selectedElementId: this.selectedElement?.id ?? null,
            selectedElementKey: this.selectedElement?.client_key ?? null,
        };
    },
    snapshotString() { const { plan, zones, elements } = this.snapshot(); return JSON.stringify({ plan, zones, elements }); },
    remember() {
        this.history.push(this.snapshot());
        if (this.history.length > 100) this.history.shift();
        this.future = [];
    },
    restore(snapshot) {
        this.plan = { ...snapshot.plan };
        this.planId = String(this.plan.id || '');
        this.zones = snapshot.zones.map(zone => ({ ...zone }));
        this.elements = snapshot.elements.map(element => ({ ...element }));
        this.selectedZone = this.zones.find(zone => (zone.id && zone.id === snapshot.selectedZoneId) || (zone.client_key && zone.client_key === snapshot.selectedZoneKey)) || null;
        this.selectedElement = this.elements.find(element => (element.id && element.id === snapshot.selectedElementId) || (element.client_key && element.client_key === snapshot.selectedElementKey)) || null;
        this.pending = this.snapshotString() !== this.saved;
    },
    undo() {
        if (!this.canUndo) return;
        this.future.push(this.snapshot());
        this.restore(this.history.pop());
    },
    redo() {
        if (!this.canRedo) return;
        this.history.push(this.snapshot());
        this.restore(this.future.pop());
    },
    markPending() {
        if (this.pendingBeforeInput) {
            this.history.push(this.pendingBeforeInput);
            if (this.history.length > 100) this.history.shift();
            this.future = [];
            this.pendingBeforeInput = null;
        }
        this.pending = this.snapshotString() !== this.saved;
    },
    beginInspectorEdit() { this.pendingBeforeInput ||= this.snapshot(); },
    zoomBy(delta) { this.zoom = Math.max(.5, Math.min(2.5, Number((this.zoom + delta).toFixed(2)))); },
    center() { this.pan = { x: 0, y: 0 }; },
    fit() { this.zoom = 1; this.center(); },
    resolveRecord(records, idOrKey) {
        return records.find(record => String(record.id ?? record.client_key) === String(idOrKey)) || null;
    },
    selectPlan(id) {
        if (!id || String(id) === String(this.plan.id)) return;
        if (this.pending && !window.confirm('Hay cambios sin guardar. ¿Descartarlos y cambiar de plano?')) {
            this.planId = String(this.plan.id);
            return;
        }
        this.loadPlan(id);
    },
    async loadPlan(id) {
        try {
            const response = await fetch(`${this.$root.dataset.showUrlBase}/${id}`, {
                headers: { Accept: 'application/json' }, credentials: 'same-origin',
            });
            if (!response.ok) throw new Error();
            const { data } = await response.json();
            this.plan = data.plan;
            this.planId = String(data.plan.id);
            this.zones = (data.zones || []).map(zone => ({ ...zone, client_key: zone.client_key || this.key() }));
            this.elements = (data.elements || []).map(element => ({ ...element, client_key: element.client_key || this.key() }));
            this.selectedZone = this.zones[0] || null;
            this.selectedElement = null;
            this.history = []; this.future = [];
            this.saved = this.snapshotString(); this.pending = false;
            this.pendingBeforeInput = null;
            this.$root.dataset.updateUrl = `${this.$root.dataset.updateUrlBase}/${id}`;
        } catch {
            this.planId = String(this.plan.id);
            window.alert('No fue posible cargar ese plano.');
        }
    },
    async createPlan() {
        if (!this.editorEnabled || this.pending || this.saving) return;
        const name = window.prompt('Nombre del nuevo plano');
        if (!name?.trim()) return;
        const width = Number(window.prompt('Ancho del plano en unidades', String(this.plan.width || 800)));
        const height = Number(window.prompt('Alto del plano en unidades', String(this.plan.height || 520)));
        if (!Number.isInteger(width) || width < 1 || !Number.isInteger(height) || height < 1) {
            window.alert('El ancho y el alto deben ser números enteros mayores que cero.');
            return;
        }
        this.saving = true;
        try {
            const response = await fetch(this.$root.dataset.createUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.$root.dataset.csrf },
                body: JSON.stringify({ name: name.trim(), width, height }),
            });
            if (!response.ok) throw new Error();
            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }
            const result = await response.json();
            const id = result.data?.plan?.id ?? result.data?.id ?? result.id;
            if (!id) throw new Error();
            await this.loadPlan(id);
            const item = { id: Number(id), name: name.trim() };
            if (!this.plans.some(plan => Number(plan.id) === Number(id))) this.plans.push(item);
        } catch {
            window.alert('No fue posible crear el plano.');
        } finally {
            this.saving = false;
        }
    },
    async activatePlan() {
        if (!this.editorEnabled || !this.plan.id || this.plan.active || this.pending || this.saving) return;
        if (!window.confirm('¿Activar este plano para el tablero operativo?')) return;
        this.saving = true;
        try {
            const url = this.$root.dataset.activateUrlTemplate.replace('__PLAN__', this.plan.id);
            const response = await fetch(url, {
                method: 'POST', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.$root.dataset.csrf },
                body: JSON.stringify({ version: Number(this.plan.version) }),
            });
            if (!response.ok) throw new Error();
            const { data } = await response.json();
            this.plan.version = data.version;
            this.plans = this.plans.map(plan => ({ ...plan, active: Number(plan.id) === Number(this.plan.id) }));
            this.plan.active = true;
            await this.loadPlan(this.plan.id);
            window.dispatchEvent(new CustomEvent('plan-activated', { detail: { planId: this.plan.id } }));
        } catch {
            window.alert('No fue posible activar el plano.');
        } finally {
            this.saving = false;
        }
    },
    addZone() {
        this.remember();
        const zone = { id: null, client_key: this.key(), name: `Zona ${this.zones.length + 1}`, x: 20, y: 20, width: 220, height: 160, rotation: 0, z_index: this.zones.length, locked: false };
        this.zones.push(zone); this.selectedZone = zone; this.selectedElement = null;
    },
    startPaletteDrag(event, item) {
        this.dragItem = item;
        event.dataTransfer?.setData('text/plain', JSON.stringify(item));
        if (event.dataTransfer) event.dataTransfer.effectAllowed = 'copy';
    },
    addTable(table, point = null) {
        if (this.elements.some(element => Number(element.mesa_id) === Number(table.id))) {
            window.alert('Esta mesa ya está ubicada en este plano.');
            return;
        }
        this.remember();
        const element = { id: null, client_key: this.key(), zone_id: this.selectedZone?.id || null, zone_key: this.selectedZone?.id ? null : this.selectedZone?.client_key, mesa_id: Number(table.id), type: 'mesa', label: table.label || table.nombre, x: point?.x ?? 24, y: point?.y ?? 24, width: 100, height: 64, rotation: 0, z_index: this.elements.length, locked: false, color: null };
        this.elements.push(element); this.selectedElement = element; this.selectedZone = null;
    },
    addDecor(item, point = null) {
        this.remember();
        const element = { id: null, client_key: this.key(), zone_id: this.selectedZone?.id || null, zone_key: this.selectedZone?.id ? null : this.selectedZone?.client_key, mesa_id: null, type: 'decor', label: item.label, x: point?.x ?? 24, y: point?.y ?? 24, width: 100, height: 64, rotation: 0, z_index: this.elements.length, locked: false, color: '#94a3b8' };
        this.elements.push(element); this.selectedElement = element; this.selectedZone = null;
    },
    svgPoint(event) {
        const svg = this.$root.querySelector('.plan-editor-svg');
        if (!svg?.getScreenCTM()) return { x: 0, y: 0 };
        const point = svg.createSVGPoint();
        point.x = event.clientX; point.y = event.clientY;
        const local = point.matrixTransform((svg.querySelector('.editor-scene')?.getScreenCTM() || svg.getScreenCTM()).inverse());
        return { x: Math.round(local.x), y: Math.round(local.y) };
    },
    dropElement(event) {
        let item = this.dragItem;
        try { item = JSON.parse(event.dataTransfer?.getData('text/plain')) || item; } catch { }
        if (!item) return;
        const point = this.svgPoint(event);
        if (item.id) this.addTable(item, point); else this.addDecor(item, point);
        this.dragItem = null;
    },
    canvasPointerDown(event) {
        if (event.target.closest('.plan-element, .plan-zone, .plan-grip, .plan-rotate-grip') || this.previewing) return;
        this.gesture = { type: 'pan', pointerId: event.pointerId, x: event.clientX, y: event.clientY, pan: { ...this.pan } };
        event.currentTarget.setPointerCapture?.(event.pointerId);
    },
    canvasPointerMove(event) {
        if (!this.gesture || (this.gesture.pointerId !== undefined && event.pointerId !== this.gesture.pointerId)) return;
        const dx = event.clientX - this.gesture.x, dy = event.clientY - this.gesture.y;
        if (this.gesture.type === 'pan') {
            const matrix = this.$root.querySelector('.plan-editor-svg')?.getScreenCTM();
            if (matrix) this.pan = { x: this.gesture.pan.x + dx / matrix.a, y: this.gesture.pan.y + dy / matrix.d };
        }
        if (this.gesture.type === 'move') {
            const point = this.svgPoint(event);
            const target = this.gesture.target;
            target.x = Math.max(0, Math.min(Number(this.plan.width) - target.width, point.x - this.gesture.offsetX));
            target.y = Math.max(0, Math.min(Number(this.plan.height) - target.height, point.y - this.gesture.offsetY));
            if (this.grid) { target.x = Math.round(target.x / 10) * 10; target.y = Math.round(target.y / 10) * 10; }
        }
        if (this.gesture.type === 'resize') {
            const point = this.svgPoint(event), target = this.gesture.target;
            target.width = Math.max(1, Math.min(Number(this.plan.width) - target.x, Math.max(30, point.x - target.x))); target.height = Math.max(1, Math.min(Number(this.plan.height) - target.y, Math.max(24, point.y - target.y)));
        }
        if (this.gesture.type === 'rotate') {
            const point = this.svgPoint(event), target = this.gesture.target;
            target.rotation = ((Math.round(Math.atan2(point.y - target.y, point.x - target.x) * 180 / Math.PI) + 360) % 360);
        }
    },
    canvasPointerUp() {
        if (this.gesture?.type !== 'pan' && this.gesture) this.pending = this.snapshotString() !== this.saved;
        this.gesture = null;
    },
    beginElementDrag(event, idOrKey) { const element = this.resolveRecord(this.elements, idOrKey); this.selectElement(idOrKey); this.beginObjectDrag(event, element); },
    beginZoneDrag(event, idOrKey) { const zone = this.resolveRecord(this.zones, idOrKey); this.selectZone(idOrKey); this.beginObjectDrag(event, zone); },
    selectZone(idOrKey) { this.selectedZone = typeof idOrKey === 'object' ? idOrKey : this.resolveRecord(this.zones, idOrKey); this.selectedElement = null; },
    beginObjectDrag(event, target) {
        if (!target || target.locked || this.previewing) return;
        this.remember();
        const point = this.svgPoint(event);
        this.gesture = { type: 'move', pointerId: event.pointerId, target, offsetX: point.x - target.x, offsetY: point.y - target.y };
        event.currentTarget.ownerSVGElement?.setPointerCapture?.(event.pointerId);
    },
    beginResize(event, type, idOrKey) {
        const target = this.resolveRecord(type === 'zone' ? this.zones : this.elements, idOrKey);
        if (!target || target.locked) return;
        this.remember(); this.gesture = { type: 'resize', pointerId: event.pointerId, target };
        event.currentTarget.ownerSVGElement?.setPointerCapture?.(event.pointerId);
    },
    beginRotate(event, idOrKey) {
        const target = this.resolveRecord(this.elements, idOrKey);
        if (!target || target.locked) return;
        this.remember(); this.gesture = { type: 'rotate', pointerId: event.pointerId, target };
        event.currentTarget.ownerSVGElement?.setPointerCapture?.(event.pointerId);
    },
    touchMove() {},
    selectElement(idOrKey) { this.selectedElement = typeof idOrKey === 'object' ? idOrKey : this.resolveRecord(this.elements, idOrKey); this.selectedZone = null; },
    assignElementZone(element, zone) {
        this.remember();
        element.zone_id = zone?.id || null;
        element.zone_key = zone?.id ? null : (zone?.client_key || null);
        this.pending = this.snapshotString() !== this.saved;
    },
    moveLayer(element, direction) { this.remember(); element.z_index = Math.max(0, Number(element.z_index || 0) + direction); },
    duplicateDecor() {
        if (!this.selectedElement || this.selectedElement.type === 'mesa') return;
        this.remember();
        const duplicate = { ...this.selectedElement, id: null, client_key: this.key(), x: this.selectedElement.x + 16, y: this.selectedElement.y + 16, z_index: this.elements.length };
        this.elements.push(duplicate); this.selectedElement = duplicate;
    },
    confirmDelete() { this.$refs.deleteDialog.showModal(); },
    confirmDeleteZone() {
        if (!window.confirm('¿Eliminar zona? Los elementos de la zona quedarán sin zona.')) return;
        this.remember();
        const key = this.selectedZone?.client_key, id = this.selectedZone?.id;
        this.zones = this.zones.filter(zone => zone !== this.selectedZone);
        this.elements.forEach(element => {
            if (element.zone_id === id) element.zone_id = null;
            if (key && element.zone_key === key) element.zone_key = null;
        });
        this.selectedZone = null;
    },
    deleteSelected() {
        this.remember();
        if (this.selectedElement) this.elements = this.elements.filter(element => element !== this.selectedElement);
        this.selectedElement = null;
    },
    moveTableToPlan() { window.alert('El movimiento entre planos no está disponible desde el borrador del editor.'); },
    preview() { this.previewing = !this.previewing; },
    async save() {
        if (!this.editorEnabled || !this.pending || this.saving) return;
        this.saving = true;
        const payload = {
            version: Number(this.plan.version),
            plan: { name: this.plan.name, width: Number(this.plan.width), height: Number(this.plan.height), active: Boolean(this.plan.active) },
            zones: this.zones.map(zone => ({ id: zone.id, client_key: zone.client_key, name: zone.name, x: Number(zone.x), y: Number(zone.y), width: Number(zone.width), height: Number(zone.height), rotation: Number(zone.rotation || 0), z_index: Number(zone.z_index || 0), locked: Boolean(zone.locked) })),
            elements: this.elements.map(element => ({ id: element.id, zone_id: element.zone_id, zone_key: element.zone_key, mesa_id: element.mesa_id, type: element.type, label: element.label, x: Number(element.x), y: Number(element.y), width: Number(element.width), height: Number(element.height), rotation: Number(element.rotation || 0), z_index: Number(element.z_index || 0), locked: Boolean(element.locked), color: element.color })),
        };
        try {
            const response = await fetch(`${this.$root.dataset.updateUrlBase}/${this.plan.id}`, {
                method: 'PUT', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.$root.dataset.csrf },
                body: JSON.stringify(payload),
            });
            if (response.status === 409) throw new Error('Este plano cambió en otro dispositivo. Vuelve a cargarlo antes de guardar tus cambios.');
            if (!response.ok) throw new Error('No se pudo guardar. Verifica nombres, dimensiones y referencias del plano.');
            const { data } = await response.json();
            this.plan.version = data.version;
            // Reload server-assigned IDs and the new version after saving.
            await this.loadPlan(this.plan.id);
            window.dispatchEvent(new CustomEvent('plan-saved', { detail: { planId: this.plan.id } }));
        } catch (error) { window.alert(error.message || 'Error de red al guardar el plano.'); }
        finally { this.saving = false; }
    },
    cancel() {
        if (!this.pending || !window.confirm('¿Descartar los cambios sin guardar?')) return;
        this.loadPlan(this.plan.id);
    },
    editorKeydown(event) {
        if (event.target.matches('input,select,textarea')) return;
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'z') { event.preventDefault(); this.undo(); }
        else if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'y') { event.preventDefault(); this.redo(); }
        else if ((this.selectedElement || this.selectedZone) && ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key)) {
            const target = this.selectedElement || this.selectedZone;
            if (target.locked) return;
            event.preventDefault(); this.remember();
            const delta = event.shiftKey ? 10 : 1;
            target.x = Math.max(0, target.x + (event.key === 'ArrowLeft' ? -delta : event.key === 'ArrowRight' ? delta : 0));
            target.y = Math.max(0, target.y + (event.key === 'ArrowUp' ? -delta : event.key === 'ArrowDown' ? delta : 0));
        } else if (event.key === 'Delete' && this.selectedElement) this.confirmDelete();
    },
}));

import { planDimensions, layoutBounds, fitContentCamera, zoomCameraAtPoint, cameraMatrix, tablePlacement, distributeTables, tablesForPlan } from './floor-geometry.js';

Alpine.data('floorPlan', () => ({
    tables: [],
    allTables: [],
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
    pollTimer: null,
    plans: [],
    plan: null,
    selectedPlanId: null,
    planRequestController: null,
    planRequestSequence: 0,
    activePlanId: null,
    geometry: { zones: [], elements: [], walls: [] },
    camera: { scale: 1, translateX: 0, translateY: 0, fitScale: 1, autoFitEnabled: true, zoomMode: 'content', minZoom: .01, maxZoom: 6 },
    viewportSize: { width: 1, height: 1 },
    resizeObserver: null,
    resizeFrame: null,
    scene: null,
    pointers: new Map(),
    panStart: null,
    get sceneTransform() { return cameraMatrix({ scale: 1, x: 0, y: 0 }, this.camera); },
    get visibleTables() {
        const query = this.query.trim().toLocaleLowerCase('es-CO');
        return this.tables.filter(table => (!this.filter || table.estado === this.filter)
            && (!query || table.name.toLocaleLowerCase('es-CO').includes(query)));
    },
    get mapTables() { return this.visibleTables.filter(table => !table.unplaced); },
    get zones() { return this.geometry.zones || []; },
    get assignedMesaIds() {
        const selectedPlan = this.plans.find(plan => String(plan.id) === String(this.selectedPlanId));
        const ids = selectedPlan?.mesa_ids || selectedPlan?.mesas?.map(mesa => mesa.id)
            || this.plan?.mesa_ids || this.plan?.mesas?.map(mesa => mesa.id) || [];
        return new Set(ids.map(Number));
    },
    init() {
        this.scene = this.$root.querySelector('[data-floor-scene]');
        try { this.plans = JSON.parse(this.$root.dataset.plans || '[]'); } catch { this.plans = []; }
        this.plan = this.plans.find(plan => plan.active || plan.is_active) || this.plans[0] || { width: 1200, height: 800 };
        this.selectedPlanId = this.plan.id ?? null;
        this.activePlanId = this.plan.id ?? null;
        this.$nextTick(() => {
            const viewport = this.$root.querySelector('[data-floor-viewport]');
            const svg = this.$root.querySelector('[data-floor-svg]');
            if (!viewport || !svg) return;
            let previousWidth = 0, previousHeight = 0;
            const measure = () => {
                const rect = viewport.getBoundingClientRect();
                if (rect.width <= 0 || rect.height <= 0) return;
                this.viewportSize = { width: rect.width, height: rect.height };
                svg.setAttribute('viewBox', `0 0 ${rect.width} ${rect.height}`);
                if ((rect.width !== previousWidth || rect.height !== previousHeight) && (this.camera.autoFitEnabled || this.mode === 'floor')) {
                    this.camera.autoFitEnabled = true;
                    this.fit(this.camera.zoomMode);
                }
                previousWidth = rect.width;
                previousHeight = rect.height;
            };
            this.resizeObserver = new ResizeObserver(() => {
                if (this.resizeFrame) cancelAnimationFrame(this.resizeFrame);
                this.resizeFrame = requestAnimationFrame(() => { this.resizeFrame = null; measure(); });
            });
            this.resizeObserver.observe(viewport);
            measure();
        });
        try {
                this.allTables = JSON.parse(this.$root.dataset.tables || '[]').map(table => this.normalize(table, false));
                this.tables = this.distribute(this.allTables);
        } catch {
            this.tables = [];
        }
        try {
            const saved = JSON.parse(sessionStorage.getItem('sgi-floor-state') || 'null');
            if (saved && typeof saved === 'object') {
                this.mode = ['floor', 'grid', 'list'].includes(saved.mode) ? saved.mode : 'floor';
                this.filter = typeof saved.filter === 'string' ? saved.filter : '';
                this.query = typeof saved.query === 'string' ? saved.query : '';
                this.pendingSelectionId = Number.isInteger(saved.selectedId) ? saved.selectedId : null;
            }
        } catch {
            try { sessionStorage.removeItem('sgi-floor-state'); } catch {}
        }
        this.$watch('tables', () => {
            if (this.pendingSelectionId) {
                this.selected = this.tables.find(table => table.id === this.pendingSelectionId) || null;
                this.pendingSelectionId = null;
            }
        });
        const persist = () => {
            try {
                sessionStorage.setItem('sgi-floor-state', JSON.stringify({
                    mode: this.mode, filter: this.filter,
                    query: this.query, selectedId: this.selected?.id || null,
                }));
            } catch {}
        };
        ['mode', 'zoom', 'pan', 'filter', 'query', 'selected'].forEach(key => this.$watch(key, persist));
        this.refresh();
        this.pollTimer = window.setInterval(() => {
            if (!document.hidden) this.refresh();
        }, 12000);
    },
    destroy() {
        window.clearInterval(this.pollTimer);
        this.pollController?.abort();
        this.planRequestController?.abort();
        this.pollController = null;
        this.resizeObserver?.disconnect();
        if (this.resizeFrame) cancelAnimationFrame(this.resizeFrame);
    },
    distribute(tables, occupied = []) { return distributeTables(tables, this.plan, occupied); },
    normalize(table, fromApi = true) {
        const account = table.cuenta ?? table.cuenta_activa;
        const layout = table.layout || {};
        const x = fromApi ? Number(layout.x || 0) : Number(table.x || 0);
        const y = fromApi ? Number(layout.y || 0) : Number(table.y || 0);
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
            x,
            y,
            width: Number(layout.width || table.width || 180),
            height: Number(layout.height || table.height || 120),
            rotation: Number(layout.rotation || table.rotation || 0),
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
        if (Date.now() < (this.suppressClickUntil || 0)) return;
        this.selected = table;
    },
    setPlan(id) {
        if (!this.$root.dataset.planUrlBase) return;
        const selected = this.plans.find(plan => String(plan.id) === String(id));
        if (!selected) return;
        this.planRequestController?.abort();
        const controller = new AbortController();
        const sequence = ++this.planRequestSequence;
        this.planRequestController = controller;
        fetch(`${this.$root.dataset.planUrlBase}/${selected.id}`, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: controller.signal })
            .then(response => response.ok && !response.redirected ? response.json() : null).then(result => {
                if (sequence !== this.planRequestSequence) return;
                if (!result) {
                    this.selectedPlanId = this.plan?.id ?? this.activePlanId;
                    return;
                }
                this.plan = result.data?.plan || result.plan || selected;
                this.selectedPlanId = this.plan.id;
                this.geometry = result.data || result;
                this.applyGeometryToTables();
                this.camera.autoFitEnabled = true;
                this.fit(this.camera.zoomMode);
            }).catch(error => {
                if (error.name !== 'AbortError' && sequence === this.planRequestSequence) {
                    this.selectedPlanId = this.plan?.id ?? this.activePlanId;
                    console.warn('No se pudo cargar el plano seleccionado.');
                }
            })
            .finally(() => { if (this.planRequestController === controller) this.planRequestController = null; });
    },
    setMode(mode) {
        if (!['floor', 'grid', 'list'].includes(mode)) return;
        this.mode = mode;
        this.grid = mode === 'grid';
        if (mode === 'floor') {
            this.camera.autoFitEnabled = true;
            this.$nextTick(() => {
            const viewport = this.$root.querySelector('[data-floor-viewport]');
            const rect = viewport?.getBoundingClientRect();
            if (rect?.width > 0 && rect?.height > 0) {
                this.viewportSize = { width: rect.width, height: rect.height };
                this.fit('content');
            }
            });
        }
    },
    fit(mode = 'content') {
        this.camera.zoomMode = mode;
        if (this.viewportSize.width <= 1 || this.viewportSize.height <= 1) return;
        const tableElements = this.tables.filter(table => !table.unplaced).map(table => ({
            x: table.x - table.width / 2,
            y: table.y - table.height / 2,
            width: table.width,
            height: table.height,
            rotation: table.rotation,
            label: table.name,
        }));
        const bounds = mode === 'plan'
            ? { x: 0, y: 0, ...planDimensions(this.plan) }
            : layoutBounds({
                plan: this.plan,
                ...this.geometry,
                elements: [...(this.geometry.elements || []), ...tableElements],
            });
        const detailPanelWidth = this.selected && window.innerWidth > 1050 ? 320 : 0;
        const fitted = fitContentCamera(bounds, this.viewportSize, {
            ...this.camera,
            paddingRight: detailPanelWidth + 16,
            paddingLeft: 16,
            paddingTop: 16,
            paddingBottom: 16,
        });
        this.camera = { ...this.camera, ...fitted, autoFitEnabled: true };
    },
    resetCamera() { this.camera.autoFitEnabled = true; this.fit('content'); },
    zoomAtPointer(event, delta) {
        if (event.type === 'wheel' && !event.ctrlKey && !event.metaKey) return;
        event.preventDefault?.();
        const rect = this.$root.querySelector('[data-floor-svg]')?.getBoundingClientRect();
        if (!rect) return;
        this.camera = { ...this.camera, ...zoomCameraAtPoint(this.camera, this.camera.scale * Math.exp(Number(delta) * 1.2), { x: event.clientX - rect.left, y: event.clientY - rect.top }, this.camera), autoFitEnabled: false };
    },
    zoomBy(delta) {
        const svg = this.$root.querySelector('[data-floor-svg]');
        if (!svg) return;
        const rect = svg.getBoundingClientRect();
        this.zoomAtPointer({ clientX: rect.left + rect.width / 2, clientY: rect.top + rect.height / 2 }, Number(delta));
    },
    toggleGrid() { this.grid = !this.grid; },
    startPan(event) {
        if (event.target.closest('button,a')) return;
        if (event.target.closest('.floor-table-svg')) return;
        this.pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        this.panStart = { id: event.pointerId, x: event.clientX, y: event.clientY, moved: false };
        event.currentTarget.setPointerCapture?.(event.pointerId);
    },
    movePan(event) {
        const prior = this.pointers.get(event.pointerId);
        if (!prior) return;
        this.pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        if (this.pointers.size > 1) return;
        if (this.panStart?.id !== event.pointerId) return;
        const dx = event.clientX - this.panStart.x, dy = event.clientY - this.panStart.y;
        if (Math.hypot(dx, dy) > 4) { this.panStart.moved = true; this.camera.autoFitEnabled = false; }
        if (this.panStart.moved) {
            this.camera.translateX += dx; this.camera.translateY += dy;
            this.camera.autoFitEnabled = false;
            this.panStart.x = event.clientX; this.panStart.y = event.clientY;
        }
    },
    endPan(event) {
        if (event?.pointerId != null) this.pointers.delete(event.pointerId);
        if (this.panStart?.moved) this.suppressClickUntil = Date.now() + 350;
        this.panStart = null; this.pointers.clear();
        if (event?.currentTarget?.hasPointerCapture?.(event.pointerId)) event.currentTarget.releasePointerCapture(event.pointerId);
    },
    startPinch(event) {
        if (event.touches.length === 2) this.pinch = { distance: Math.hypot(event.touches[0].clientX - event.touches[1].clientX, event.touches[0].clientY - event.touches[1].clientY) };
    },
    movePinch(event) {
        if (event.touches.length !== 2 || !this.pinch?.distance) return;
        const [a, b] = event.touches;
        const distance = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
        const rect = this.$root.querySelector('[data-floor-svg]').getBoundingClientRect();
        this.camera = { ...this.camera, ...zoomCameraAtPoint(this.camera, this.camera.scale * distance / this.pinch.distance, { x: (a.clientX + b.clientX) / 2 - rect.left, y: (a.clientY + b.clientY) / 2 - rect.top }, this.camera), autoFitEnabled: false };
        this.pinch.distance = distance;
    },
    endPinch() { this.pinch = null; },
    keydown(event) {
        if (event.target.closest('input,select,textarea,button,a,[role="button"],[contenteditable="true"],[tabindex]:not([tabindex="-1"])')) return;
        if (event.key === '+' || event.key === '=') this.zoomBy(.1);
        else if (event.key === '-') this.zoomBy(-.1);
        else if (event.key === '0') this.resetCamera();
        else if (event.key.startsWith('Arrow')) { event.preventDefault(); this.camera.autoFitEnabled = false; this.camera.translateX += event.key === 'ArrowLeft' ? 24 : event.key === 'ArrowRight' ? -24 : 0; this.camera.translateY += event.key === 'ArrowUp' ? 24 : event.key === 'ArrowDown' ? -24 : 0; }
    },
    money(value) { return cop(Number(value || 0)); },
    applyGeometryToTables() {
        const previousLayout = JSON.stringify(this.tables.map(({ id, x, y, width, height, rotation, unplaced }) => [id, x, y, width, height, rotation, unplaced]));
        const elements = new Map((this.geometry.elements || []).filter(element => element.mesa_id).map(element => [Number(element.mesa_id), element]));
        const available = tablesForPlan(this.allTables, this.selectedPlanId, this.activePlanId, this.assignedMesaIds);
        const placed = available.map(table => {
            const element = elements.get(table.id);
            if (!element) return table;
            const placement = tablePlacement(element);
            return { ...table, ...placement, layout: element, unplaced: false };
        });
        const placedTables = placed.filter(table => elements.has(table.id));
        const placedIds = new Set(placedTables.map(table => table.id));
        const fallbacks = new Map(this.distribute(placed.filter(table => !placedIds.has(table.id)), placedTables).map(table => [table.id, table]));
        this.tables = placed.map(table => placedIds.has(table.id) ? table : fallbacks.get(table.id));
        if (this.selected) this.selected = this.tables.find(table => table.id === this.selected.id) || null;
        const nextLayout = JSON.stringify(this.tables.map(({ id, x, y, width, height, rotation, unplaced }) => [id, x, y, width, height, rotation, unplaced]));
        if (previousLayout !== nextLayout && this.camera.autoFitEnabled && this.camera.zoomMode === 'content') this.fit('content');
    },
    async refresh() {
        if (this.pollController) return;
        const controller = new AbortController();
        this.pollController = controller;
        try {
            const [response, planResponse] = await Promise.all([
                fetch(this.$root.dataset.endpoint, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                }),
                fetch(this.$root.dataset.operationalUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                signal: controller.signal,
                }),
            ]);
            if (!response.ok || response.redirected) return;
            const payload = await response.json();
            if (!this.$root.isConnected) return;
            const liveTables = Array.isArray(payload.data) ? payload.data : [];
            let operational = { data: { plan: null, elements: [] } };
            if (planResponse.ok && !planResponse.redirected) operational = await planResponse.json();
            const plan = operational.data?.plan;
            const nextGeometry = operational.data || { plan: null, elements: [] };
            const activePlan = plan;
            this.activePlanId = activePlan?.id ?? this.activePlanId;
            if (!this.selectedPlanId || String(this.selectedPlanId) === String(this.activePlanId)) {
                const changedGeometry = JSON.stringify(this.geometry) !== JSON.stringify(nextGeometry);
                if (plan) {
                    this.plan = plan;
                    this.selectedPlanId = plan.id;
                    if (changedGeometry) {
                        this.geometry = nextGeometry;
                        if (this.camera.autoFitEnabled) this.fit(this.camera.zoomMode);
                    }
                }
            }
            const normalized = liveTables.map(table => this.normalize(table));
            const previous = this.selected?.id;
            this.allTables = normalized;
            this.applyGeometryToTables();
            if (this.camera.autoFitEnabled) this.fit(this.camera.zoomMode);
            this.selected = this.tables.find(table => table.id === previous) || null;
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

prepareSvgTemplates(document);
Alpine.start();

const formulariosEnviando = new WeakSet();

document.addEventListener('submit', async event => {
    const form = event.target;
    if (!form.matches('[data-rapido]')) return;
    event.preventDefault();
    if (formulariosEnviando.has(form)) return;
    const data = new FormData(form, event.submitter);
    const isPayment = new URL(form.action, location.href).pathname.endsWith('/pagar');
    if (isPayment && form.dataset.paymentNeedsCheck === 'true') return;
    if (!data.has('_token')) {
        const token = form.querySelector('input[name="_token"]')?.value
            || document.querySelector('meta[name="csrf-token"]')?.content;
        if (token) data.append('_token', token);
    }
    const boton = event.submitter;
    const productId = data.get('producto_id');
    const controles = [...form.elements].map(control => [control, control.disabled]);
    formulariosEnviando.add(form);
    controles.forEach(([control]) => { control.disabled = true; });
    const actual = document.querySelector('#contenido');
    const foco = document.activeElement;
    const focoId = foco?.id;
    const focoName = foco?.name;
    const scrollX = window.scrollX, scrollY = window.scrollY;
    let paymentNeedsCheck = false;
    try {
        const response = await fetch(form.action, {
            method: 'POST', body: data, credentials: 'same-origin',
            headers: { Accept: 'text/html, application/xhtml+xml', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const responsePath = new URL(response.url || location.href, location.href).pathname.replace(/\/+$/, '') || '/';
        if (response.redirected && ['/login', '/ingresar'].includes(responsePath)) {
            window.location.assign(response.url);
            return;
        }
        const texto = await response.text();
        if (!response.ok) {
            if (isPayment) {
                paymentNeedsCheck = true;
                throw new Error('No se pudo confirmar la respuesta del pago. Actualiza la cuenta y verifica el saldo antes de volver a intentarlo.');
            }
            const paginaError = new DOMParser().parseFromString(texto, 'text/html');
            const mensaje = paginaError.querySelector('.alert-danger, .invalid-feedback, [role="alert"]')?.textContent?.trim();
            throw new Error(mensaje || (response.status === 419
                ? 'La sesión expiró. Inicia sesión nuevamente y verifica la cuenta antes de continuar.'
                : `No se pudo confirmar la operación (HTTP ${response.status}). Verifica la cuenta antes de volver a intentarlo.`));
        }
        const pagina = new DOMParser().parseFromString(texto, 'text/html');
        const siguiente = pagina.querySelector('#contenido');
        const errorServidor = response.redirected
            ? pagina.querySelector('#contenido .notice.error, .notice.error')
            : null;
        if (!actual || !siguiente) {
            window.location.assign(response.url);
            return;
        }
        const destino = response.url || form.action;
        if (new URL(destino, location.href).pathname !== location.pathname) {
            window.location.assign(destino);
            return;
        }
        if (destino !== location.href) {
            history.pushState(null, '', destino);
        }
        document.title = pagina.title;
        Alpine.destroyTree(actual);
        prepareSvgTemplates(siguiente);
        actual.replaceChildren(...siguiente.childNodes);
        Alpine.initTree(actual);
        if (errorServidor) {
            const aviso = actual.querySelector('.notice.error');
            aviso?.setAttribute('tabindex', '-1');
            aviso?.focus({ preventScroll: true });
            window.scrollTo(scrollX, scrollY);
            return;
        }
        window.scrollTo(scrollX, scrollY);
        let nuevoFoco = focoId ? document.getElementById(focoId) : null;
        if (!nuevoFoco && focoName) {
            nuevoFoco = [...document.querySelectorAll('[name]')].find(element => element.name === focoName);
        }
        if (!nuevoFoco && productId) {
            const productForm = [...actual.querySelectorAll('form[data-rapido]')].find(candidate =>
                candidate.querySelector('[name="producto_id"]')?.value === String(productId));
            nuevoFoco = productForm?.querySelector('button[type="submit"], input[type="submit"]');
        }
        nuevoFoco?.focus({ preventScroll: true });
        if (document.querySelector('.floor-page')) Alpine.$data(document.querySelector('.floor-page')).refresh();
    } catch (error) {
        if (isPayment) {
            paymentNeedsCheck = true;
            form.dataset.paymentNeedsCheck = 'true';
            document.querySelector('[data-error-red]')?.remove();
            const aviso = document.createElement('p');
            aviso.className = 'notice error';
            aviso.dataset.errorRed = '';
            aviso.setAttribute('role', 'alert');
            aviso.tabIndex = -1;
            aviso.textContent = error instanceof TypeError
                ? 'Se perdió la conexión y no se puede confirmar si el pago fue registrado. Actualiza la cuenta y verifica el saldo antes de volver a intentarlo.'
                : error.message;
            const actualizar = document.createElement('a');
            actualizar.className = 'button secondary';
            actualizar.href = location.href;
            actualizar.textContent = 'Actualizar cuenta';
            aviso.append(actualizar);
            document.querySelector('#contenido')?.prepend(aviso);
            aviso.focus();
            return;
        }
        document.querySelector('[data-error-red]')?.remove();
        const aviso = document.createElement('p');
        aviso.className = 'notice error';
        aviso.dataset.errorRed = '';
        aviso.setAttribute('role', 'alert');
        aviso.tabIndex = -1;
        aviso.textContent = error.message || 'No se pudo confirmar la operación. Verifica la cuenta antes de volver a intentarlo.';
        document.querySelector('#contenido')?.prepend(aviso);
        aviso.focus?.();
    } finally {
        formulariosEnviando.delete(form);
        if (!paymentNeedsCheck) {
            controles.forEach(([control, disabled]) => { if (control.isConnected) control.disabled = disabled; });
        }
    }
});

window.addEventListener('popstate', () => location.reload());
