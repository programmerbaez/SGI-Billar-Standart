@props(['mesa' => null])
<div class="field-grid">
    <label>Nombre<input name="nombre" required maxlength="80" value="{{ $mesa?->nombre }}"></label>
    <label>Tipo<select name="tipo"><option value="billar" @selected($mesa?->tipo === 'billar')>Billar</option><option value="consumo" @selected($mesa?->tipo === 'consumo')>Consumo</option></select></label>
    <label>Modalidad<select name="modalidad"><option value="">Solo consumo</option>@foreach(['Pool','Tres Bandas','Libre'] as $opcion)<option @selected(($mesa ? $mesa->modalidad : 'Pool') === $opcion)>{{ $opcion }}</option>@endforeach</select></label>
    <label>Tarifa por partida (COP)<input name="tarifa_partida" type="number" min="1" required value="{{ $mesa?->tarifa_partida ?? 2000 }}"></label>
    <label>Tarifa por hora (COP, 0 para desactivar)<input name="tarifa_hora" type="number" min="0" required value="{{ $mesa?->tarifa_hora ?? 12000 }}"></label>
    @if($mesa)<label>Estado<select name="activa"><option value="1" @selected($mesa->activa)>Activa</option><option value="0" @selected(!$mesa->activa)>Archivada</option></select></label>@endif
</div>
