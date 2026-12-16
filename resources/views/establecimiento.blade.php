<a class="back" href="{{ route('gestion') }}"><x-icon name="volver"/> Volver a gestión</a>
<header class="page-head"><div><div class="eyebrow">Ajustes del local</div><h1>Establecimiento</h1><p class="muted">Personaliza la identidad y los datos que aparecen en los comprobantes.</p></div></header>
<form action="{{ route('establecimiento.actualizar') }}" method="post" enctype="multipart/form-data" class="establishment-form">
    @csrf
    @method('PUT')
    <section class="panel section"><h2>Identidad</h2>
        <label>Nombre comercial<input name="nombre_comercial" value="{{ old('nombre_comercial', $establecimiento->nombre_comercial) }}" required>@error('nombre_comercial')<span class="field-error">{{ $message }}</span>@enderror</label>
        @if($establecimiento->logoUrl())<img class="settings-logo" src="{{ $establecimiento->logoUrl() }}" alt="Logo actual">@endif
        <label>Logo del establecimiento<input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" @error('logo') aria-describedby="logo-error" aria-invalid="true" @enderror>@error('logo')<span class="field-error" id="logo-error">{{ $message }}</span>@enderror</label>
        @if($establecimiento->logoUrl())<label class="check-label"><input type="checkbox" name="eliminar_logo" value="1"> Quitar logo actual</label>@endif
    </section>
    <section class="panel section"><h2>Apariencia</h2>
        <label>Tema predeterminado<select name="tema_predeterminado" @error('tema_predeterminado') aria-describedby="tema-error" aria-invalid="true" @enderror><option value="auto" @selected(old('tema_predeterminado', $establecimiento->tema_predeterminado) === 'auto')>Automático</option><option value="light" @selected(old('tema_predeterminado', $establecimiento->tema_predeterminado) === 'light')>Claro</option><option value="dark" @selected(old('tema_predeterminado', $establecimiento->tema_predeterminado) === 'dark')>Oscuro</option></select>@error('tema_predeterminado')<span class="field-error" id="tema-error">{{ $message }}</span>@enderror</label>
        <label>Color de acento<select name="color_acento" @error('color_acento') aria-describedby="acento-error" aria-invalid="true" @enderror><option value="azul" @selected(old('color_acento', $establecimiento->color_acento) === 'azul')>Azul</option><option value="verde" @selected(old('color_acento', $establecimiento->color_acento) === 'verde')>Verde</option><option value="borgona" @selected(old('color_acento', $establecimiento->color_acento) === 'borgona')>Borgoña</option></select>@error('color_acento')<span class="field-error" id="acento-error">{{ $message }}</span>@enderror</label>
    </section>
    <section class="panel section"><h2>Datos del comprobante</h2>
        <label>Dirección<input name="comprobante_direccion" value="{{ old('comprobante_direccion', $establecimiento->comprobante_direccion) }}" @error('comprobante_direccion') aria-describedby="direccion-error" aria-invalid="true" @enderror>@error('comprobante_direccion')<span class="field-error" id="direccion-error">{{ $message }}</span>@enderror</label>
        <label>Teléfono<input name="comprobante_telefono" value="{{ old('comprobante_telefono', $establecimiento->comprobante_telefono) }}" @error('comprobante_telefono') aria-describedby="telefono-error" aria-invalid="true" @enderror>@error('comprobante_telefono')<span class="field-error" id="telefono-error">{{ $message }}</span>@enderror</label>
        <label>Mensaje<textarea name="comprobante_mensaje" rows="3" @error('comprobante_mensaje') aria-describedby="mensaje-error" aria-invalid="true" @enderror>{{ old('comprobante_mensaje', $establecimiento->comprobante_mensaje) }}</textarea>@error('comprobante_mensaje')<span class="field-error" id="mensaje-error">{{ $message }}</span>@enderror</label>
    </section>
    <button class="button primary">Guardar cambios</button>
</form>
