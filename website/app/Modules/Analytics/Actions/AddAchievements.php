<?php

namespace App\Modules\Analytics\Actions;

use App\Modules\Analytics\Enums\AchievementIcon as Icon;
use App\Modules\Analytics\Enums\AchievementMetric as Metric;
use App\Modules\Analytics\Models\Achievement;

/** Achievement bawaan. Yang sudah ada tidak ditimpa, karena admin boleh mengubahnya. */
class AddAchievements
{
    public function handle(): void
    {
        $rows = [
            ['first_lesson', 'Lesson Pertama', 'Selesaikan satu lesson.', Icon::Book, Metric::Lessons, 1, null, 20],
            ['first_conversation', 'Percakapan Pertama', 'Bicara dengan tutor AI selama satu menit.', Icon::Speech, Metric::Conversations, 1, null, 20],
            ['streak_7', 'Tujuh Hari Beruntun', 'Belajar tujuh hari berturut-turut.', Icon::Flame, Metric::StreakDays, 7, null, 50],
            ['streak_30', 'Tiga Puluh Hari Beruntun', 'Belajar tiga puluh hari berturut-turut.', Icon::Flame, Metric::StreakDays, 30, null, 200],
            ['grammar_beginner', 'Pemula Tata Bahasa', 'Selesaikan lima lesson tata bahasa.', Icon::Grammar, Metric::GrammarLessons, 5, null, 50],
            ['vocabulary_master', 'Ahli Kosakata', 'Kuasai 50 kata lewat kartu review.', Icon::Words, Metric::WordsMastered, 50, null, 100],
            ['first_test', 'Lulus Tes', 'Lulus satu tes.', Icon::Check, Metric::Assessments, 1, null, 50],
            ['a1_completed', 'Tamat A1', 'Selesaikan semua lesson level A1.', Icon::Graduation, Metric::LevelCompleted, null, 'A1', 200],
        ];

        foreach ($rows as $order => [$code, $name, $description, $icon, $metric, $target, $level, $xp]) {
            Achievement::firstOrCreate(['code' => $code], [
                'name' => $name, 'description' => $description, 'icon' => $icon, 'metric' => $metric,
                'target' => $target, 'level' => $level, 'xp_reward' => $xp, 'sort_order' => $order,
            ]);
        }
    }
}
