<x-layout titulo="Establecimiento">
    <div class="establishment-settings" data-establishment-settings>
        <header class="settings-heading">
            <span class="settings-heading-icon"><x-icon name="gestion"/></span>
            <div><h1>Establecimiento</h1><p class="muted">Personaliza tu negocio, la apariencia y los comprobantes de venta.</p></div>
        </header>

        @if(session('status'))
            <div class="notice" role="status">{{ session('status') }}</div>
        @endif
        <form method="post" action="{{ route('establecimiento.actualizar') }}" enctype="multipart/form-data" id="establishment-form" class="settings-grid">
            @csrf
            @method('PUT')

            <section class="panel settings-panel" aria-labelledby="identity-heading">
                <header><x-icon name="gestion"/><div><h2 id="identity-heading">Identidad del negocio</h2><p class="muted">Nombre y logotipo comercial.</p></div></header>
                <div class="settings-body">
                    <label for="settings-name">Nombre comercial
                        <input id="settings-name" name="nombre_comercial" maxlength="120" value="{{ old('nombre_comercial', $establecimiento->nombre_comercial) }}" required @error('nombre_comercial') aria-invalid="true" @enderror>
                    </label>
                    @error('nombre_comercial')<p class="field-error">{{ $message }}</p>@enderror
                    <div class="settings-logo-row">
                        <div class="settings-logo" data-logo-preview>
                            @if($establecimiento->logoUrl())<img src="{{ $establecimiento->logoUrl() }}" alt="Logotipo actual">@else<x-icon name="marca"/>@endif
                        </div>
                        <div>
                            <label for="settings-logo">Logotipo
                                <input id="settings-logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" @error('logo') aria-invalid="true" @enderror>
                            </label>
                            <p class="muted settings-help">PNG, JPG o WebP. Hasta 2 MB.</p>
                            @error('logo')<p class="field-error">{{ $message }}</p>@enderror
                            @if($establecimiento->logoUrl())<label class="check"><input name="eliminar_logo" type="checkbox" value="1" @checked(old('eliminar_logo'))> Quitar logotipo actual</label>@endif
                            @error('eliminar_logo')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </section>

            <section class="panel settings-panel" aria-labelledby="appearance-heading">
                <header><x-icon name="mesas"/><div><h2 id="appearance-heading">Apariencia</h2><p class="muted">Elige el tema predeterminado del sistema.</p></div></header>
                <div class="settings-body">
                    <fieldset class="settings-theme">
                        <legend>Tema predeterminado</legend>
                        <div class="settings-theme-options">
                            @foreach(['light' => 'Claro', 'dark' => 'Oscuro', 'auto' => 'Automático'] as $theme => $label)
                                <label class="settings-theme-option">
                                    <input type="radio" name="tema_predeterminado" value="{{ $theme }}" @checked(old('tema_predeterminado', $establecimiento->tema_predeterminado) === $theme) required>
                                    <span class="theme-thumbnail theme-{{ $theme }}" aria-hidden="true"><i></i><b><em></em><em></em></b></span>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @error('tema_predeterminado')<p class="field-error">{{ $message }}</p>@enderror
                    <fieldset class="settings-colors">
                        <legend>Color de identidad</legend>
                        <div class="settings-color-options">
                            @foreach(['verde' => ['Verde billar', '#15803D'], 'azul' => ['Azul', '#2563EB'], 'borgona' => ['Borgoña', '#881337']] as $color => [$label, $hex])
                                <label><input type="radio" name="color_acento" value="{{ $color }}" @checked(old('color_acento', $establecimiento->color_acento ?? 'verde') === $color) required><span class="color-dot" style="--swatch:{{ $hex }}"></span><span>{{ $label }}</span></label>
                            @endforeach
                        </div>
                    </fieldset>
                    @error('color_acento')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="muted settings-help">Los cambios definitivos se aplicarán al guardar. Tu preferencia personal puede sustituir el tema predeterminado.</p>
                </div>
            </section>

            <section class="panel settings-panel settings-receipt" aria-labelledby="receipt-heading">
                <header><x-icon name="recibo"/><div><h2 id="receipt-heading">Comprobantes de venta</h2><p class="muted">Información impresa en cada recibo.</p></div></header>
                <div class="settings-body settings-receipt-body">
                    <div class="settings-fields">
                        <label for="settings-address">Dirección
                            <input id="settings-address" name="comprobante_direccion" value="{{ old('comprobante_direccion', $establecimiento->comprobante_direccion) }}" maxlength="255" placeholder="Dirección del establecimiento" @error('comprobante_direccion') aria-invalid="true" @enderror>
                        </label>
                        @error('comprobante_direccion')<p class="field-error">{{ $message }}</p>@enderror
                        <label for="settings-phone">Teléfono
                            <input id="settings-phone" name="comprobante_telefono" type="tel" value="{{ old('comprobante_telefono', $establecimiento->comprobante_telefono) }}" maxlength="40" placeholder="Número de contacto" @error('comprobante_telefono') aria-invalid="true" @enderror>
                        </label>
                        @error('comprobante_telefono')<p class="field-error">{{ $message }}</p>@enderror
                        <label for="settings-message">Mensaje de pie de página
                            <textarea id="settings-message" name="comprobante_mensaje" rows="3" maxlength="500" placeholder="¡Gracias por tu visita!" @error('comprobante_mensaje') aria-invalid="true" @enderror>{{ old('comprobante_mensaje', $establecimiento->comprobante_mensaje) }}</textarea>
                        </label>
                        @error('comprobante_mensaje')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <aside class="settings-ticket-preview">
                        <h3><x-icon name="impresora"/> Vista previa del comprobante</h3>
                        <div class="settings-ticket">
                            <strong data-ticket-name>{{ old('nombre_comercial', $establecimiento->nombre_comercial) }}</strong>
                            <p class="muted" data-ticket-address>{{ old('comprobante_direccion', $establecimiento->comprobante_direccion) ?: 'Dirección comercial' }}</p>
                            <p class="muted" data-ticket-phone>{{ old('comprobante_telefono', $establecimiento->comprobante_telefono) ?: 'Teléfono de contacto' }}</p>
                            <hr><small class="muted">Comprobante de ejemplo</small>
                            <div><span>Mesa 01 · 1 h</span><span>$12.000</span></div>
                            <hr><div><b>TOTAL</b><b>$12.000</b></div><hr>
                            <p data-ticket-message>{{ old('comprobante_mensaje', $establecimiento->comprobante_mensaje) ?: '¡Gracias por tu visita!' }}</p>
                        </div>
                    </aside>
                </div>
            </section>

            <footer class="settings-footer">
                <p class="muted settings-help">Los cambios se aplicarán al guardar la configuración.</p>
                <div class="settings-actions"><a href="{{ route('establecimiento') }}" class="button secondary">Cancelar</a><button type="submit" class="button primary">Guardar cambios</button></div>
            </footer>
        </form>
    </div>
</x-layout>
