<?php

namespace App\Modules\Learning\Contracts;

use App\Models\User;

/**
 * XP dan achievement siswa. Diisi oleh modul Analytics, supaya Learning tidak bergantung pada modul itu.
 *
 * @phpstan-type AchievementRow array{id: string, name: string, description: string, icon: string, xp: int, current: int, target: int, earned_at: string|null}
 */
interface Rewards
{
    public function xp(User $user): int;

    /** @return array{xp: int, xp_today: int, xp_level: int, level_starts_at: int, next_level_at: int, longest_streak_days: int, achievements_earned: int} */
    public function summary(User $user): array;

    /** @return list<AchievementRow> yang sudah didapat lebih dulu */
    public function achievements(User $user): array;
}
