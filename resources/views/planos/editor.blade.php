<x-layout titulo="Editor de planos">
    <main class="plan-editor" x-data="floorEditor"
        data-initial='@json(["plan" => ["id" => $plan->id, "name" => $plan->name, "width" => $plan->width, "height" => $plan->height, "version" => $plan->version, "active" => $plan->active], "zones" => $zones->map(fn ($zone) => array_merge($zone->only(["id", "name", "x", "y", "width", "height", "rotation", "z_index", "locked"]), ["client_key" => "zone-" . $zone->id])), "elements" => $elements->map(fn ($element) => array_merge($element->only(["id", "zone_id", "mesa_id", "type", "label", "x", "y", "width", "height", "rotation", "z_index", "locked", "color"]), ["zone_key" => $element->zone_id ? "zone-" . $element->zone_id : null])), "plans" => $plans->map(fn ($item) => ["id" => $item->id, "name" => $item->name]), "mesaPalette" => $mesaPalette->map(fn ($mesa) => ["id" => $mesa->id, "label" => $mesa->nombre, "type" => "mesa"])])'
        data-show-url-base="{{ url('/admin/planos') }}"
        data-update-url-base="{{ url('/admin/planos') }}"
        data-operational-url="{{ route('planos.operativo') }}"
        data-create-url="{{ route('planos.create') }}"
        data-activate-url-template="{{ url('/admin/planos/__PLAN__/activar') }}"
        data-move-url-base="{{ url('/admin/planos') }}"
        data-csrf="{{ csrf_token() }}">
        <header class="page-head plan-editor-head">
            <div><p class="eyebrow">Administración · Diseño de sala</p><h1>Editor de planos</h1><span class="plan-active-badge" x-show="plan.active">Plano activo</span><span class="plan-inactive-badge" x-show="!plan.active">Plano inactivo</span></div>
            <div class="plan-editor-actions">
                <span class="plan-pending" x-show="pending" role="status">Cambios sin guardar</span>
                <a class="button-secondary" href="{{ route('tablero') }}">Volver a operación</a>
                <button type="button" class="button-secondary" @click="cancel()">Cancelar</button>
                <button type="button" class="button-secondary" @click="preview()" :aria-pressed="previewing">Vista previa</button>
                <button type="button" class="button-primary" @click="save()" :disabled="!pending || saving">Guardar plano</button>
            </div>
        </header>
        <div class="plan-editor-toolbar" role="toolbar" aria-label="Herramientas del plano">
            <label>Plano<select aria-label="Seleccionar plano" x-model="planId" @change="selectPlan($event.target.value)"><template x-for="item in plans" :key="item.id"><option :value="item.id" x-text="item.name"></option></template></select></label>
            <button type="button" class="button-secondary" @click="createPlan()" :disabled="pending || saving">Crear plano</button>
            <button type="button" class="button-secondary" @click="activatePlan()" :disabled="plan.active || pending || saving">Activar este plano</button>
            <div class="plan-tool-group">
                <button type="button" @click="undo()" :disabled="!canUndo" aria-label="Deshacer">↶</button><button type="button" @click="redo()" :disabled="!canRedo" aria-label="Rehacer">↷</button>
                <button type="button" @click="zoomBy(-0.1)" aria-label="Alejar">−</button><button type="button" @click="zoomBy(0.1)" aria-label="Acercar">+</button>
                <button type="button" @click="center()" aria-label="Centrar plano">Centrar</button><button type="button" @click="fit()" aria-label="Ajustar plano">Ajustar</button>
            </div>
            <label class="plan-toggle"><input type="checkbox" x-model="grid"> Cuadrícula</label><label class="plan-toggle"><input type="checkbox" x-model="guides"> Guías</label>
        </div>
        <div class="plan-editor-layout">
            <aside class="plan-editor-sidebar" aria-label="Paleta">
                <section><h2>Zonas</h2><template x-for="zone in zones" :key="zone.client_key || `zone-${zone.id}`"><button class="plan-zone-option" type="button" @click="selectZone(zone.id ?? zone.client_key)" :aria-pressed="selectedZone?.client_key === zone.client_key" x-text="zone.name"></button></template><button type="button" class="button-secondary" @click="addZone()">Añadir zona</button></section>
                <section><h2>Mesas comerciales</h2><p>Arrastra una mesa existente; su ficha comercial no se duplica.</p><div class="plan-palette"><template x-for="table in tablePalette" :key="table.id"><button type="button" draggable="true" @dragstart="startPaletteDrag($event, table)" @click="addTable(table)" x-text="table.label"></button></template></div></section>
                <section><h2>Decoración</h2><div class="plan-palette"><template x-for="item in decorPalette" :key="item.type"><button type="button" draggable="true" @dragstart="startPaletteDrag($event, item)" @click="addDecor(item)" x-text="item.label"></button></template></div></section>
            </aside>
            <section class="plan-editor-canvas-wrap" aria-label="Lienzo editable">
                <div class="plan-editor-canvas" :class="{'has-grid': grid, 'preview-mode': previewing}" @dragover.prevent @drop="dropElement($event)" @pointerdown="canvasPointerDown($event)" @pointermove="canvasPointerMove($event)" @pointerup="canvasPointerUp($event)" @pointercancel="canvasPointerUp($event)" tabindex="0">
                    <svg class="plan-editor-svg" :viewBox="`0 0 ${plan.width} ${plan.height}`" preserveAspectRatio="none" role="img" aria-label="Plano editable" data-coordinate-space="plan-units" data-pointer-space="svg-local">
                        <rect width="100%" height="100%" rx="12" class="plan-room"/>
                        <template x-for="zone in zones" :key="zone.client_key || `zone-${zone.id}`"><g :transform="`rotate(${zone.rotation || 0}, ${zone.x + zone.width/2}, ${zone.y + zone.height/2})`" :class="{'is-selected': selectedZone?.client_key === zone.client_key, 'is-locked': zone.locked}" @click.stop="selectZone(zone.id ?? zone.client_key)" @pointerdown.stop="beginZoneDrag($event, zone.id ?? zone.client_key)"><rect :x="zone.x" :y="zone.y" :width="zone.width" :height="zone.height" class="plan-zone"/><text :x="zone.x + 12" :y="zone.y + 24" x-text="zone.name"></text><template x-if="selectedZone?.client_key === zone.client_key && !zone.locked"><circle class="plan-grip" :cx="zone.x + zone.width" :cy="zone.y + zone.height" r="8" @pointerdown.stop="beginResize($event, 'zone', zone.id ?? zone.client_key)"/></template></g></template>
                        <template x-for="element in elements" :key="element.id || element.client_key"><g :transform="`rotate(${element.rotation || 0}, ${element.x + element.width/2}, ${element.y + element.height/2})`" :class="{'is-selected': selectedElement?.id === element.id, 'is-locked': element.locked}" @click.stop="selectElement(element.id ?? element.client_key)" @pointerdown.stop="beginElementDrag($event, element.id ?? element.client_key)">
                            <rect :x="element.x" :y="element.y" :width="element.width" :height="element.height" rx="8" class="plan-element" :fill="element.color || '#ffffff'"/>
                            <text :x="element.x + element.width/2" :y="element.y + element.height/2" text-anchor="middle" dominant-baseline="middle" x-text="element.label"></text>
                            <template x-if="selectedElement?.id === element.id && !element.locked"><circle class="plan-grip" :cx="element.x + element.width" :cy="element.y + element.height" r="8" @pointerdown.stop="beginResize($event, 'element', element.id ?? element.client_key)"/><circle class="plan-rotate-grip" :cx="element.x + element.width/2" :cy="element.y - 14" r="7" @pointerdown.stop="beginRotate($event, element.id ?? element.client_key)"/></template>
                        </g></template>
                    </svg><span class="plan-edit-notice">Edición: las mesas no ejecutan operaciones</span>
                </div>
            </section>
            <aside class="plan-editor-inspector" aria-label="Propiedades">
                <h2>Propiedades</h2>
                <template x-if="selectedZone"><div class="plan-property-fields"><h3>Zona</h3><label>Nombre<input x-model="selectedZone.name" @input="markPending()"></label><label>X<input type="number" x-model.number="selectedZone.x" @input="markPending()"></label><label>Y<input type="number" x-model.number="selectedZone.y" @input="markPending()"></label><label>Ancho<input type="number" min="1" x-model.number="selectedZone.width" @input="markPending()"></label><label>Alto<input type="number" min="1" x-model.number="selectedZone.height" @input="markPending()"></label><label>Rotación<input type="number" x-model.number="selectedZone.rotation" @input="markPending()"></label><label>Capa<input type="number" x-model.number="selectedZone.z_index" @input="markPending()"></label><label class="plan-toggle"><input type="checkbox" x-model="selectedZone.locked" @change="markPending()"> Bloquear zona</label><button type="button" class="plan-danger" @click="confirmDeleteZone()">Eliminar zona</button></div></template>
                <template x-if="selectedElement"><div class="plan-property-fields"><h3 x-text="selectedElement.mesa_id ? 'Mesa vinculada' : 'Decoración'"></h3><label>Etiqueta<input x-model="selectedElement.label" @input="markPending()"></label><label>Zona<select :value="selectedElement.zone_key || selectedElement.zone_id || ''" @change="assignElementZone(selectedElement, zones.find(zone => zone.client_key === $event.target.value) || zones.find(zone => String(zone.id) === String($event.target.value)))"><option value="">Sin zona</option><template x-for="zone in zones" :key="zone.client_key || `zone-${zone.id}`"><option :value="zone.client_key || zone.id" x-text="zone.name"></option></template></select></label><label>Ancho<input type="number" min="1" x-model.number="selectedElement.width" @input="markPending()"></label><label>Alto<input type="number" min="1" x-model.number="selectedElement.height" @input="markPending()"></label><label>Rotación<input type="number" x-model.number="selectedElement.rotation" @input="markPending()"></label><label>Capa<input type="number" x-model.number="selectedElement.z_index" @input="markPending()"></label><label class="plan-toggle"><input type="checkbox" x-model="selectedElement.locked" @change="markPending()"> Bloquear elemento</label><label>Color<input type="color" x-model="selectedElement.color" @input="markPending()"></label><div class="plan-property-actions"><button type="button" @click="moveLayer(selectedElement, -1)">Enviar atrás</button><button type="button" @click="moveLayer(selectedElement, 1)">Traer delante</button></div><button type="button" class="button-secondary" @click="duplicateDecor()" :disabled="selectedElement.type === 'mesa'">Duplicar decoración</button><button type="button" class="plan-danger" @click="confirmDelete()">Eliminar elemento</button></div></template>
                <p x-show="!selectedZone && !selectedElement">Selecciona una zona o elemento para editar sus propiedades.</p>
            </aside>
        </div>
        <dialog x-ref="deleteDialog" aria-labelledby="delete-title"><h2 id="delete-title">¿Eliminar elemento?</h2><p>Esta acción solo se aplicará al guardar el plano.</p><button type="button" @click="$refs.deleteDialog.close()">Cancelar</button><button type="button" class="plan-danger" @click="deleteSelected(); $refs.deleteDialog.close()">Eliminar</button></dialog>
    </main>
</x-layout>
