<?php

namespace App\Modules\Learning\Actions;

use App\Models\User;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Events\ActivityRecorded;
use App\Modules\Learning\Models\LearningActivity;
use Carbon\CarbonImmutable;

class RecordActivity
{
    /** Satu kegiatan pada materi yang sama dicatat paling banyak sekali sehari. */
    public function handle(User $user, ActivityType $type, ?string $subjectType = null, ?int $subjectId = null, int $seconds = 0): void
    {
        $activity = LearningActivity::firstOrNew([
            'user_id' => $user->id,
            'type' => $type,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            // Tanggal menurut zona waktu pengguna saat ini, supaya riwayat tidak berubah jika ia pindah zona.
            'local_date' => CarbonImmutable::now($user->timezone)->toDateString(),
        ]);

        $activity->occurred_at = CarbonImmutable::now();
        $activity->seconds = (int) $activity->seconds + $seconds;
        $activity->save();

        ActivityRecorded::dispatch($user->id, $type, $activity->local_date);
    }
}
