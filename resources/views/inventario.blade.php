<x-layout titulo="Inventario">
    @php($cop = \App\OperacionCaja::cop(...))
    <header class="page-head"><div><p class="eyebrow">Productos y existencias</p><h1>Inventario</h1></div></header>
    <section class="panel section mb-5">
        <details open><summary class="summary-title">Crear producto</summary>
            <form class="grid gap-3 pt-4" method="post" action="{{ route('productos.crear') }}">
                @csrf <x-producto-campos/>
                <button class="button primary justify-self-start"><x-icon name="mas"/> Crear producto</button>
            </form>
        </details>
    </section>
    <section class="panel section mb-5">
        <h2 class="section-title"><x-icon name="inventario"/> Productos</h2>
        <form method="get" action="{{ route('inventario') }}" class="inventory-filters">
            <label>Buscar producto<input type="search" name="busqueda" value="{{ request('busqueda') }}" placeholder="Nombre del producto"></label>
            <label>Categoría<select name="categoria"><option value="">Todas</option>@foreach(\App\Models\Producto::CATEGORIAS as $categoria)<option value="{{ $categoria }}" @selected(request('categoria') === $categoria)>{{ $categoria }}</option>@endforeach</select></label>
            <label>Estado<select name="estado">@foreach(['all'=>'Todos','activo'=>'Activo','archivado'=>'Archivado','agotado'=>'Agotado','bajo'=>'Stock bajo'] as $key=>$label)<option value="{{ $key }}" @selected(request('estado', 'all') === $key)>{{ $label }}</option>@endforeach</select></label>
            @if($producto)<input type="hidden" name="producto" value="{{ $producto->id }}">@endif
            <button class="button secondary">Filtrar productos</button>
        </form>
        @forelse($productos as $item)
            <article class="admin-row">
                <div class="admin-row-title">
                    <div><h3>{{ $item->nombre }}</h3><small class="muted">{{ $item->categoria }} · {{ $item->activo ? 'Activo' : 'Archivado' }}</small></div>
                    <span @class(['status','por_cobrar' => $item->activo && $item->stock_actual <= $item->stock_minimo])><i></i>{{ $item->stock_actual }} en stock · Mín. {{ $item->stock_minimo }}</span>
                    <span class="muted">Compra {{ $cop($item->precio_compra) }} · Venta {{ $cop($item->precio_venta) }}</span>
                    <a class="back" href="{{ route('inventario', ['producto' => $item->id]) }}#kardex">Ver Kardex</a>
                </div>
                <details><summary>Editar producto</summary>
                    <form method="post" action="{{ route('productos.editar', $item) }}" class="grid gap-3 py-3">
                        @csrf @method('PUT') <x-producto-campos :producto="$item"/>
                        <button class="button secondary justify-self-start">Guardar cambios</button>
                    </form>
                    @if($item->activo)
                        <form method="post" action="{{ route('productos.archivar', $item) }}">@csrf @method('DELETE')<button class="button danger">Archivar producto</button></form>
                    @endif
                </details>
                <details><summary>Registrar compra o movimiento</summary>
                    <form method="post" action="{{ route('productos.movimiento', $item) }}" x-data="{ tipo: 'entrada' }" class="grid gap-3 py-3">
                        @csrf
                        <div class="field-grid">
                            <label>Tipo<select name="tipo" x-model="tipo"><option value="entrada">Compra</option><option value="merma">Merma / rotura</option><option value="ajuste">Ajuste</option></select></label>
                            <label>Cantidad<input name="cantidad" type="number" :min="tipo === 'ajuste' ? -999999 : 1" max="999999" required></label>
                            <label x-show="tipo === 'entrada'">Proveedor<input name="proveedor" maxlength="120" :required="tipo === 'entrada'" :disabled="tipo !== 'entrada'"></label>
                            <label x-show="tipo === 'entrada'">Costo unitario (COP)<input name="costo" type="number" min="0" value="{{ $item->precio_compra }}" :required="tipo === 'entrada'" :disabled="tipo !== 'entrada'"></label>
                            <label>Motivo o referencia<input name="motivo" maxlength="255" required></label>
                        </div>
                        <button class="button primary justify-self-start">Registrar movimiento</button>
                    </form>
                </details>
            </article>
        @empty
            <p class="empty">Aún no hay productos registrados.</p>
        @endforelse
        {{ $productos->links() }}
    </section>
    <section class="panel section" id="kardex">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2>Kardex{{ $producto ? ' · '.$producto->nombre : '' }}</h2>
            @if($producto)<a class="back" href="{{ route('inventario') }}#kardex">Ver todos los productos</a>@endif
        </div>
        <form method="get" action="{{ route('inventario') }}" class="inventory-filters movement-filters">
            @if($producto)<input type="hidden" name="producto" value="{{ $producto->id }}">@endif
            <label>Tipo de movimiento<select name="tipo_movimiento"><option value="">Todos</option>@foreach(['entrada'=>'Compra','merma'=>'Merma / rotura','ajuste'=>'Ajuste'] as $key=>$label)<option value="{{ $key }}" @selected(request('tipo_movimiento') === $key)>{{ $label }}</option>@endforeach</select></label>
            <label>Desde<input type="date" name="desde" value="{{ request('desde') }}"></label>
            <label>Hasta<input type="date" name="hasta" value="{{ request('hasta') }}"></label>
            <button class="button secondary">Filtrar movimientos</button>
        </form>
        <div class="table-wrap">
            <table><thead><tr><th>Fecha</th><th>Producto</th><th>Movimiento</th><th>Cantidad</th><th>Saldo</th><th>Costo</th><th>Proveedor / motivo</th><th>Registró</th></tr></thead>
                <tbody>
                    @forelse($movimientos as $mov)
                        <tr><td>{{ $mov->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $mov->producto->nombre }}</td><td>{{ ucfirst($mov->tipo) }}</td><td>{{ $mov->cantidad > 0 ? '+' : '' }}{{ $mov->cantidad }}</td><td>{{ $mov->saldo }}</td><td>{{ $cop($mov->costo_unitario) }}</td><td>{{ $mov->proveedor ? $mov->proveedor.' · ' : '' }}{{ $mov->motivo }}</td><td>{{ $mov->usuario->name }}</td></tr>
                    @empty
                        <tr><td colspan="8">Sin movimientos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $movimientos->links() }}
    </section>
</x-layout>
