<?php

namespace App\Services;

use App\Models\ActivityLog;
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
            foreach ($registrations->values() as $index => $registration) {
                $registration->score = $scores[$registration->id];
                $registration->ranking = $index + 1;
                $registration->save();
            }

            ActivityLog::create([
                'user_id' => $actorId,
                'action' => 'selection_recommendations_calculated',
                'details' => ['processed' => $registrations->count()],
            ]);

            return ['processed' => $registrations->count()];
        });
    }
}
