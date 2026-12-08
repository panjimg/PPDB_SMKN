@extends('layouts.site')
@section('title', 'Daftar Pendaftar')
@section('content')
<section class="wrap py-9">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b-2 border-ink pb-5"><div><p class="eyebrow">Verifikasi dan pencarian</p><h1 class="display mt-2 text-4xl">Daftar pendaftar</h1></div><a class="btn-secondary" href="{{ route('staff.export', request()->query()) }}">Ekspor hasil filter</a></div>
    <form method="GET" class="mt-5 grid gap-3 border-b border-school-line pb-5 sm:grid-cols-2 lg:grid-cols-5">
        <div><label for="q" class="mb-1 block text-xs font-semibold">Cari nama, nomor, NISN</label><input id="q" name="q" value="{{ request('q') }}" class="field"></div>
        <div><label for="status" class="mb-1 block text-xs font-semibold">Status</label><select id="status" name="status" class="field"><option value="">Semua status</option>@foreach($statuses as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="major" class="mb-1 block text-xs font-semibold">Jurusan</label><select id="major" name="major" class="field"><option value="">Semua jurusan</option>@foreach($majors as $major)<option value="{{ $major->id }}" @selected(request('major') == $major->id)>{{ $major->code }}</option>@endforeach</select></div>
        <div><label for="path" class="mb-1 block text-xs font-semibold">Jalur</label><select id="path" name="path" class="field"><option value="">Semua jalur</option>@foreach($paths as $path)<option value="{{ $path->id }}" @selected(request('path') == $path->id)>{{ $path->name }}</option>@endforeach</select></div>
        <button class="btn-primary self-end" type="submit">Terapkan filter</button>
    </form>
    <div class="mt-5 overflow-x-auto bg-white">
        <table class="w-full min-w-[850px] text-left text-sm">
            <thead class="border-b-2 border-ink bg-[#EEECE7]"><tr><th class="p-3"><a href="{{ route('staff.registrations', array_merge(request()->query(), ['sort' => 'number', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])) }}">Nomor ↕</a></th><th class="p-3"><a href="{{ route('staff.registrations', array_merge(request()->query(), ['sort' => 'name', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])) }}">Nama / NISN ↕</a></th><th class="p-3">Jalur</th><th class="p-3">Pilihan 1</th><th class="p-3">Pilihan 2</th><th class="p-3"><a href="{{ route('staff.registrations', array_merge(request()->query(), ['sort' => 'score', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])) }}">Skor ↕</a></th><th class="p-3"><a href="{{ route('staff.registrations', array_merge(request()->query(), ['sort' => 'status', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])) }}">Status ↕</a></th><th class="p-3">Tindakan</th></tr></thead>
            <tbody class="divide-y divide-school-line">
                @forelse($registrations as $registration)
                    <tr class="hover:bg-[#F4F3EF]"><td class="p-3 font-mono">{{ $registration->number ?? 'Draft' }}</td><td class="p-3"><span class="font-semibold">{{ $registration->user->name }}</span><br><span class="text-xs text-school-muted">{{ $registration->user->nisn }}</span></td><td class="p-3">{{ $registration->path?->name ?? '—' }}</td><td class="p-3">{{ $registration->firstMajor?->code ?? '—' }}</td><td class="p-3">{{ $registration->secondMajor?->code ?? '—' }}</td><td class="p-3 tabular-nums">{{ $registration->score ?? '—' }}</td><td class="p-3"><x-status-label :status="$registration->status" /></td><td class="p-3"><a class="font-semibold text-school-blue underline" href="{{ route('staff.registrations.show', $registration) }}">Periksa</a></td></tr>
                @empty<tr><td colspan="8" class="p-8 text-center text-school-muted">Tidak ada pendaftar yang cocok dengan filter ini.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $registrations->links() }}</div>
</section>
@endsection
