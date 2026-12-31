<?php

namespace App\Modules\Learning\Enums;

enum ActivityType: string
{
    case StudyTime = 'study_time';
    case LessonCompleted = 'lesson_completed';
    case ExerciseSubmitted = 'exercise_submitted';
    case AssessmentSubmitted = 'assessment_submitted';
    case VocabularyReviewed = 'vocabulary_reviewed';

    /** Percakapan AI minimal 1 menit. */
    case ConversationCompleted = 'conversation_completed';

    /**
     * Yang dihitung sebagai hari belajar untuk streak.
     *
     * @return list<self>
     */
    public static function qualifying(): array
    {
        return [self::LessonCompleted, self::ExerciseSubmitted, self::AssessmentSubmitted, self::ConversationCompleted];
    }
}
