<?php

namespace Tests\Feature\Auth;

use App\Models\EmailVerificationOtp;
use App\Models\User;
use App\Notifications\EmailVerificationOtpNotification;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertOk()
            ->assertSee('Kode OTP')
            ->assertSee('autocomplete="one-time-code"', false);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        Event::fake();
        $this->createOtp($user, '123456');
        $response = $this->actingAs($user)->post(route('verification.verify'), ['code' => '123456']);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertDatabaseMissing('email_verification_otps', ['user_id' => $user->id]);
        $response->assertRedirect(RouteServiceProvider::HOME.'?verified=1');
    }

    public function test_invalid_code_increments_attempt_count_without_verifying_email(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);
        $otp = $this->createOtp($user, '123456');

        $this->actingAs($user)->post(route('verification.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertSame(1, $otp->fresh()->attempts);
    }

    public function test_expired_code_is_rejected_and_deleted(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $otp = $this->createOtp($user, '123456', now()->subMinute());

        $this->actingAs($user)->post(route('verification.verify'), ['code' => '123456'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertDatabaseMissing('email_verification_otps', ['id' => $otp->id]);
    }

    public function test_code_is_rejected_after_maximum_attempts(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $otp = $this->createOtp($user, '123456');
        $otp->update(['attempts' => 5]);

        $this->actingAs($user)->post(route('verification.verify'), ['code' => '123456'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertSame(5, $otp->fresh()->attempts);
    }

    public function test_verification_code_can_be_resent(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($user)->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-code-sent');

        Notification::assertSentTo($user, EmailVerificationOtpNotification::class);
        $this->assertDatabaseHas('email_verification_otps', [
            'user_id' => $user->id,
            'email' => $user->email,
            'attempts' => 0,
        ]);
    }

    private function createOtp(User $user, string $code, $expiresAt = null): EmailVerificationOtp
    {
        return EmailVerificationOtp::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'code_hash' => Hash::make($code),
            'expires_at' => $expiresAt ?? now()->addMinutes(10),
            'sent_at' => now(),
            'attempts' => 0,
        ]);
    }
}
