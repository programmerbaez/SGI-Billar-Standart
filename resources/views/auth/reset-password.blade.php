<x-recovery-card titulo="Crea una contraseña nueva" descripcion="Tu código fue verificado. Establece una nueva contraseña para entrar al sistema.">
    <div class="recovery-countdown" data-recovery-countdown data-expires-at="{{ $expiresAt }}" data-server-now="{{ $serverNow }}">
        <x-icon name="reloj"/><span>Autorización válida durante <strong data-expiry-label>00:00</strong></span>
    </div>
    <form action="{{ route('password.update') }}" method="post" class="recovery-form" data-recovery-loading data-reset-form data-expires-at="{{ $expiresAt }}" data-server-now="{{ $serverNow }}" x-data="{ revealed: false, confirmed: false }">
        @csrf
        <label for="new-password">Nueva contraseña
            <span class="password-field"><input id="new-password" name="password" type="password" :type="revealed ? 'text' : 'password'" autocomplete="new-password" minlength="8" maxlength="72" required autofocus @error('password') aria-invalid="true" @enderror><button type="button" class="password-toggle" @click="revealed = !revealed" :aria-pressed="revealed" x-text="revealed ? 'Ocultar' : 'Mostrar'">Mostrar</button></span>
        </label>
        <p class="muted recovery-help">Usa al menos 8 caracteres (máximo 72 bytes). Se recomienda una frase larga y única.</p>
        @error('password')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <label for="new-password-confirmation">Confirmar contraseña
            <span class="password-field"><input id="new-password-confirmation" name="password_confirmation" type="password" :type="confirmed ? 'text' : 'password'" autocomplete="new-password" minlength="8" maxlength="72" required><button type="button" class="password-toggle" @click="confirmed = !confirmed" :aria-pressed="confirmed" x-text="confirmed ? 'Ocultar' : 'Mostrar'">Mostrar</button></span>
        </label>
        <button class="button primary" type="submit" data-loading-text="Guardando contraseña…">Guardar contraseña</button>
    </form>
    <a class="back justify-center" href="{{ route('password.code') }}">Volver a la verificación</a>
</x-recovery-card>
