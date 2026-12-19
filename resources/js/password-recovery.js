const ALPHABET = /^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]+$/;

export function normalizeOtp(text) {
    const raw = String(text).replace(/[\s-]/g, '');
    if (!/^[A-Za-z2-9]+$/.test(raw)) return null;
    const cleaned = raw.toUpperCase();
    return cleaned.length > 0 && cleaned.length <= 6 && ALPHABET.test(cleaned) ? cleaned : null;
}

export function distributeOtp(values, text, position) {
    const code = normalizeOtp(text);
    if (!code) return null;
    const start = code.length === 6 ? 0 : position;
    if (start + code.length > values.length) return null;
    const updated = [...values];
    for (let i = 0; i < code.length; i++) updated[start + i] = code[i];
    return { values: updated, next: Math.min(start + code.length, values.length - 1), complete: updated.every(v => v.length === 1 && ALPHABET.test(v)) };
}

export function remainingSeconds(expiresAt, serverNow, elapsedMs) {
    return Math.max(0, Math.ceil(expiresAt - serverNow - elapsedMs / 1000));
}

export function mountRecovery(root = document) {
    const timeStarted = Date.now();
    const secondsFor = (el, key) => remainingSeconds(Number(el.dataset[key]), Number(el.dataset.serverNow), Date.now() - timeStarted);
    const format = seconds => String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0');
    const otpForm = root.querySelector('[data-otp-form]');
    const resetForm = root.querySelector('[data-reset-form]');
    const countdown = root.querySelector('[data-recovery-countdown]');
    const resend = root.querySelector('[data-resend-form]');
    let busy = false;
    let resetBusy = false;
    let resendBusy = false;
    let inputs = [];

    function tick() {
        if (countdown) {
            const seconds = secondsFor(countdown, 'expiresAt');
            const label = countdown.querySelector('[data-expiry-label]');
            if (label) label.textContent = format(seconds);
            countdown.classList.toggle('expired', seconds === 0);
            if (seconds === 0 && countdown.dataset.expired !== 'true') {
                countdown.dataset.expired = 'true';
                const message = countdown.querySelector('span');
                if (message) message.textContent = 'El código de verificación ha expirado. Solicita uno nuevo para continuar.';
            }
        }
        if (otpForm && secondsFor(otpForm, 'expiresAt') === 0 && !busy) {
            inputs.forEach(input => { input.disabled = true; });
            otpForm.querySelector('[data-otp-submit]').disabled = true;
        }
        if (resetForm && secondsFor(resetForm, 'expiresAt') === 0 && !resetBusy) {
            resetForm.querySelectorAll('input[type=password], input[type=text], button').forEach(el => { el.disabled = true; });
        }
        if (resend) {
            const button = resend.querySelector('[data-resend-button]');
            const seconds = secondsFor(resend, 'resendAt');
            button.disabled = seconds > 0 || resendBusy;
            if (!resendBusy) button.textContent = seconds > 0 ? 'Reenviar código en ' + format(seconds) : 'Reenviar código';
        }
    }

    if (otpForm) {
        inputs = [...otpForm.querySelectorAll('[data-otp-input]')];
        const feedback = otpForm.querySelector('[data-otp-feedback]');
        const submit = otpForm.querySelector('[data-otp-submit]');
        const report = message => { feedback.textContent = message; feedback.hidden = !message; };
        const clear = () => inputs.forEach(input => { input.value = ''; input.readOnly = false; });
        const values = () => inputs.map(input => input.value);
        const completed = () => values().every(v => v.length === 1 && ALPHABET.test(v));
        const send = () => {
            if (!busy && secondsFor(otpForm, 'expiresAt') > 0 && completed()) otpForm.requestSubmit();
        };
        function apply(text, index, prior = values()) {
            const result = distributeOtp(prior, text, index);
            if (!result) { report('Usa únicamente los seis caracteres válidos del código.'); return false; }
            inputs.forEach((input, i) => { input.value = result.values[i]; });
            report('');
            inputs[result.next].focus();
            inputs[result.next].select();
            if (result.complete) send();
            return true;
        }
        clear();
        inputs.forEach((input, index) => {
            input.addEventListener('input', () => {
                if (busy) return;
                const typed = input.value;
                input.value = '';
                if (typed && !apply(typed, index)) input.value = '';
                if (!typed) report('');
            });
            input.addEventListener('paste', event => {
                event.preventDefault();
                if (!busy) apply(event.clipboardData?.getData('text') ?? '', index);
            });
            input.addEventListener('keydown', event => {
                if (busy) return;
                if (event.key === 'Backspace' && !input.value && index > 0) {
                    event.preventDefault();
                    inputs[index - 1].value = '';
                    inputs[index - 1].focus();
                    report('');
                } else if (event.key === 'ArrowLeft' && index > 0) {
                    event.preventDefault(); inputs[index - 1].focus(); inputs[index - 1].select();
                } else if (event.key === 'ArrowRight' && index < inputs.length - 1) {
                    event.preventDefault(); inputs[index + 1].focus(); inputs[index + 1].select();
                }
            });
            input.addEventListener('focus', () => input.select());
        });
        otpForm.addEventListener('submit', event => {
            if (busy || !completed() || secondsFor(otpForm, 'expiresAt') <= 0) { event.preventDefault(); return; }
            busy = true;
            inputs.forEach(input => { input.readOnly = true; });
            submit.disabled = true;
            submit.textContent = 'Verificando código…';
            otpForm.setAttribute('aria-busy', 'true');
        });
        window.addEventListener('pageshow', event => {
            if (event.persisted) {
                busy = false; clear(); submit.disabled = false; submit.textContent = 'Verificar código'; otpForm.removeAttribute('aria-busy'); report(''); tick();
            }
        });
        inputs[0]?.focus();
    }

    for (const form of root.querySelectorAll('[data-recovery-loading]')) {
        let submitted = false;
        form.addEventListener('submit', event => {
            if (submitted || (form === resetForm && secondsFor(form, 'expiresAt') <= 0)) { event.preventDefault(); return; }
            submitted = true;
            if (form === resetForm) resetBusy = true;
            const button = form.querySelector('button[type=submit]');
            if (button) { button.disabled = true; button.textContent = button.dataset.loadingText || 'Procesando…'; }
            form.setAttribute('aria-busy', 'true');
        });
    }
    resend?.addEventListener('submit', event => {
        if (resendBusy || secondsFor(resend, 'resendAt') > 0) { event.preventDefault(); return; }
        resendBusy = true;
        const btn = resend.querySelector('[data-resend-button]');
        btn.disabled = true; btn.textContent = 'Enviando…';
    });

    if (countdown || resend) {
        tick();
        setInterval(tick, 250);
        document.addEventListener('visibilitychange', tick);
        window.addEventListener('pageshow', tick);
    }
}
