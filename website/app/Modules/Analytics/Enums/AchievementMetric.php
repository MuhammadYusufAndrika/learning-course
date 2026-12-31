<?php

namespace App\Modules\Analytics\Enums;

/** Yang dihitung untuk satu achievement. */
enum AchievementMetric: string
{
    case Lessons = 'lessons_completed';
    case GrammarLessons = 'grammar_lessons_completed';
    case Exercises = 'exercises_completed';
    case Assessments = 'assessments_passed';
    case Conversations = 'conversations_completed';
    case WordsMastered = 'words_mastered';
    case StreakDays = 'streak_days';
    /** Semua lesson terbit di satu level CEFR. Targetnya mengikuti jumlah lesson. */
    case LevelCompleted = 'level_completed';

    public function label(): string
    {
        return match ($this) {
            self::Lessons => 'Lessons finished',
            self::GrammarLessons => 'Grammar lessons finished',
            self::Exercises => 'Exercises finished',
            self::Assessments => 'Tests passed',
            self::Conversations => 'Conversations of at least one minute',
            self::WordsMastered => 'Words you know well',
            self::StreakDays => 'Days in a row',
            self::LevelCompleted => 'All lessons of one level',
        };
    }
}
