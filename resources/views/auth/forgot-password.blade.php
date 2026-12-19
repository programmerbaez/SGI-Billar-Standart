<x-recovery-card titulo="Recuperar contraseña" descripcion="Introduce el correo electrónico de tu cuenta para solicitar un código de verificación.">
    <form action="{{ route('password.email') }}" method="post" class="recovery-form" data-recovery-loading>
        @csrf
        <label for="recovery-email">Correo electrónico
            <input id="recovery-email" name="email" type="email" maxlength="255" autocomplete="email" value="{{ old('email') }}" required autofocus @error('email') aria-invalid="true" aria-describedby="recovery-email-error" @enderror>
        </label>
        @error('email')<p class="field-error" id="recovery-email-error" role="alert">{{ $message }}</p>@enderror
        <button class="button primary" type="submit" data-loading-text="Enviando código…">Enviar código de verificación <x-icon name="flecha"/></button>
    </form>
</x-recovery-card>
