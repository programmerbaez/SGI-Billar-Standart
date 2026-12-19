<?php

namespace App\Http\Controllers;

use App\Models\PasswordResetCode;
use App\Services\PasswordRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordRecoveryController extends Controller
{
    public function __construct(private PasswordRecoveryService $recovery) {}

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    private function context(Request $request): ?PasswordResetCode
    {
        $session = $request->session();
        $row = $this->recovery->context($session->get('recovery.id'), $session->get('recovery.binding'));
        if ($row) {
            return $row;
        }
        // A rate-limited session receives the same screen, with no valid authorisation.
        $dummy = $session->get('recovery.dummy');
        if (! is_array($dummy) || ! $session->has('recovery.binding') || ! $session->has('recovery.email')) {
            return null;
        }

        return new PasswordResetCode([
            'challenge_id' => $session->get('recovery.id'),
            'subject_key' => $this->recovery->subject($session->get('recovery.email')),
            'expires_at' => \Carbon\Carbon::createFromTimestamp($dummy['expires_at']),
            'resend_at' => \Carbon\Carbon::createFromTimestamp($dummy['resend_at']),
        ]);
    }

    private function rememberContext(Request $request, PasswordResetCode $row): void
    {
        $session = $request->session();
        if ($session->get('recovery.id') !== $row->challenge_id) {
            $session->forget('recovery.verified');
        }
        $session->put('recovery.id', $row->challenge_id);
        if ($row->exists) {
            $session->forget('recovery.dummy');
        } elseif (! $session->has('recovery.dummy')) {
            $session->put('recovery.dummy', [
                'expires_at' => $row->expires_at->getTimestamp(),
                'resend_at' => $row->resend_at->getTimestamp(),
            ]);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->validate(['email' => ['required', 'email', 'max:255']])['email'];
        $session = $request->session();
        $existing = $this->context($request);
        if (! $existing || $existing->subject_key !== $this->recovery->subject($email)) {
            $session->forget('recovery');
            $session->regenerate(true);
            $session->put('recovery.binding', bin2hex(random_bytes(32)));
        }
        $session->put('recovery.email', $email);
        $row = $this->recovery->issue($email, (string) $request->ip(), $session->get('recovery.binding'), $session->get('recovery.id'), false);
        $this->rememberContext($request, $row);

        return to_route('password.code')->with('aviso', PasswordRecoveryService::GENERIC);
    }

    public function code(Request $request): View|RedirectResponse
    {
        $row = $this->context($request);
        if (! $row) {
            return to_route('password.request');
        }
        $email = (string) $request->session()->get('recovery.email');
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $masked = mb_substr($local, 0, 1).'••••@'.$domain;

        return view('auth.verify-code', [
            'maskedEmail' => $masked,
            'expiresAt' => $row->expires_at->getTimestamp(),
            'resendAt' => $row->resend_at->getTimestamp(),
            'serverNow' => now()->getTimestamp(),
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $session = $request->session();
        $existing = $this->context($request);
        if (! $existing) {
            return to_route('password.request');
        }
        if ($existing->resend_at->isFuture()) {
            return to_route('password.code')->with('aviso', PasswordRecoveryService::GENERIC);
        }
        $row = $this->recovery->issue($session->get('recovery.email'), (string) $request->ip(), $session->get('recovery.binding'), $session->get('recovery.id'), true);
        $this->rememberContext($request, $row);

        return to_route('password.code')->with('aviso', PasswordRecoveryService::GENERIC);
    }

    public function verify(Request $request): RedirectResponse
    {
        $row = $this->context($request);
        if (! $row) {
            return to_route('password.request');
        }
        $pieces = $request->input('otp_parts', []);
        $code = is_array($pieces) && count($pieces) === 6 && count(array_filter($pieces, fn ($v) => is_string($v) && strlen($v) === 1)) === 6
            ? strtoupper(implode('', $pieces)) : '';
        $valid = preg_match('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/D', $code) === 1;
        // Invalid formats still consume attempts at the server boundary.
        $verified = $row->exists && $this->recovery->verify($row, $request->session()->get('recovery.binding'), $valid ? $code : '', (string) $request->ip());
        if (! $verified) {
            return to_route('password.code')->withErrors(['otp' => 'El código no es válido, ha expirado o se alcanzó el límite de intentos.']);
        }
        $request->session()->regenerate(true);
        $request->session()->put('recovery.verified', $row->challenge_id);

        return to_route('password.reset');
    }

    private function authorised(Request $request): ?PasswordResetCode
    {
        $row = $this->context($request);

        return $this->recovery->authorised($row) && $request->session()->get('recovery.verified') === $row->challenge_id ? $row : null;
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $row = $this->authorised($request);
        if (! $row) {
            return to_route('password.code')->withErrors(['otp' => 'Verifica un código vigente para continuar.']);
        }

        return view('auth.reset-password', ['expiresAt' => $row->expires_at->getTimestamp(), 'serverNow' => now()->getTimestamp()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $row = $this->authorised($request);
        if (! $row) {
            return to_route('password.code')->withErrors(['otp' => 'Verifica un código vigente para continuar.']);
        }
        $validator = Validator::make($request->all(), [
            'password' => ['required', 'string', 'confirmed', 'max:72', Password::min(8), function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('La contraseña supera el límite de 72 bytes del sistema.');
                }
            }],
        ]);
        if ($validator->fails()) {
            return to_route('password.reset')->withErrors($validator);
        }
        if (! $this->recovery->reset($row, $request->session()->get('recovery.binding'), $validator->validated()['password'])) {
            return to_route('password.code')->withErrors(['otp' => 'La autorización ya no es válida. Solicita un código nuevo.']);
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('aviso', 'Tu contraseña se ha restablecido correctamente. Ya puedes iniciar sesión con tus nuevas credenciales.');
    }
}
