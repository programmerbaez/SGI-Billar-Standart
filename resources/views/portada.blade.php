<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Billar de pool, tres bandas y zona social para compartir con amigos.">
    <title>SGI Billar · Billar y bar</title>
    @vite('resources/css/app.css')
</head>
<body class="portada">
    <header class="portada-nav">
        <a class="brand" href="{{ route('portada') }}"><span class="brand-icon"><x-icon name="marca"/></span> <span>SGI <b>Billar</b></span></a>
        @auth
            <a class="button secondary" href="{{ route('tablero') }}">Abrir tablero <x-icon name="flecha"/></a>
        @else
            <a class="button secondary" href="{{ route('login') }}">Ingreso del personal <x-icon name="flecha"/></a>
        @endauth
    </header>
    <main class="portada-main">
        <section class="portada-hero">
            <img src="{{ asset('imagenes/billar-bar.jpg') }}" alt="" fetchpriority="high">
            <div class="portada-intro">
                <div class="eyebrow">Pool <i></i> Tres bandas <i></i> Zona social</div>
                <h1>Billar <em>y bar</em></h1>
                <p>Juega una partida de pool o tres bandas y comparte algo de tomar con tus amigos.</p>
                <a class="button primary" href="#espacios">Conoce los espacios <x-icon name="flecha"/></a>
            </div>
        </section>
        <section id="espacios" class="portada-espacios" aria-labelledby="titulo-espacios">
            <h2 id="titulo-espacios">Nuestros espacios</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <article class="panel section">
                    <x-icon name="triangulo"/>
                    <h3>Zona de billar</h3>
                    <p class="muted">Mesas de pool y tres bandas para jugar por partida o por tiempo.</p>
                </article>
                <article class="panel section">
                    <x-icon name="copa"/>
                    <h3>Bar y zona social</h3>
                    <p class="muted">Mesas para compartir, con cervezas, licores, bebidas sin alcohol y pasabocas.</p>
                </article>
            </div>
        </section>
    </main>
</body>
</html>
