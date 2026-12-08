@props(['status'])
@php
    $labels = array_merge(\App\Models\Registration::STATUSES, \App\Models\Registration::SELECTION_STATUSES);
    $tones = ['draft' => 'bg-gray-100 text-gray-800', 'submitted' => 'bg-blue-100 text-blue-900', 'revision' => 'bg-amber-100 text-amber-950', 'verified' => 'bg-green-100 text-green-900', 'accepted' => 'bg-green-100 text-green-900', 'rejected' => 'bg-red-100 text-school-error', 'waitlisted' => 'bg-amber-100 text-amber-950', 'pending' => 'bg-blue-100 text-blue-900', 'reenrolled' => 'bg-blue-100 text-blue-900'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex min-h-8 items-center border border-current px-2.5 text-xs font-bold '.$tones[$status ?? 'draft']]) }}>
    {{ $labels[$status ?? 'draft'] ?? 'Belum ada status' }}
</span>
