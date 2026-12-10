@props(['usuario' => null])
<div class="field-grid">
    <label>Nombre<input name="name" required maxlength="120" value="{{ $usuario?->name }}"></label>
    <label>Correo electrónico<input name="email" type="email" required value="{{ $usuario?->email }}"></label>
    <label>Rol<select name="role"><option value="mesero">Mesero</option><option value="admin" @selected($usuario?->role === 'admin')>Administrador</option></select></label>
    <label>{{ $usuario ? 'Nueva contraseña (opcional)' : 'Contraseña' }}<input name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" @required(!$usuario)></label>
    @if($usuario)<label>Acceso<select name="activo"><option value="1" @selected($usuario->activo)>Activo</option><option value="0" @selected(!$usuario->activo)>Desactivado</option></select></label>@endif
</div>
