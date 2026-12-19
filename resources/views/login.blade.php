<x-layout titulo="Iniciar sesión">
    <section class="panel login-card" x-data="{ revealed: false, submitting: false }">
        <div class="login-photo">
            <img src="{{ asset('imagenes/billar-bar.jpg') }}" alt="">
            <a class="brand" href="{{ route('portada') }}">@if($establecimiento->logoUrl())<img class="club-logo" src="{{ $establecimiento->logoUrl() }}" alt="">@else<span class="brand-icon"><x-icon name="marca"/></span>@endif<span>{{ $establecimiento->nombre_comercial }}</span></a>
        </div>
        <div class="login-form">
            <div class="eyebrow">Acceso del personal</div>
            <h1>Iniciar sesión</h1>
            <x-mensajes/>
            <form method="post" action="{{ route('entrar') }}" class="grid gap-5" @submit="submitting = true">
                @csrf
                <label>Correo electrónico<input name="email" type="email" autocomplete="username" value="{{ old('email') }}" @error('email') aria-describedby="email-error" aria-invalid="true" @enderror required autofocus>@error('email')<span class="field-error" id="email-error">{{ $message }}</span>@enderror</label>
                <label>Contraseña<span class="password-field"><input name="password" type="password" :type="revealed ? 'text' : 'password'" autocomplete="current-password" required><button type="button" class="password-toggle" @click="revealed = !revealed" :aria-label="revealed ? 'Ocultar contraseña' : 'Mostrar contraseña'" :aria-pressed="revealed" x-text="revealed ? 'Ocultar' : 'Mostrar'">Mostrar</button></span></label>
                <a class="back justify-self-end" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                <button class="button primary justify-center" type="submit" :disabled="submitting"><span x-text="submitting ? 'Ingresando…' : 'Ingresar'">Ingresar</span><x-icon name="flecha"/></button>
            </form>
            <a class="back" href="{{ route('portada') }}"><x-icon name="volver"/> Volver al billar y bar</a>
        </div>
    </section>
</x-layout>
