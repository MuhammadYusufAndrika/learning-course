<?php

namespace App\Modules\Analytics\Services;

use App\Models\User;
use App\Modules\Analytics\Models\UserXp;
use App\Modules\Analytics\Models\XpTransaction;
use App\Modules\Analytics\Support\XpLevel;
use App\Modules\Learning\Contracts\Rewards;
use Carbon\CarbonImmutable;

class RewardsReader implements Rewards
{
    public function __construct(private readonly AchievementBook $achievements, private readonly StreakBook $streaks) {}

    public function xp(User $user): int
    {
        return (int) UserXp::where('user_id', $user->id)->value('total_xp');
    }

    public function summary(User $user): array
    {
        $level = XpLevel::of($xp = $this->xp($user));

        return [
            'xp' => $xp,
            'xp_today' => (int) XpTransaction::where('user_id', $user->id)
                ->where('created_at', '>=', CarbonImmutable::now($user->timezone)->startOfDay()->utc())->sum('amount'),
            'xp_level' => $level->level,
            'level_starts_at' => $level->startsAt,
            'next_level_at' => $level->endsAt,
            'longest_streak_days' => $this->streaks->longest($user),
            'achievements_earned' => $this->achievements->earnedCount($user),
        ];
    }

    public function achievements(User $user): array
    {
        return $this->achievements->of($user);
    }
}
