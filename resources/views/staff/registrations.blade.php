@extends('layouts.site')
@section('title', 'Daftar Pendaftar')
@section('content')
<section class="wrap py-9">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b-2 border-ink pb-5"><div><p class="eyebrow">Verifikasi dan pencarian</p><h1 class="display mt-2 text-4xl">Daftar pendaftar</h1></div><a class="btn-secondary" href="{{ route('staff.export', request()->query()) }}">Ekspor hasil filter</a></div>
    <form method="GET" class="mt-5 grid gap-3 border-b border-school-line pb-5 sm:grid-cols-2 lg:grid-cols-6">
        <div><label for="q" class="mb-1 block text-xs font-semibold">Cari nama, nomor, NISN</label><input id="q" name="q" value="{{ request('q') }}" class="field"></div>
        <div><label for="status" class="mb-1 block text-xs font-semibold">Status</label><select id="status" name="status" class="field"><option value="">Semua status</option>@foreach($statuses as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="re_registration_status" class="mb-1 block text-xs font-semibold">Status daftar ulang</label><select id="re_registration_status" name="re_registration_status" class="field"><option value="">Semua status</option>@foreach($reRegistrationStatuses as $key => $label)<option value="{{ $key }}" @selected(request('re_registration_status') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="major" class="mb-1 block text-xs font-semibold">Jurusan</label><select id="major" name="major" class="field"><option value="">Semua jurusan</option>@foreach($majors as $major)<option value="{{ $major->id }}" @selected(request('major') == $major->id)>{{ $major->code }}</option>@endforeach</select></div>
        <div><label for="path" class="mb-1 block text-xs font-semibold">Jalur</label><select id="path" name="path" class="field"><option value="">Semua jalur</option>@foreach($paths as $path)<option value="{{ $path->id }}" @selected(request('path') == $path->id)>{{ $path->name }}</option>@endforeach</select></div>
        <button class="btn-primary self-end" type="submit">Terapkan filter</button>
    </form>
    @if(session('status'))<p class="mt-4 border border-green-800 bg-green-50 p-3 text-sm" role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<div class="mt-4 border border-school-error bg-red-50 p-3 text-sm" role="alert">{{ $errors->first() }}</div>@endif
    <form action="{{ route('staff.registrations.selection.bulk') }}" method="POST" class="mt-5">
        @csrf
        <div class="grid gap-3 border border-school-line bg-white p-4 sm:grid-cols-[1fr_1fr_2fr_auto]">
            <div><label for="bulk_selection_status" class="mb-1 block text-xs font-semibold">Status hasil untuk yang dipilih</label><select id="bulk_selection_status" name="selection_status" class="field" required>@foreach(\App\Models\Registration::SELECTION_STATUSES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label for="bulk_selection_note" class="mb-1 block text-xs font-semibold">Catatan panitia (opsional)</label><input id="bulk_selection_note" name="selection_note" maxlength="2000" class="field" placeholder="Catatan yang sama diterapkan ke semua pendaftar"></div>
            <button class="btn-primary self-end" type="submit" onclick="return confirm('Terapkan status kepada semua pendaftar yang dicentang?')">Terapkan massal</button>
        </div>
        <div class="mt-5 overflow-x-auto bg-white">
            <table class="w-full min-w-[950px] text-left text-sm">
            <thead class="border-b-2 border-ink bg-[#EEECE7]"><tr><th class="p-3">Pilih</th><th class="p-3"><a href="{{ route('staff.registrations', array_merge(request()->query(), ['sort' => 'number', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])) }}">Nomor ↕</a></th><th class="p-3"><a href="{{ route('staff.registrations', array_merge(request()->query(), ['sort' => 'name', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])) }}">Nama / NISN ↕</a></th><th class="p-3">Jalur</th><th class="p-3">Pilihan 1</th><th class="p-3">Pilihan 2</th><th class="p-3"><a href="{{ route('staff.registrations', array_merge(request()->query(), ['sort' => 'score', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])) }}">Skor / peringkat ↕</a></th><th class="p-3"><a href="{{ route('staff.registrations', array_merge(request()->query(), ['sort' => 'status', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])) }}">Verifikasi ↕</a></th><th class="p-3">Hasil seleksi</th><th class="p-3">Daftar ulang</th><th class="p-3">Tindakan</th></tr></thead>
            <tbody class="divide-y divide-school-line">
                @forelse($registrations as $registration)
                    <tr class="hover:bg-[#F4F3EF]"><td class="p-3">@if($registration->status === 'verified')<input type="checkbox" name="registration_ids[]" value="{{ $registration->id }}" aria-label="Pilih {{ $registration->user->name }}">@else<span class="text-school-muted">—</span>@endif</td><td class="p-3 font-mono">{{ $registration->number ?? 'Draft' }}</td><td class="p-3"><span class="font-semibold">{{ $registration->user->name }}</span><br><span class="text-xs text-school-muted">{{ $registration->user->nisn }}</span></td><td class="p-3">{{ $registration->path?->name ?? '—' }}</td><td class="p-3">{{ $registration->firstMajor?->code ?? '—' }}</td><td class="p-3">{{ $registration->secondMajor?->code ?? '—' }}</td><td class="p-3 tabular-nums">{{ $registration->score ?? '—' }}<br><span class="text-xs text-school-muted">{{ $registration->ranking ? 'Peringkat '.$registration->ranking : '—' }}</span></td><td class="p-3"><x-status-label :status="$registration->status" /></td><td class="p-3">@if($registration->selection_status)<x-status-label :status="$registration->selection_status" />@else<span class="text-school-muted">Belum diputuskan</span>@endif</td><td class="p-3">@if($registration->selection_status === 'accepted')<span class="inline-flex border border-school-line px-2 py-1 text-xs font-semibold">{{ \App\Models\Registration::RE_REGISTRATION_STATUSES[$registration->re_registration_status ?? 'pending'] }}</span>@else<span class="text-school-muted">—</span>@endif</td><td class="p-3"><a class="font-semibold text-school-blue underline" href="{{ route('staff.registrations.show', $registration) }}">Periksa</a></td></tr>
                @empty<tr><td colspan="11" class="p-8 text-center text-school-muted">Tidak ada pendaftar yang cocok dengan filter ini.</td></tr>@endforelse
            </tbody>
        </table>
        </div>
    </form>
    <div class="mt-5">{{ $registrations->links() }}</div>
</section>
@endsection
