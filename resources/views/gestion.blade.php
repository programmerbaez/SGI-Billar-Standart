<x-layout titulo="Gestión">
    <header class="page-head"><div><p class="eyebrow">Configuración y equipo</p><h1>Gestión del local</h1></div><a class="button secondary" href="{{ route('establecimiento') }}">Identidad del establecimiento</a></header>
    <nav class="admin-tabs" aria-label="Secciones de gestión">
        @foreach(['mesas'=>'Mesas','planos'=>'Planos','usuarios'=>'Usuarios','auditoria'=>'Auditoría'] as $key=>$label)
            <a href="{{ route('gestion', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @if($tab === 'planos')
        <section class="panel section mb-5">
            <h2>Planos del local</h2>
            <p class="muted">Organiza la distribución de mesas y zonas.</p>
            <a class="button primary justify-self-start" href="{{ route('planos.editor') }}">Abrir editor de planos</a>
        </section>
    @endif
    <div class="grid gap-5 lg:grid-cols-2 mb-5">
        @if($tab === 'mesas')
        <section class="panel section">
            <h2 class="section-title"><x-icon name="mesas"/> Mesas y tarifas</h2>
            <details><summary>Crear mesa</summary>
                <form class="grid gap-3 pt-3" method="post" action="{{ route('gestion.mesa') }}">@csrf <x-mesa-campos/><button class="button primary justify-self-start">Crear mesa</button></form>
            </details>
            @foreach($mesas as $mesa)
                <details class="admin-row"><summary>{{ $mesa->nombre }} · {{ $mesa->activa ? ($mesa->modalidad ?? 'Consumo') : 'Archivada' }}</summary>
                    <form class="grid gap-3 pt-3" method="post" action="{{ route('gestion.mesa.editar', $mesa) }}">@csrf @method('PUT') <x-mesa-campos :mesa="$mesa"/><button class="button secondary justify-self-start">Guardar mesa</button></form>
                </details>
            @endforeach
        </section>
        @endif
        @if($tab === 'usuarios')
        <section class="panel section">
            <h2 class="section-title"><x-icon name="gestion"/> Usuarios</h2>
            <details><summary>Crear usuario</summary>
                <form class="grid gap-3 pt-3" method="post" action="{{ route('gestion.usuario') }}">@csrf <x-usuario-campos/><button class="button primary justify-self-start">Crear usuario</button></form>
            </details>
            @foreach($usuarios as $usuario)
                <details class="admin-row"><summary>{{ $usuario->name }} · {{ $usuario->activo ? ($usuario->role === 'admin' ? 'Administrador' : 'Mesero') : 'Desactivado' }}</summary>
                    <form class="grid gap-3 pt-3" method="post" action="{{ route('gestion.usuario.editar', $usuario) }}">@csrf @method('PUT') <x-usuario-campos :usuario="$usuario"/><button class="button secondary justify-self-start">Guardar usuario</button></form>
                </details>
            @endforeach
        </section>
        @endif
    </div>
    @if($tab === 'auditoria')
    <section class="panel section">
        <div><p class="eyebrow">Registro administrativo</p><h2>Auditoría de anulaciones</h2></div>
        <form method="get" action="{{ route('gestion') }}" class="inventory-filters">
            <input type="hidden" name="tab" value="auditoria">
            <label>Buscar cuenta o ítem<input type="search" name="busqueda" value="{{ request('busqueda') }}"></label>
            <label>Desde<input type="date" name="desde" value="{{ request('desde') }}"></label>
            <label>Hasta<input type="date" name="hasta" value="{{ request('hasta') }}"></label>
            <button class="button secondary">Filtrar auditoría</button>
        </form>
        <div class="table-wrap"><table><thead><tr><th>Fecha</th><th>Cuenta</th><th>Ítem</th><th>Monto</th><th>Motivo</th><th>Administrador</th></tr></thead><tbody>
            @forelse($anulaciones as $anulacion)
                <tr><td>{{ $anulacion->created_at->format('d/m/Y H:i:s') }}</td><td>#{{ $anulacion->cuenta_id }}</td><td>{{ $anulacion->detalle_descripcion }}</td><td>{{ \App\OperacionCaja::cop($anulacion->monto) }}</td><td>{{ $anulacion->motivo }}</td><td>{{ $anulacion->usuario->name }}</td></tr>
            @empty
                <tr><td colspan="6">Sin anulaciones registradas.</td></tr>
            @endforelse
        </tbody></table></div>
        {{ $anulaciones->links() }}
    </section>
    @endif
</x-layout>
