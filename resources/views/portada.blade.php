<!DOCTYPE html>
<html lang="es" data-theme-default="{{ $establecimiento->tema_predeterminado }}" data-accent-light="{{ $establecimiento->accentColor() }}" data-accent-dark="{{ $establecimiento->accentColor(true) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Billar, bar y espacios para compartir.">
    <title>{{ $establecimiento->nombre_comercial }} · Billar y bar</title>
    <script>
        (() => {
            const validModes = ['auto', 'light', 'dark'];
            const root = document.documentElement;
            let storedMode = null;
            try { storedMode = localStorage.getItem('sgi-theme'); } catch {}
            const defaultMode = {{ Illuminate\Support\Js::from($establecimiento->tema_predeterminado) }};
            let mode = validModes.includes(storedMode) ? storedMode : (validModes.includes(defaultMode) ? defaultMode : 'auto');
            const preference = matchMedia('(prefers-color-scheme: dark)');
            const apply = () => {
                const dark = mode === 'dark' || (mode === 'auto' && preference.matches);
                root.dataset.theme = dark ? 'dark' : 'light';
                root.style.setProperty('--accion', dark ? root.dataset.accentDark : root.dataset.accentLight);
            };
            apply();
            preference.addEventListener('change', () => {
                if (mode === 'auto') apply();
            });
        })();
    </script>
    @vite('resources/css/app.css')
</head>
<body class="portada">
    <header class="portada-nav">
        <a class="brand" href="{{ route('portada') }}">
            @if($establecimiento->logoUrl()) <img class="club-logo" src="{{ $establecimiento->logoUrl() }}" alt="">
            @else <span class="brand-icon"><x-icon name="marca"/></span> @endif
            <span>{{ $establecimiento->nombre_comercial }}</span>
        </a>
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
                <h1>Una buena partida.<br><em>Mejor compañía.</em></h1>
                <p>Encuentra tu mesa, pide algo para compartir y disfruta el juego a tu ritmo.</p>
                <a class="button primary" href="#espacios">Conoce los espacios <x-icon name="flecha"/></a>
            </div>
            <span class="hero-caption">JUEGO · BAR · ENCUENTRO</span>
        </section>
        <section id="espacios" class="portada-espacios">
            <div class="section-heading"><div class="eyebrow">Un lugar para cada plan</div><h2>Nuestros espacios</h2></div>
            <div class="space-grid">
                <article class="space-card"><span class="space-number">01 / EL JUEGO</span><x-icon name="triangulo"/><h3>Billar</h3><p>Mesas de pool y tres bandas para una partida entre amigos o un rato de práctica.</p></article>
                <article class="space-card"><span class="space-number">02 / LA PAUSA</span><x-icon name="copa"/><h3>Bar</h3><p>Bebidas para acompañar la partida, desde opciones sin alcohol hasta algo para brindar.</p></article>
                <article class="space-card"><span class="space-number">03 / LA CHARLA</span><x-icon name="marca"/><h3>Zona social</h3><p>Un espacio para sentarse, ponerse al día y disfrutar juntos, dentro o fuera del juego.</p></article>
            </div>
        </section>
        <section class="club-note"><span class="eyebrow">El gusto de compartir</span><p>La mesa reúne. La buena compañía hace el resto.</p></section>
    </main>
    <footer class="portada-footer"><span>{{ $establecimiento->nombre_comercial }}</span><span>Billar · Bar · Zona social</span></footer>
</body>
</html>
