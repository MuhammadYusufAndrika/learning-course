<?php

namespace App\Modules\Analytics\Services;

use App\Models\User;
use App\Modules\Analytics\Models\LearningStreak;
use App\Modules\Learning\Contracts\LearningHistory;
use Carbon\CarbonImmutable;

/** Riwayat streak, selalu diturunkan dari hari belajar yang tercatat. */
class StreakBook
{
    public function __construct(private readonly LearningHistory $history) {}

    public function longest(User $user): int
    {
        return (int) LearningStreak::where('user_id', $user->id)->max('length');
    }

    public function sync(User $user): void
    {
        $days = $this->history->studyDays($user);

        if ($days === [] || (int) LearningStreak::where('user_id', $user->id)->sum('length') === count($days)) {
            return;
        }

        $streaks = [];
        $start = $previous = null;

        foreach ($days as $day) {
            if ($start === null || $previous !== CarbonImmutable::parse($day)->subDay()->toDateString()) {
                $start = $day;
            }

            $streaks[$start] = ['user_id' => $user->id, 'started_on' => $start, 'last_active_on' => $day, 'length' => ($streaks[$start]['length'] ?? 0) + 1];
            $previous = $day;
        }

        // Dua rangkaian bisa menyatu jika siswa pindah zona waktu dan mengisi hari yang kosong.
        LearningStreak::where('user_id', $user->id)->whereNotIn('started_on', array_keys($streaks))->delete();
        LearningStreak::upsert(array_values($streaks), ['user_id', 'started_on'], ['last_active_on', 'length']);
    }
}
