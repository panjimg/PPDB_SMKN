<?php

namespace App\Exports;

use App\Models\Registration;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ApplicantsExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private readonly ?string $status = null)
    {
    }

    public function query()
    {
        return Registration::query()
            ->with(['user', 'path', 'firstMajor', 'secondMajor', 'assignedMajor'])
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->orderBy('id');
    }

    public function headings(): array
    {
        return ['Nomor pendaftaran', 'Nama', 'NISN', 'Nomor HP', 'Jalur', 'Pilihan 1', 'Pilihan 2', 'Diterima di', 'Skor', 'Status'];
    }

    public function map($registration): array
    {
        return [
            $registration->number,
            $registration->user->name,
            $registration->user->nisn,
            $registration->user->phone,
            $registration->path?->name,
            $registration->firstMajor?->name,
            $registration->secondMajor?->name,
            $registration->assignedMajor?->name,
            $registration->score,
            Registration::STATUSES[$registration->status] ?? $registration->status,
        ];
    }
}
