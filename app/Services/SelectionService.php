<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Major;
use App\Models\Registration;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class SelectionService
{
    public function run(int $actorId): array
    {
        return DB::transaction(function () use ($actorId) {
            $registrations = Registration::with(['path', 'studentProfile'])
                ->where('status', 'verified')
                ->orderByDesc('score')
                ->orderBy('submitted_at')
                ->lockForUpdate()
                ->get();

            $scoreWeight = (float) (Setting::where('key', 'score_weight')->value('value') ?? 1);
            $pathWeight = (float) (Setting::where('key', 'path_weight')->value('value') ?? 0);
            $scores = [];
            foreach ($registrations as $registration) {
                $base = (float) ($registration->studentProfile?->average_score ?? 0);
                $pathScore = (float) ($registration->path?->weight ?? 0);
                $scores[$registration->id] = round(($base * $scoreWeight) + ($pathScore * $pathWeight), 2);
            }

            $registrations = $registrations->sort(function ($left, $right) use ($scores) {
                return ($scores[$right->id] <=> $scores[$left->id])
                    ?: ($left->submitted_at <=> $right->submitted_at);
            });
            $remaining = Major::where('is_active', true)->lockForUpdate()->pluck('quota', 'id')->all();
            $rankings = [];

            $assigned = [];
            foreach ([false, true] as $secondChoiceRound) {
                foreach ($registrations as $registration) {
                    if (isset($assigned[$registration->id])) {
                        continue;
                    }
                    $majorId = $secondChoiceRound ? $registration->second_major_id : $registration->first_major_id;
                    if ($majorId && ($remaining[$majorId] ?? 0) > 0) {
                        $assigned[$registration->id] = $majorId;
                        $remaining[$majorId]--;
                        $rankings[$majorId] = ($rankings[$majorId] ?? 0) + 1;
                    }
                }
            }

            foreach ($registrations as $registration) {
                $assignedMajor = $assigned[$registration->id] ?? null;
                $registration->status = $assignedMajor ? 'accepted' : 'rejected';
                $registration->assigned_major_id = $assignedMajor;
                $registration->score = $scores[$registration->id];
                $registration->ranking = $assignedMajor ? $rankings[$assignedMajor] : null;
                $registration->save();
            }

            ActivityLog::create([
                'user_id' => $actorId,
                'action' => 'selection_run',
                'details' => ['processed' => $registrations->count()],
            ]);
            Setting::updateOrCreate(['key' => 'selection_last_run'], ['value' => now()->toDateTimeString()]);

            return ['processed' => $registrations->count(), 'remaining' => $remaining];
        });
    }
}
