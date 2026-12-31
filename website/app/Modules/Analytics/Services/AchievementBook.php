<?php

namespace App\Modules\Analytics\Services;

use App\Models\User;
use App\Modules\Analytics\Enums\AchievementMetric;
use App\Modules\Analytics\Models\Achievement;
use App\Modules\Analytics\Models\UserAchievement;
use App\Modules\Learning\Contracts\LearningHistory;
use App\Modules\Learning\Contracts\PracticeCatalog;
use App\Modules\Learning\Contracts\Rewards;
use Illuminate\Database\Eloquent\Collection;

/** @phpstan-import-type AchievementRow from Rewards */
class AchievementBook
{
    public function __construct(
        private readonly LearningHistory $history,
        private readonly PracticeCatalog $practice,
        private readonly StreakBook $streaks,
    ) {}

    public function earnedCount(User $user): int
    {
        return UserAchievement::where('user_id', $user->id)->count();
    }

    /** @return list<Achievement> yang syaratnya baru terpenuhi; langsung dicatat sebagai milik siswa */
    public function award(User $user): array
    {
        $open = $this->active()->whereNotIn('id', $this->earned($user));

        if ($open->isEmpty()) {
            return [];
        }

        $facts = $this->facts($user);
        $new = array_values($open->filter(function (Achievement $row) use ($facts): bool {
            [$current, $target] = self::progress($row, $facts);

            return $target > 0 && $current >= $target;
        })->all());

        foreach ($new as $achievement) {
            UserAchievement::create(['user_id' => $user->id, 'achievement_id' => $achievement->id, 'earned_at' => now()]);
        }

        return $new;
    }

    /** @return list<AchievementRow> */
    public function of(User $user): array
    {
        $earned = UserAchievement::where('user_id', $user->id)->get()->keyBy('achievement_id');
        $facts = $this->facts($user);
        $rows = [];

        // Yang sudah didapat tetap tampil walau admin menghentikannya.
        foreach (Achievement::orderBy('sort_order')->orderBy('id')->get() as $achievement) {
            $mine = $earned->get($achievement->id);
            [$current, $target] = self::progress($achievement, $facts);

            if ($mine === null && (! $achievement->is_active || $target === 0)) {
                continue;
            }

            $rows[] = [
                'id' => $achievement->public_id,
                'name' => $achievement->name,
                'description' => $achievement->description,
                'icon' => $achievement->icon->value,
                'xp' => $achievement->xp_reward,
                'current' => $mine === null ? min($current, $target) : $target,
                'target' => $target,
                'earned_at' => $mine?->earned_at->toIso8601ZuluString(),
            ];
        }

        usort($rows, fn (array $a, array $b) => [$a['earned_at'] === null, $b['earned_at']] <=> [$b['earned_at'] === null, $a['earned_at']]);

        return $rows;
    }

    /** @return Collection<int, Achievement> */
    private function active(): Collection
    {
        return Achievement::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    /** @return list<int> */
    private function earned(User $user): array
    {
        return array_values(UserAchievement::where('user_id', $user->id)->pluck('achievement_id')->all());
    }

    /** @return array{counts: array<string, int>, levels: array<string, array{completed: int, total: int}>} */
    private function facts(User $user): array
    {
        $practice = $this->practice->stats($user);

        return [
            'counts' => [
                ...$this->history->milestones($user),
                'exercises_completed' => $practice['exercises_completed'],
                'assessments_passed' => $practice['assessments_passed'],
                'streak_days' => $this->streaks->longest($user),
            ],
            'levels' => $this->history->levelProgress($user),
        ];
    }

    /**
     * @param  array{counts: array<string, int>, levels: array<string, array{completed: int, total: int}>}  $facts
     * @return array{int, int} yang sudah tercapai dan targetnya
     */
    private static function progress(Achievement $achievement, array $facts): array
    {
        if ($achievement->metric === AchievementMetric::LevelCompleted) {
            $level = $facts['levels'][$achievement->level ?? ''] ?? ['completed' => 0, 'total' => 0];

            return [$level['completed'], $level['total']];
        }

        return [$facts['counts'][$achievement->metric->value], (int) $achievement->target];
    }
}
