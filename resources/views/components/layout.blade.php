@props(['titulo' => 'SGI Billar'])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} · SGI Billar</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@auth
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('tablero') }}"><span class="brand-icon"><x-icon name="marca"/></span><span>SGI <b>Billar</b><small>Billar & bar</small></span></a>
        <nav aria-label="Menú principal" class="nav">
            <a @class(['nav-link','selected' => request()->routeIs('tablero','cuentas.*')]) href="{{ route('tablero') }}"><x-icon name="mesas"/> Mesas</a>
            @if(auth()->user()->role === 'admin')
                @foreach(['finanzas' => 'Finanzas', 'inventario' => 'Inventario', 'caja' => 'Caja', 'gestion' => 'Gestión'] as $ruta => $texto)
                    <a @class(['nav-link','selected' => request()->routeIs($ruta)]) href="{{ route($ruta) }}"><x-icon :name="$ruta"/> {{ $texto }}</a>
                @endforeach
            @endif
        </nav>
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
