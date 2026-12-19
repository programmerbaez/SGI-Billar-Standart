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
            document.documentElement.style.setProperty('--accion-fill', document.documentElement.dataset.accentLight);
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
<div class="shell" x-data="appShell" :class="{ 'is-collapsed': collapsed, 'mobile-open': mobileOpen }" x-cloak>
    <button class="mobile-overlay" type="button" aria-label="Cerrar menú" x-show="mobileOpen" @click="closeMobileNav()" tabindex="-1"></button>
    <aside class="sidebar" aria-label="Navegación principal" :role="mobileViewport && mobileOpen ? 'dialog' : null" :aria-modal="mobileViewport && mobileOpen ? 'true' : null" :inert="mobileViewport && !mobileOpen" :aria-hidden="(mobileViewport && !mobileOpen).toString()">
        <div class="sidebar-brand">
            <a class="brand" href="{{ route('tablero') }}" aria-label="{{ $establecimiento->nombre_comercial }}">@if($establecimiento->logoUrl())<img class="club-logo" src="{{ $establecimiento->logoUrl() }}" alt="">@else<span class="brand-icon"><x-icon name="marca"/></span>@endif<span>{{ $establecimiento->nombre_comercial }}<small>Billar & bar</small></span></a>
            <button class="mobile-close icon-button" type="button" aria-label="Cerrar menú" x-ref="mobileNavClose" @click="closeMobileNav()"><x-icon name="salir"/></button>
        </div>
        <nav aria-label="Menú principal" class="nav">
            <span class="nav-group">Operación</span>
            <a class="nav-link" title="Mesas" aria-current="{{ request()->routeIs('tablero','cuentas.*') ? 'page' : 'false' }}" href="{{ route('tablero') }}"><x-icon name="mesas"/> <span>Mesas</span></a>
            @if(auth()->user()->role === 'admin')
                <span class="nav-group">Administración</span>
                @foreach(['caja' => 'Caja y turnos', 'finanzas' => 'Finanzas', 'inventario' => 'Inventario', 'gestion' => 'Gestión'] as $ruta => $texto)
                    <a class="nav-link" title="{{ $texto }}" aria-current="{{ request()->routeIs($ruta) ? 'page' : 'false' }}" href="{{ route($ruta) }}"><x-icon :name="$ruta"/> <span>{{ $texto }}</span></a>
                @endforeach
                <a class="nav-link" title="Planos" aria-current="{{ request()->routeIs('planos.editor') ? 'page' : 'false' }}" href="{{ route('planos.editor') }}"><x-icon name="mesas"/> <span>Planos</span></a>
                <span class="nav-group">Preferencias</span>
                <a class="nav-link" title="Establecimiento" aria-current="{{ request()->routeIs('establecimiento') ? 'page' : 'false' }}" href="{{ route('establecimiento') }}"><x-icon name="gestion"/> <span>Establecimiento</span></a>
            @endif
        </nav>
        <div class="profile">
            <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            <span class="profile-name"><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->role === 'admin' ? 'Administrador' : 'Mesero' }}</small></span>
            <form method="post" action="{{ route('salir') }}">@csrf<button class="profile-logout" type="submit" aria-label="Cerrar sesión" title="Cerrar sesión"><x-icon name="salir"/></button></form>
        </div>
    </aside>
    <div class="shell-main">
        <header class="topbar">
            <button class="sidebar-toggle icon-button" type="button" :aria-label="mobileViewport ? (mobileOpen ? 'Cerrar menú' : 'Abrir menú') : (collapsed ? 'Expandir menú' : 'Contraer menú')" :aria-expanded="(mobileViewport ? mobileOpen : !collapsed).toString()" x-ref="mobileNavTrigger" @click="mobileViewport ? openMobileNav($event.currentTarget) : toggleSidebar()"><x-icon name="menu"/></button>
            <div class="topbar-heading"><span class="breadcrumb">SGI Billar <span aria-hidden="true">/</span></span><strong>{{ $titulo }}</strong></div>
            <span class="muted local-time" data-local-time></span>
            <select id="theme-mode" class="theme-select" aria-label="Tema de apariencia">
                <option value="auto">Automático</option><option value="light">Claro</option><option value="dark">Oscuro</option>
            </select>
            <details class="account-menu"><summary><span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span>{{ auth()->user()->name }}</span></summary><div class="account-popover"><span>{{ auth()->user()->role === 'admin' ? 'Administrador' : 'Mesero' }}</span></div></details>
        </header>
        <main id="contenido" class="workspace">
            <x-mensajes/>
            {{ $slot }}
        </main>
    </div>
</div>
@else
<main class="login-shell">
    {{ $slot }}
</main>
@endauth
</body>
</html>
