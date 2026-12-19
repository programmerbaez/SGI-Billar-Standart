<?php

namespace App\Services;

use App\Models\PasswordResetCode;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\PasswordRecoveryCodeNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

use function Illuminate\Support\defer;

class PasswordRecoveryService
{
    public const GENERIC = 'Si existe una cuenta asociada a este correo electrónico, recibirás un código de verificación.';

    public function generateCode(): string
    {
        $alphabet = config('password-recovery.alphabet');
        do {
            $code = '';
            for ($i = 0; $i < config('password-recovery.length'); $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (! preg_match('/[A-Z]/', $code) || ! preg_match('/[2-9]/', $code));

        return $code;
    }

    private function mac(string $purpose, string $value): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true);
        }
        if (! is_string($key) || strlen($key) < 16) {
            throw new RuntimeException('La clave de aplicación no está configurada.');
        }

        return hash_hmac('sha256', $value, hash_hkdf('sha256', $key, 32, 'sgi-password-recovery:'.$purpose));
    }

    public function subject(string $email): string
    {
        return $this->mac('subject', Str::lower(trim($email)));
    }

    private function codeHash(string $id, #[\SensitiveParameter] string $code): string
    {
        return $this->mac('otp', $id.':'.$code);
    }

    private function audit(string $event, ?string $subject, ?int $userId = null): void
    {
        DB::table('password_recovery_events')->insert([
            'event' => $event, 'subject_key' => $subject, 'user_id' => $userId, 'created_at' => now(),
        ]);
    }

    /**
     * The first write acquires SQLite's transaction write lock; on server
     * databases the row lock serializes requests with the same key.
     */
    private function lockBucket(string $scope, string $identity): object
    {
        $key = $this->mac('limit', $scope.':'.$identity);
        DB::table('password_recovery_limits')->insertOrIgnore([
            'key' => $key, 'hits' => 0, 'window_started_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('password_recovery_limits')->where('key', $key)->lockForUpdate()->first();
    }

    private function take(string $scope, string $identity, int $max, int $seconds, int $cooldown = 0): bool
    {
        $row = $this->lockBucket($scope, $identity);
        $time = now();
        $start = Carbon::parse($row->window_started_at);
        $hits = (int) $row->hits;
        if ($start->copy()->addSeconds($seconds)->lte($time)) {
            $start = $time;
            $hits = 0;
        }
        if ($hits >= $max || ($cooldown && $row->last_hit_at && Carbon::parse($row->last_hit_at)->addSeconds($cooldown)->gt($time))) {
            return false;
        }
        DB::table('password_recovery_limits')->where('key', $row->key)->update([
            'hits' => $hits + 1, 'window_started_at' => $start, 'last_hit_at' => $time, 'updated_at' => $time,
        ]);

        return true;
    }

    public function context(?string $id, ?string $binding): ?PasswordResetCode
    {
        if (! $id || ! $binding) {
            return null;
        }
        $row = PasswordResetCode::where('challenge_id', $id)->first();

        return $row && hash_equals($row->binding_hash, $this->mac('binding', $binding)) ? $row : null;
    }

    /**
     * Creates an indistinguishable dummy challenge for unknown, inactive or
     * rate-limited accounts. Mail is only attempted after the public response.
     */
    public function issue(string $email, string $ip, string $binding, ?string $previousId, bool $resend): PasswordResetCode
    {
        $email = Str::lower(trim($email));
        $subject = $this->subject($email);
        [$row, $user, $code] = DB::transaction(function () use ($email, $ip, $binding, $previousId, $resend, $subject) {
            $ipAllowed = $this->take('ip-issue', $ip, config('password-recovery.ip_send_count'), config('password-recovery.window'));
            $previous = $this->context($previousId, $binding);
            $validPrevious = $previous && $previous->subject_key === $subject;
            // A limited IP must not create unlimited persistent dummy records.
            if (! $ipAllowed) {
                return [$validPrevious ? $previous : $this->dummyContext($subject, $binding), null, null];
            }
            $this->lockBucket('subject', $subject);
            $previous = $this->context($previousId, $binding);
            $validPrevious = $previous && $previous->subject_key === $subject;
            $resendAllowed = ! $resend || $this->take('ip-resend', $ip, config('password-recovery.resend_requests'), 60);
            $cooldownAllowed = ! $validPrevious || $previous->resend_at->lte(now());
            $allowed = $ipAllowed && $resendAllowed && $cooldownAllowed
                && $this->take('subject-send', $subject, config('password-recovery.send_count'), config('password-recovery.window'), config('password-recovery.resend_wait'));
            $this->audit($resend ? 'resend_requested' : 'requested', $subject);

            if (! $allowed) {
                $this->audit('issue_limited', $subject);

                return [$validPrevious ? $previous : $this->dummyContext($subject, $binding), null, null];
            }

            $matches = User::whereRaw('LOWER(email) = ?', [$email])->limit(2)->lockForUpdate()->get();
            $user = $allowed && $matches->count() === 1 && $matches->first()->activo ? $matches->first() : null;
            if ($allowed) {
                PasswordResetCode::where(function ($query) use ($subject, $user) {
                    $query->where('subject_key', $subject);
                    if ($user) {
                        $query->orWhere('user_id', $user->id);
                    }
                })->whereNull('used_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }

            $id = bin2hex(random_bytes(32));
            $code = $this->generateCode();
            $row = PasswordResetCode::create([
                'user_id' => $user?->id,
                'challenge_id' => $id,
                'subject_key' => $subject,
                'binding_hash' => $this->mac('binding', $binding),
                'code_hash' => $this->codeHash($id, $code),
                'expires_at' => now()->addSeconds(config('password-recovery.ttl')),
                'resend_at' => now()->addSeconds(config('password-recovery.resend_wait')),
                'sent_at' => $allowed ? now() : null,
            ]);
            $this->audit($allowed ? 'challenge_created' : 'issue_limited', $subject, $user?->id);

            return [$row, $user, $code];
        }, 5);

        // Capture no exception or email contents in logs, even on SMTP failure.
        defer(function () use ($row, $user, $code): void {
            if (! $user || ! $code) {
                return;
            }
            try {
                $fresh = $row->fresh();
                $recipient = $user->fresh();
                if (! $fresh?->isLive() || ! $recipient?->activo || $this->subject($recipient->email) !== $row->subject_key) {
                    return;
                }
                if (! $this->secureMailer((string) config('mail.default'))) {
                    throw new RuntimeException('Se requiere un transporte de correo que no registre los mensajes.');
                }
                $recipient->notify(new PasswordRecoveryCodeNotification($code));
                $this->audit('code_sent', $row->subject_key, $user->id);
            } catch (Throwable) {
                $this->safeMailFailure('delivery_failed', $row->subject_key, $user->id);
            }
        });

        return $row;
    }

    private function dummyContext(string $subject, string $binding): PasswordResetCode
    {
        return new PasswordResetCode([
            'challenge_id' => bin2hex(random_bytes(32)),
            'subject_key' => $subject,
            'binding_hash' => $this->mac('binding', $binding),
            'expires_at' => now()->addSeconds(config('password-recovery.ttl')),
            'resend_at' => now()->addSeconds(config('password-recovery.resend_wait')),
        ]);
    }

    private function secureMailer(string $name, array $visited = []): bool
    {
        if (in_array($name, $visited, true)) {
            return false;
        }
        $mailer = config('mail.mailers.'.$name);
        if (! is_array($mailer)) {
            return false;
        }
        $transport = $mailer['transport'] ?? '';
        if ($transport === 'log') {
            return false;
        }
        if ($transport === 'array') {
            return app()->environment('testing');
        }
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $children = $mailer['mailers'] ?? [];
            if (! $children) {
                return false;
            }
            foreach ($children as $child) {
                if (! $this->secureMailer($child, [...$visited, $name])) {
                    return false;
                }
            }
        }

        return $transport !== '';
    }

    private function safeMailFailure(string $event, string $subject, int $userId): void
    {
        try {
            $this->audit($event, $subject, $userId);
        } catch (Throwable) {
            // Do not leak transport errors, recipient details or message contents.
        }
        Log::warning('Password recovery mail delivery failed.', ['event' => $event, 'user_id' => $userId]);
    }

    public function verify(PasswordResetCode $context, string $binding, #[\SensitiveParameter] string $code, string $ip): bool
    {
        return DB::transaction(function () use ($context, $binding, $code, $ip): bool {
            $this->lockBucket('subject', $context->subject_key);
            $requestAllowed = $this->take('ip-verify', $ip, config('password-recovery.verify_requests'), 60);
            $row = $this->context($context->challenge_id, $binding);
            if (! $row || ! $requestAllowed || ! $row->isLive() || $row->verified_at || $row->attempts >= config('password-recovery.code_attempts')) {
                $this->audit('verification_rejected', $context->subject_key);

                return false;
            }
            if (! $this->take('subject-attempt', $row->subject_key, config('password-recovery.account_attempts'), config('password-recovery.window'))) {
                $this->audit('attempts_limited', $row->subject_key);

                return false;
            }
            $row->increment('attempts');
            $matches = hash_equals($row->code_hash, $this->codeHash($row->challenge_id, $code));
            $user = $row->user_id ? User::whereKey($row->user_id)->lockForUpdate()->first() : null;
            if (! $matches || ! $user?->activo || $this->subject($user->email) !== $row->subject_key) {
                if ($row->attempts >= config('password-recovery.code_attempts')) {
                    $row->update(['revoked_at' => now()]);
                }
                $this->audit('verification_failed', $row->subject_key, $user?->id);

                return false;
            }

            $row->update(['verified_at' => now()]);
            $this->audit('verified', $row->subject_key, $user->id);

            return true;
        }, 5);
    }

    public function authorised(?PasswordResetCode $row): bool
    {
        return $row && $row->isLive() && $row->verified_at && $row->user_id;
    }

    public function reset(PasswordResetCode $context, string $binding, #[\SensitiveParameter] string $password): bool
    {
        $hash = Hash::make($password);
        $user = DB::transaction(function () use ($context, $binding, $hash): ?User {
            $this->lockBucket('subject', $context->subject_key);
            $row = $this->context($context->challenge_id, $binding);
            if (! $this->authorised($row)) {
                return null;
            }
            $user = User::whereKey($row->user_id)->lockForUpdate()->first();
            if (! $user?->activo || $this->subject($user->email) !== $row->subject_key) {
                return null;
            }

            $user->forceFill([
                'password' => $hash,
                'remember_token' => Str::random(60),
                'session_version' => (int) $user->session_version + 1,
            ])->save();
            $row->update(['used_at' => now()]);
            PasswordResetCode::where('user_id', $user->id)->whereNull('used_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
            // Version check revokes sessions for every supported session driver.
            // Delete server-side database sessions immediately when applicable.
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)->delete();
            }
            $this->audit('password_reset', $row->subject_key, $user->id);
            $this->audit('sessions_revoked', $row->subject_key, $user->id);

            return $user;
        }, 5);

        if (! $user) {
            return false;
        }

        defer(function () use ($user, $context): void {
            try {
                if (! $this->secureMailer((string) config('mail.default'))) {
                    throw new RuntimeException('Transporte de correo no seguro.');
                }
                $user->notify(new PasswordChangedNotification);
            } catch (Throwable) {
                $this->safeMailFailure('password_changed_notice_failed', $context->subject_key, $user->id);
            }
        });

        return true;
    }
}
