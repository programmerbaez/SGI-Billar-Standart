<x-layout titulo="Establecimiento">
    <style>
        .sgi-settings { max-width: 1120px; margin-inline: auto; color: var(--texto); }
        .sgi-settings * { box-sizing: border-box; }
        .sgi-settings .settings-back { display: inline-flex; align-items: center; gap: .5rem; font-size: .85rem; color: var(--muted); margin-bottom: 1.1rem; }
        .sgi-settings .settings-back:hover { color: var(--accion); }
        .sgi-settings .settings-heading { margin-bottom: 1.5rem; }
        .sgi-settings .settings-heading h1 { font-size: clamp(1.65rem, 3vw, 2rem); line-height: 1.2; font-weight: 650; letter-spacing: -.035em; margin: .3rem 0 .5rem; }
        .sgi-settings .settings-heading p { font-size: .9rem; color: var(--muted); }
        .sgi-settings .settings-form { display: grid; gap: 1rem; }
        .sgi-settings .settings-section { display: grid; grid-template-columns: minmax(0, 230px) minmax(0, 1fr); gap: 1.75rem; padding: 1.5rem; background: var(--panel); border: 1px solid var(--borde); border-radius: 12px; }
        .sgi-settings .section-info h2 { font-size: 1rem; font-weight: 650; letter-spacing: -.015em; margin: 0 0 .4rem; }
        .sgi-settings .section-info p, .sgi-settings .field-help { color: var(--muted); font-size: .8rem; line-height: 1.55; }
        .sgi-settings .fields { display: grid; gap: 1.1rem; min-width: 0; }
        .sgi-settings .field-pair { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        .sgi-settings .field { display: grid; gap: .4rem; min-width: 0; }
        .sgi-settings label { font-size: .85rem; font-weight: 550; color: var(--texto); }
        .sgi-settings input:not([type=checkbox]), .sgi-settings select, .sgi-settings textarea { width: 100%; min-width: 0; min-height: 44px; border: 1px solid var(--borde); border-radius: 8px; background: var(--fondo); color: var(--texto); padding: .65rem .8rem; font: inherit; font-size: .875rem; }
        .sgi-settings input[type=file] { padding: .4rem; }
        .sgi-settings input[type=file]::file-selector-button { border: 1px solid var(--borde); background: var(--panel); color: var(--texto); border-radius: 5px; padding: .4rem .65rem; margin-right: .6rem; cursor: pointer; }
        .sgi-settings textarea { resize: vertical; min-height: 96px; }
        .sgi-settings :is(input,select,textarea,a,button):focus-visible { outline: 2px solid var(--accion); outline-offset: 2px; }
        .sgi-settings [aria-invalid=true] { border-color: var(--rojo); }
        .sgi-settings .settings-error { color: var(--rojo); font-size: .8rem; }
        .sgi-settings .logo-row { display: grid; grid-template-columns: 80px minmax(0, 1fr); gap: 1rem; align-items: start; }
        .sgi-settings .logo-preview { width: 80px; height: 80px; border-radius: 12px; border: 1px solid var(--borde); background: var(--fondo); display: grid; place-items: center; overflow: hidden; color: var(--accion); }
        .sgi-settings .logo-preview img { width: 100%; height: 100%; object-fit: contain; padding: 6px; }
        .sgi-settings .logo-preview .icon { width: 32px; height: 32px; }
        .sgi-settings .remove-logo { display: flex; align-items: center; gap: .5rem; font-size: .8rem; color: var(--muted); }
        .sgi-settings .remove-logo input { width: 16px; height: 16px; accent-color: var(--accion); }
        .sgi-settings .accent-palette { display: flex; flex-wrap: wrap; gap: .5rem 1rem; color: var(--muted); font-size: .75rem; }
        .sgi-settings .accent-palette span { display: inline-flex; align-items: center; gap: .35rem; }
        .sgi-settings .accent-palette i { display: inline-block; width: 12px; height: 12px; border-radius: 50%; }
        .sgi-settings .settings-actions { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; padding: .75rem 0; }
        .sgi-settings .action-buttons { display: flex; gap: .65rem; flex-wrap: wrap; }
        .sgi-settings .settings-success { padding: .85rem 1rem; border: 1px solid var(--verde); border-radius: 8px; margin-bottom: 1rem; font-size: .85rem; }
        @media (max-width: 900px) { .sgi-settings .settings-section { grid-template-columns: minmax(0, 1fr); gap: 1rem; padding: 1.1rem; } }
        @media (max-width: 550px) { .sgi-settings .field-pair { grid-template-columns: minmax(0, 1fr); } .sgi-settings .logo-row { grid-template-columns: minmax(0, 1fr); } .sgi-settings .action-buttons { width: 100%; } .sgi-settings .action-buttons > * { flex: 1; justify-content: center; } }
    </style>

    <div class="sgi-settings">
        <a class="settings-back" href="{{ route('gestion') }}"><x-icon name="volver"/> Volver a gestión</a>
        <header class="settings-heading">
            <p class="eyebrow">Configuración del local</p>
            <h1>Establecimiento</h1>
            <p>Administra la identidad comercial, la apariencia del sistema y los datos de tus comprobantes.</p>
        </header>

        @if(session('status'))
            <div class="settings-success" role="status">{{ session('status') }}</div>
        @endif

        <form action="{{ route('establecimiento.actualizar') }}" method="post" enctype="multipart/form-data" class="settings-form">
            @csrf
            @method('PUT')

            <section class="settings-section" aria-labelledby="settings-identity">
                <div class="section-info">
                    <h2 id="settings-identity">Identidad comercial</h2>
                    <p>Nombre y logotipo que identifican tu establecimiento dentro de SGI Billar.</p>
                </div>
                <div class="fields">
                    <div class="field">
                        <label for="settings-name">Nombre comercial</label>
                        <input id="settings-name" name="nombre_comercial" value="{{ old('nombre_comercial', $establecimiento->nombre_comercial) }}" maxlength="120" required @error('nombre_comercial') aria-invalid="true" aria-describedby="settings-name-error" @enderror>
                        @error('nombre_comercial')<span class="settings-error" id="settings-name-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="logo-row">
                        <div class="logo-preview">
                            @if($establecimiento->logoUrl())
                                <img src="{{ $establecimiento->logoUrl() }}" alt="Logo actual">
                            @else
                                <x-icon name="marca"/>
                            @endif
                        </div>
                        <div class="field">
                            <label for="settings-logo">Logo del establecimiento</label>
                            <input id="settings-logo" type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-describedby="settings-logo-help{{ $errors->has('logo') ? ' settings-logo-error' : '' }}" @error('logo') aria-invalid="true" @enderror>
                            <span class="field-help" id="settings-logo-help">PNG, JPG o WebP. Máximo 2 MB y 3000 × 3000 px.</span>
                            @error('logo')<span class="settings-error" id="settings-logo-error">{{ $message }}</span>@enderror
                            @if($establecimiento->logoUrl())
                                <label class="remove-logo"><input type="checkbox" name="eliminar_logo" value="1" @checked(old('eliminar_logo'))> Quitar logo actual</label>
                                @error('eliminar_logo')<span class="settings-error">{{ $message }}</span>@enderror
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <section class="settings-section" aria-labelledby="settings-appearance">
                <div class="section-info">
                    <h2 id="settings-appearance">Apariencia</h2>
                    <p>Define el tema predeterminado y el color principal del sistema.</p>
                </div>
                <div class="fields">
                    <div class="field-pair">
                        <div class="field">
                            <label for="settings-theme">Tema predeterminado</label>
                            <select id="settings-theme" name="tema_predeterminado" required @error('tema_predeterminado') aria-invalid="true" aria-describedby="settings-theme-error" @enderror>
                                <option value="auto" @selected(old('tema_predeterminado', $establecimiento->tema_predeterminado) === 'auto')>Automático</option>
                                <option value="light" @selected(old('tema_predeterminado', $establecimiento->tema_predeterminado) === 'light')>Claro</option>
                                <option value="dark" @selected(old('tema_predeterminado', $establecimiento->tema_predeterminado) === 'dark')>Oscuro</option>
                            </select>
                            @error('tema_predeterminado')<span class="settings-error" id="settings-theme-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="settings-accent">Color de acento</label>
                            <select id="settings-accent" name="color_acento" required @error('color_acento') aria-invalid="true" aria-describedby="settings-accent-error" @enderror>
                                <option value="azul" @selected(old('color_acento', $establecimiento->color_acento) === 'azul')>Azul</option>
                                <option value="verde" @selected(old('color_acento', $establecimiento->color_acento) === 'verde')>Verde</option>
                                <option value="borgona" @selected(old('color_acento', $establecimiento->color_acento) === 'borgona')>Borgoña</option>
                            </select>
                            @error('color_acento')<span class="settings-error" id="settings-accent-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="accent-palette" aria-label="Colores disponibles">
                        <span><i style="background:#2563eb"></i> Azul</span>
                        <span><i style="background:#137a3c"></i> Verde</span>
                        <span><i style="background:#881337"></i> Borgoña</span>
                    </div>
                    <p class="field-help">El tema predeterminado se aplica cuando el navegador no tiene una preferencia personal guardada.</p>
                </div>
            </section>

            <section class="settings-section" aria-labelledby="settings-receipt">
                <div class="section-info">
                    <h2 id="settings-receipt">Datos del comprobante</h2>
                    <p>Información opcional para identificar el negocio en las tirillas y comprobantes internos.</p>
                </div>
                <div class="fields">
                    <div class="field-pair">
                        <div class="field">
                            <label for="settings-address">Dirección</label>
                            <input id="settings-address" name="comprobante_direccion" value="{{ old('comprobante_direccion', $establecimiento->comprobante_direccion) }}" maxlength="255" placeholder="Dirección del establecimiento" @error('comprobante_direccion') aria-invalid="true" aria-describedby="settings-address-error" @enderror>
                            @error('comprobante_direccion')<span class="settings-error" id="settings-address-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="settings-phone">Teléfono</label>
                            <input id="settings-phone" type="tel" name="comprobante_telefono" value="{{ old('comprobante_telefono', $establecimiento->comprobante_telefono) }}" maxlength="40" placeholder="Número de contacto" @error('comprobante_telefono') aria-invalid="true" aria-describedby="settings-phone-error" @enderror>
                            @error('comprobante_telefono')<span class="settings-error" id="settings-phone-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="field">
                        <label for="settings-message">Mensaje del comprobante</label>
                        <textarea id="settings-message" name="comprobante_mensaje" rows="3" maxlength="500" placeholder="Ej. Gracias por tu visita." aria-describedby="settings-message-help{{ $errors->has('comprobante_mensaje') ? ' settings-message-error' : '' }}" @error('comprobante_mensaje') aria-invalid="true" @enderror>{{ old('comprobante_mensaje', $establecimiento->comprobante_mensaje) }}</textarea>
                        <span class="field-help" id="settings-message-help">Hasta 500 caracteres. Puedes dejarlo vacío.</span>
                        @error('comprobante_mensaje')<span class="settings-error" id="settings-message-error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>

            <footer class="settings-actions">
                <p class="field-help">Los cambios se aplicarán al guardar la configuración.</p>
                <div class="action-buttons">
                    <a class="button secondary" href="{{ route('gestion') }}">Cancelar</a>
                    <button type="submit" class="button primary">Guardar cambios</button>
                </div>
            </footer>
        </form>
    </div>
</x-layout>
