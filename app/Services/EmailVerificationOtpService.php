<?php

namespace App\Services;

use App\Models\EmailVerificationOtp;
use App\Models\User;
use App\Notifications\EmailVerificationOtpNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmailVerificationOtpService
{
    private const EXPIRES_IN_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    public function send(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailVerificationOtp::updateOrCreate(
            ['user_id' => $user->id],
            [
                'email' => $user->email,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::EXPIRES_IN_MINUTES),
                'sent_at' => now(),
                'attempts' => 0,
            ]
        );

        $user->notify(new EmailVerificationOtpNotification($code));
    }

    public function verify(User $user, string $code): string
    {
        return DB::transaction(function () use ($user, $code): string {
            $otp = EmailVerificationOtp::where('user_id', $user->id)->lockForUpdate()->first();

            if (! $otp || $otp->email !== $user->email || $otp->expires_at->isPast()) {
                if ($otp && $otp->expires_at->isPast()) {
                    $otp->delete();
                }

                return 'expired';
            }

            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                return 'too_many_attempts';
            }

            $otp->increment('attempts');

            if (! Hash::check($code, $otp->code_hash)) {
                return 'invalid';
            }

            $otp->delete();
            $user->markEmailAsVerified();

            return 'verified';
        });
    }
}
