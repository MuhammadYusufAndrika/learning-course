<?php

namespace App\Modules\Analytics\Enums;

use App\Modules\Learning\Enums\ActivityType;

/** Asal XP (PRD 9.2). */
enum XpReason: string
{
    case LessonCompleted = 'lesson_completed';
    case ExerciseCompleted = 'exercise_completed';
    case AssessmentCompleted = 'assessment_completed';
    case ConversationCompleted = 'conversation_completed';
    case DailyGoal = 'daily_goal';
    /** Besarnya diatur di tiap achievement. */
    case Achievement = 'achievement';

    public function amount(): int
    {
        return match ($this) {
            self::AssessmentCompleted => 30,
            self::LessonCompleted, self::ConversationCompleted => 20,
            self::ExerciseCompleted, self::DailyGoal => 10,
            self::Achievement => 0,
        };
    }

    public static function for(ActivityType $type): ?self
    {
        return match ($type) {
            ActivityType::LessonCompleted => self::LessonCompleted,
            ActivityType::ExerciseSubmitted => self::ExerciseCompleted,
            ActivityType::AssessmentSubmitted => self::AssessmentCompleted,
            ActivityType::ConversationCompleted => self::ConversationCompleted,
            ActivityType::StudyTime, ActivityType::VocabularyReviewed => null,
        };
    }
}
