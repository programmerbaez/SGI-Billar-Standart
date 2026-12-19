<?php

namespace Tests\Feature;

use App\Models\PasswordResetCode;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\PasswordRecoveryCodeNotification;
use App\Services\PasswordRecoveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function issue(User $user): string
    {
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirectToRoute('password.code');
        Notification::assertSentTo($user, PasswordRecoveryCodeNotification::class);

        return Notification::sent($user, PasswordRecoveryCodeNotification::class)->last()->code;
    }

    private function verify(string $code)
    {
        return $this->post(route('password.verify'), ['otp_parts' => str_split($code)]);
    }

    public function test_code_format_never_contains_ambiguous_characters(): void
    {
        $service = app(PasswordRecoveryService::class);
        for ($i = 0; $i < 100; $i++) {
            $code = $service->generateCode();
            $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/', $code);
            $this->assertMatchesRegularExpression('/[A-Z]/', $code);
            $this->assertMatchesRegularExpression('/[2-9]/', $code);
        }
    }

    public function test_valid_code_resets_password_once_and_revokes_previous_sessions(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->assertSame(0, $user->session_version ?? 0);
        $code = $this->issue($user);
        $row = PasswordResetCode::firstOrFail();
        $this->assertNotSame($code, $row->code_hash);
        $this->assertSame(64, strlen($row->code_hash));
        $this->verify($code)->assertRedirectToRoute('password.reset');
        $response = $this->get(route('password.reset'))->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->post(route('password.update'), ['password' => 'Nueva frase segura 2026', 'password_confirmation' => 'Nueva frase segura 2026'])->assertRedirectToRoute('login');
        $this->assertTrue(Hash::check('Nueva frase segura 2026', $user->fresh()->password));
        $this->assertSame(1, $user->fresh()->session_version);
        $this->assertNotNull($row->fresh()->used_at);
        Notification::assertSentTo($user, PasswordChangedNotification::class);
        $this->assertDatabaseHas('password_recovery_events', ['event' => 'password_reset', 'user_id' => $user->id]);
        $this->post(route('password.update'), ['password' => 'Otro cambio 2026', 'password_confirmation' => 'Otro cambio 2026'])->assertRedirectToRoute('password.code');
        $this->assertTrue(Hash::check('Nueva frase segura 2026', $user->fresh()->password));
        $this->actingAs($user->fresh())->withSession(['auth.session_version' => 0])->get(route('tablero'))->assertRedirectToRoute('login');
    }

    public function test_unknown_and_inactive_accounts_receive_the_same_public_result_without_mail(): void
    {
        Notification::fake();
        $inactive = User::factory()->create(['activo' => false]);
        foreach ([$inactive->email, 'missing@example.test'] as $email) {
            $this->post(route('password.email'), ['email' => $email])
                ->assertRedirectToRoute('password.code')
                ->assertSessionHas('aviso', PasswordRecoveryService::GENERIC);
            $this->get(route('password.code'))->assertOk()->assertSee('Verifica tu correo');
        }
        Notification::assertNothingSent();
        $this->assertSame(0, PasswordResetCode::whereNotNull('user_id')->count());
    }

    public function test_five_failed_attempts_revoke_a_code_without_flashing_it(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $code = $this->issue($user);
        $wrong = $code === 'A2A2A2' ? 'B3B3B3' : 'A2A2A2';
        for ($i = 0; $i < 5; $i++) {
            $this->verify($wrong)->assertRedirectToRoute('password.code')->assertSessionHasErrors('otp')->assertSessionMissing('_old_input.otp_parts');
        }
        $this->assertNotNull(PasswordResetCode::firstOrFail()->revoked_at);
        $this->verify($code)->assertRedirectToRoute('password.code')->assertSessionHasErrors('otp');
        $this->get(route('password.reset'))->assertRedirectToRoute('password.code');
    }

    public function test_expiry_is_not_extended_by_successful_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $code = $this->issue($user);
        $original = PasswordResetCode::firstOrFail()->expires_at->getTimestamp();
        $this->travel(7)->minutes();
        $this->verify($code)->assertRedirectToRoute('password.reset');
        $this->assertSame($original, PasswordResetCode::firstOrFail()->expires_at->getTimestamp());
        $this->travel(3)->minutes();
        $this->post(route('password.update'), ['password' => 'new password', 'password_confirmation' => 'new password'])->assertRedirectToRoute('password.code');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_resend_wait_and_revocation_of_previous_code(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->issue($user);
        $first = PasswordResetCode::firstOrFail();
        $this->post(route('password.resend'))->assertRedirectToRoute('password.code');
        $this->assertSame(1, PasswordResetCode::count());
        $this->travel(61)->seconds();
        $this->post(route('password.resend'))->assertRedirectToRoute('password.code');
        $this->assertNotNull($first->fresh()->revoked_at);
        $this->assertSame(2, PasswordResetCode::count());
        $this->assertCount(2, Notification::sent($user, PasswordRecoveryCodeNotification::class));
        $this->assertSame(600, PasswordResetCode::latest('id')->firstOrFail()->expires_at->getTimestamp() - now()->getTimestamp());
    }

    public function test_direct_access_to_reset_is_denied_without_verified_session(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->issue($user);
        $this->get(route('password.reset'))->assertRedirectToRoute('password.code');
        $this->post(route('password.update'), ['password' => 'new password', 'password_confirmation' => 'new password'])->assertRedirectToRoute('password.code');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_code_cannot_be_used_from_a_different_recovery_context(): void
    {
        Notification::fake();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $code = $this->issue($first);
        $secondCode = $this->issue($second);
        $candidate = $code === $secondCode ? ($secondCode === 'A2A2A2' ? 'B3B3B3' : 'A2A2A2') : $code;
        $this->verify($candidate)->assertRedirectToRoute('password.code')->assertSessionHasErrors('otp');
        $this->assertNull(PasswordResetCode::where('user_id', $first->id)->firstOrFail()->verified_at);
    }

    public function test_reset_rejects_deactivated_account_even_after_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->verify($this->issue($user))->assertRedirectToRoute('password.reset');
        $user->update(['activo' => false]);
        $this->post(route('password.update'), ['password' => 'new password', 'password_confirmation' => 'new password'])->assertRedirectToRoute('password.code');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_recovery_never_sends_otp_to_log_mailer(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirectToRoute('password.code');
        Notification::assertNothingSent();
        $this->assertDatabaseHas('password_recovery_events', ['event' => 'delivery_failed', 'user_id' => $user->id]);
    }
    public function test_account_has_no_more_than_three_emissions_per_window(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->issue($user);
        for ($i = 0; $i < 3; $i++) {
            $this->travel(61)->seconds();
            $this->post(route('password.resend'))->assertRedirectToRoute('password.code');
        }
        $this->assertCount(3, Notification::sent($user, PasswordRecoveryCodeNotification::class));
        $this->assertSame(3, PasswordResetCode::where('user_id', $user->id)->count());
    }

    public function test_ip_limit_uses_generic_response_for_new_accounts(): void
    {
        Notification::fake();
        $users = User::factory()->count(9)->create();
        foreach ($users as $user) {
            $this->post(route('password.email'), ['email' => $user->email])
                ->assertRedirectToRoute('password.code')
                ->assertSessionHas('aviso', PasswordRecoveryService::GENERIC);
        }
        Notification::assertNotSentTo($users->last(), PasswordRecoveryCodeNotification::class);
        $this->get(route('password.code'))->assertOk()->assertSee('Verifica tu correo');
        $this->assertSame(8, PasswordResetCode::whereNotNull('user_id')->count());
    }

    public function test_expired_code_cannot_be_verified(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $code = $this->issue($user);
        $this->travel(10)->minutes();
        $this->verify($code)->assertRedirectToRoute('password.code')->assertSessionHasErrors('otp');
        $this->assertNull(PasswordResetCode::firstOrFail()->verified_at);
    }

    public function test_service_rejects_reusing_the_same_authorization(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->verify($this->issue($user))->assertRedirectToRoute('password.reset');
        $row = PasswordResetCode::firstOrFail();
        $binding = session('recovery.binding');
        $service = app(PasswordRecoveryService::class);
        $this->assertTrue($service->reset($row, $binding, 'Nueva clave segura'));
        $this->assertFalse($service->reset($row, $binding, 'Otra clave segura'));
        $this->assertTrue(Hash::check('Nueva clave segura', $user->fresh()->password));
    }
}
