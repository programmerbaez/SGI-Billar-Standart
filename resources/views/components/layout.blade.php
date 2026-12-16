@props(['titulo' => 'SGI Billar'])
<!DOCTYPE html>
<html lang="es" data-theme-default="{{ $establecimiento->tema_predeterminado }}" data-accent-light="{{ $establecimiento->accentColor() }}" data-accent-dark="{{ $establecimiento->accentColor(true) }}">
    <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>
        (() => {
            const modes = ['auto', 'light', 'dark'];
            let saved = null;
            try { saved = localStorage.getItem('sgi-theme'); } catch {}
            const configured = document.documentElement.dataset.themeDefault;
            const mode = modes.includes(saved) ? saved : (modes.includes(configured) ? configured : 'auto');
            document.documentElement.dataset.themeMode = mode;
            const dark = mode === 'dark' || (mode === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.style.setProperty('--accion', dark
                ? document.documentElement.dataset.accentDark
                : document.documentElement.dataset.accentLight);
        })();
    </script>
    <title>{{ $titulo }} · {{ $establecimiento->nombre_comercial }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@auth
<div class="shell" x-data="{ collapsed: localStorage.getItem('sgi-sidebar') === 'collapsed' }" :class="{ 'is-collapsed': collapsed }" x-cloak>
    <aside class="sidebar">
        <div class="flex items-center justify-between gap-2">
            <a class="brand" href="{{ route('tablero') }}">@if($establecimiento->logoUrl())<img class="club-logo" src="{{ $establecimiento->logoUrl() }}" alt="">@else<span class="brand-icon"><x-icon name="marca"/></span>@endif<span>{{ $establecimiento->nombre_comercial }}<small>Billar & bar</small></span></a>
            <button class="sidebar-toggle" type="button" aria-label="Contraer menú" :aria-expanded="(!collapsed).toString()" @click="collapsed = !collapsed; localStorage.setItem('sgi-sidebar', collapsed ? 'collapsed' : 'expanded')"><x-icon name="mesas"/></button>
        </div>
        <nav aria-label="Menú principal" class="nav">
            <span class="nav-group">OPERACIÓN</span>
            <a class="nav-link" title="Mesas" aria-current="{{ request()->routeIs('tablero','cuentas.*') ? 'page' : 'false' }}" href="{{ route('tablero') }}"><x-icon name="mesas"/> <span>Mesas</span></a>
            @if(auth()->user()->role === 'admin')
                <span class="nav-group">ADMINISTRACIÓN</span>
                @foreach(['caja' => 'Caja y turnos', 'finanzas' => 'Finanzas', 'inventario' => 'Inventario', 'gestion' => 'Gestión'] as $ruta => $texto)
                    <a class="nav-link" title="{{ $texto }}" aria-current="{{ request()->routeIs($ruta) ? 'page' : 'false' }}" href="{{ route($ruta) }}"><x-icon :name="$ruta"/> <span>{{ $texto }}</span></a>
                @endforeach
            @endif
        </nav>
        <div class="topbar">
            <strong>{{ $titulo }}</strong>
            <span class="muted local-time" data-local-time></span>
            <select id="theme-mode" class="theme-select" aria-label="Tema de apariencia">
                <option value="auto">Automático</option><option value="light">Claro</option><option value="dark">Oscuro</option>
            </select>
        </div>
        <div class="profile">
            <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            <span class="min-w-0"><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->role === 'admin' ? 'Administrador' : 'Mesero' }}</small></span>
            <form method="post" action="{{ route('salir') }}">@csrf<button class="icon-button" title="Cerrar sesión" aria-label="Cerrar sesión"><x-icon name="salir"/></button></form>
        </div>
    </aside>
    <main id="contenido" class="workspace">
        <x-mensajes/>
        {{ $slot }}
    </main>
</div>
@else
<main class="login-shell">
    {{ $slot }}
</main>
@endauth
</body>
</html>
