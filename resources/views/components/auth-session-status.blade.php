@props(['status'])

@if ($status)
    @php
        $message = match ($status) {
            'verification-code-sent' => 'Kode OTP baru sudah dikirim ke email.',
            'passwords.sent' => 'Tautan pengaturan ulang kata sandi sudah dikirim ke email.',
            'passwords.reset' => 'Kata sandi berhasil diperbarui.',
            default => $status,
        };
    @endphp
    <div {{ $attributes->merge(['class' => 'border border-green-800 bg-green-50 p-3 text-sm font-medium']) }} role="status">
        {{ $message }}
    </div>
@endif
