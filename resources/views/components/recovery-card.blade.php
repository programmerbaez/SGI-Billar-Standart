@props(['titulo', 'descripcion' => null])
<x-layout :titulo="$titulo">
    <section class="panel recovery-card" aria-labelledby="recovery-title">
        <header class="recovery-header">
            <a class="brand recovery-brand" href="{{ route('portada') }}">
                @if($establecimiento->logoUrl())
                    <img class="club-logo" src="{{ $establecimiento->logoUrl() }}" alt="">
                @else
                    <span class="brand-icon"><x-icon name="marca"/></span>
                @endif
                <span>{{ $establecimiento->nombre_comercial }}</span>
            </a>
            <div class="recovery-heading">
                <h1 id="recovery-title">{{ $titulo }}</h1>
                @if($descripcion)<p class="muted">{{ $descripcion }}</p>@endif
            </div>
        </header>
        <x-mensajes/>
        {{ $slot }}
        <a class="back recovery-back" href="{{ route('login') }}"><x-icon name="volver"/> Volver al inicio de sesión</a>
    </section>
</x-layout>
