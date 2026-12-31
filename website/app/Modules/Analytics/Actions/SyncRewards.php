<?php

namespace App\Modules\Analytics\Actions;

use App\Models\User;
use App\Modules\Analytics\Enums\XpReason;
use App\Modules\Analytics\Events\AchievementEarned;
use App\Modules\Analytics\Models\Achievement;
use App\Modules\Analytics\Services\AchievementBook;
use App\Modules\Analytics\Services\StreakBook;
use App\Modules\Analytics\Services\XpLedger;
use App\Modules\Learning\Contracts\LearningHistory;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Events\ActivityRecorded;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Memberi XP, streak, dan achievement dari riwayat belajar. Aman diulang: hadiah yang sama tidak diberikan dua kali. */
class SyncRewards
{
    /** Hari yang diperiksa ulang tiap ada kegiatan, supaya hadiah yang sempat gagal dicatat menyusul sendiri. */
    private const int RECENT_DAYS = 2;

    public function __construct(
        private readonly LearningHistory $history,
        private readonly XpLedger $ledger,
        private readonly StreakBook $streaks,
        private readonly AchievementBook $achievements,
    ) {}

    public function after(ActivityRecorded $event): void
    {
        $user = User::find($event->userId);

        if ($user === null || ($event->type === ActivityType::StudyTime && ! $this->goalJustReached($user, $event->localDate))) {
            return;
        }

        $this->sync($user, CarbonImmutable::parse($event->localDate)->subDays(self::RECENT_DAYS)->toDateString(), true);
    }

    /** Menghitung seluruh riwayat, tanpa mengirim pemberitahuan. */
    public function everyone(): void
    {
        User::query()->eachById(fn (User $user) => $this->sync($user, null, false));
    }

    private function sync(User $user, ?string $since, bool $announces): void
    {
        DB::transaction(function () use ($user, $since, $announces): void {
            $this->ledger->lock($user);
            $this->ledger->add($user, $this->earned($user, $since));
            $this->streaks->sync($user);
            $achievements = $this->achievements->award($user);
            $this->ledger->add($user, array_map(fn (Achievement $row) => [
                'reason' => XpReason::Achievement, 'source_type' => 'achievement', 'source_id' => $row->id,
                'amount' => $row->xp_reward, 'at' => CarbonImmutable::now(),
            ], $achievements));

            foreach ($announces ? $achievements : [] as $row) {
                AchievementEarned::dispatch($user->id, $row->name, $row->description, $row->xp_reward);
            }
        });
    }

    /** @return list<array{reason: XpReason, source_type: string, source_id: int, amount: int, at: CarbonImmutable}> */
    private function earned(User $user, ?string $since): array
    {
        $rewards = [];

        foreach ($this->history->finished($user, $since) as $activity) {
            if ($reason = XpReason::for($activity['type'])) {
                $rewards[] = [
                    'reason' => $reason, 'source_type' => $activity['subject_type'], 'source_id' => $activity['subject_id'],
                    'amount' => $reason->amount(), 'at' => $activity['at'],
                ];
            }
        }

        foreach ($this->history->secondsByDay($user, $since) as $date => $seconds) {
            // Target lama tidak tersimpan, jadi hari yang sudah lewat memakai target sekarang.
            if ($seconds >= $this->history->dailyGoalSeconds($user)) {
                $rewards[] = [
                    'reason' => XpReason::DailyGoal, 'source_type' => 'day', 'source_id' => self::dayId($date),
                    'amount' => XpReason::DailyGoal->amount(),
                    'at' => CarbonImmutable::now()->min(CarbonImmutable::parse($date, $user->timezone)->setTime(23, 59, 59))->utc(),
                ];
            }
        }

        return $rewards;
    }

    /** Laporan waktu belajar datang tiap menit, jadi sisanya hanya dikerjakan saat target hari itu baru tercapai. */
    private function goalJustReached(User $user, string $date): bool
    {
        return ($this->history->secondsByDay($user, $date)[$date] ?? 0) >= $this->history->dailyGoalSeconds($user)
            && ! $this->ledger->has($user, XpReason::DailyGoal, 'day', self::dayId($date));
    }

    private static function dayId(string $date): int
    {
        return (int) str_replace('-', '', $date);
    }
}
