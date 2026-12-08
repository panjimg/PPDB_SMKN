<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Services\EmailVerificationOtpService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VerifyEmailOtpController extends Controller
{
    public function store(Request $request, EmailVerificationOtpService $otpService): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(RouteServiceProvider::HOME);
        }

        $result = $otpService->verify($user, $validated['code']);

        if ($result !== 'verified') {
            $message = match ($result) {
                'too_many_attempts' => 'Terlalu banyak percobaan. Minta kode OTP baru untuk melanjutkan.',
                'expired' => 'Kode OTP sudah kedaluwarsa atau belum tersedia. Minta kode baru.',
                default => 'Kode OTP tidak cocok. Periksa kembali emailmu.',
            };

            throw ValidationException::withMessages(['code' => $message]);
        }

        event(new Verified($user));

        return redirect()->intended(RouteServiceProvider::HOME.'?verified=1');
    }
}
