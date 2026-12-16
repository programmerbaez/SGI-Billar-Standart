<x-layout titulo="Iniciar sesión">
    <section class="panel login-card">
        <div class="login-photo">
            <img src="{{ asset('imagenes/billar-bar.jpg') }}" alt="">
            <a class="brand" href="{{ route('portada') }}"><span class="brand-icon"><x-icon name="marca"/></span><span>SGI <b>Billar</b></span></a>
        </div>
        <div class="login-form">
            <div class="eyebrow">Acceso del personal</div>
            <h1>Iniciar sesión</h1>
            <x-mensajes/>
            <form method="post" action="{{ route('entrar') }}" class="grid gap-5">
                @csrf
                <label>Correo electrónico<input name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus></label>
                <label>Contraseña<input name="password" type="password" autocomplete="current-password" required></label>
                <button class="button primary justify-center">Ingresar <x-icon name="flecha"/></button>
            </form>
            <a class="back" href="{{ route('portada') }}"><x-icon name="volver"/> Volver al billar y bar</a>
        </div>
    </section>
</x-layout>
