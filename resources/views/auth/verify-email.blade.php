<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Masukkan kode OTP 6 angka yang kami kirim ke <strong>{{ auth()->user()->email }}</strong>. Kode berlaku selama 10 menit.
    </div>

    @if (session('status') == 'verification-code-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            Kode OTP baru sudah dikirim ke alamat email pendaftaran.
        </div>
    @endif

    <form method="POST" action="{{ route('verification.verify') }}" class="space-y-4">
        @csrf

        <div>
            <label for="code" class="block text-sm font-medium text-gray-700">Kode OTP</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" aria-describedby="code-hint">
            <p id="code-hint" class="mt-1 text-xs text-gray-600">Periksa juga folder spam jika email belum terlihat.</p>
            @error('code')
                <p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <x-primary-button>Verifikasi email</x-primary-button>
    </form>

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    Kirim ulang kode OTP
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
