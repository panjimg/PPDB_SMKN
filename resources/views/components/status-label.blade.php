@props(['status'])
@php
    $labels = \App\Models\Registration::STATUSES;
    $tones = ['draft' => 'bg-gray-100 text-gray-800', 'submitted' => 'bg-blue-100 text-blue-900', 'revision' => 'bg-amber-100 text-amber-950', 'verified' => 'bg-green-100 text-green-900', 'accepted' => 'bg-green-100 text-green-900', 'rejected' => 'bg-red-100 text-school-error', 'reenrolled' => 'bg-blue-100 text-blue-900'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex min-h-8 items-center border border-current px-2.5 text-xs font-bold '.$tones[$status ?? 'draft']]) }}>
    {{ $labels[$status ?? 'draft'] ?? 'Belum ada status' }}
</span>
