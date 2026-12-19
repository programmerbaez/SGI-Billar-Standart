<x-recovery-card titulo="Verifica tu correo" :descripcion="'Introduce el código de seis caracteres enviado a '.$maskedEmail.'.'">
    <div class="recovery-countdown" data-recovery-countdown data-expires-at="{{ $expiresAt }}" data-server-now="{{ $serverNow }}">
        <x-icon name="reloj"/><span>El código vence en <strong data-expiry-label>10:00</strong></span>
    </div>
    <form action="{{ route('password.verify') }}" method="post" class="recovery-form" data-otp-form data-expires-at="{{ $expiresAt }}" data-server-now="{{ $serverNow }}">
        @csrf
        <fieldset class="otp-fieldset">
            <legend class="sr-only">Código de verificación</legend>
            <div class="otp-boxes">
                @for($i = 0; $i < 6; $i++)
                    <input type="text" name="otp_parts[]" data-otp-input maxlength="6" inputmode="text" autocapitalize="characters" spellcheck="false" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" aria-label="Carácter {{ $i + 1 }} de 6" pattern="[A-HJ-NP-Z2-9a-hj-np-z]" required @if($i === 0) autofocus @endif>
                @endfor
            </div>
        </fieldset>
        @error('otp')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <p class="muted recovery-help">Puedes escribir o pegar el código completo.</p>
        <p data-otp-feedback class="field-error" role="status" aria-live="polite" hidden></p>
        <button type="submit" class="button primary" data-otp-submit>Verificar código</button>
    </form>
    <form action="{{ route('password.resend') }}" method="post" class="recovery-resend" data-resend-form data-resend-at="{{ $resendAt }}" data-server-now="{{ $serverNow }}">
        @csrf
        <button type="submit" class="button secondary" data-resend-button>Reenviar código</button>
    </form>
    <a href="{{ route('password.request') }}" class="back justify-center">Cambiar correo electrónico</a>
</x-recovery-card>
