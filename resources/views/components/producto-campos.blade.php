@props(['producto' => null])
<div class="field-grid">
    <label>Nombre<input name="nombre" required maxlength="120" value="{{ $producto?->nombre }}"></label>
    <label>Categoría<select name="categoria">@foreach(\App\Models\Producto::CATEGORIAS as $categoria)<option @selected($producto?->categoria === $categoria)>{{ $categoria }}</option>@endforeach</select></label>
    <label>Precio de compra (COP)<input type="number" name="precio_compra" min="0" required value="{{ $producto?->precio_compra }}"></label>
    <label>Precio de venta (COP)<input type="number" name="precio_venta" min="1" required value="{{ $producto?->precio_venta }}"></label>
    <label>Stock mínimo<input type="number" name="stock_minimo" min="0" required value="{{ $producto?->stock_minimo ?? 0 }}"></label>
    @if($producto)
        <label>Estado<select name="activo"><option value="1" @selected($producto->activo)>Activo</option><option value="0" @selected(!$producto->activo)>Archivado</option></select></label>
    @else
        <label>Stock inicial<input type="number" name="stock_actual" min="0" required value="0"></label>
    @endif
</div>
