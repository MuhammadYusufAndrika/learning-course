<?php

namespace App\Modules\Subscription\Enums;

/** Hak yang bisa berbeda antar paket. Nilainya diatur di Admin > Paket. */
enum Feature: string
{
    /** Lesson dan exercise dengan akses premium. */
    case PremiumLessons = 'lessons.premium';

    /** Jumlah attempt exercise per hari; null berarti tanpa batas. */
    case ExerciseDailyLimit = 'exercises.daily_limit';

    /** Assessment dengan akses premium. */
    case PremiumAssessments = 'assessments';

    /** Berapa percakapan terakhir yang bisa dibuka; null berarti semua. */
    case ConversationHistory = 'conversation.history';

    /** Berapa evaluasi lengkap per bulan; null berarti selalu. */
    case AdvancedEvaluations = 'conversation.advanced_evaluation';

    /** Analitik belajar lengkap; tanpa ini siswa melihat tujuh hari terakhir. */
    case FullAnalytics = 'analytics';

    /** Berupa angka, bukan ya atau tidak. */
    public function isLimit(): bool
    {
        return in_array($this, [self::ExerciseDailyLimit, self::ConversationHistory, self::AdvancedEvaluations], true);
    }

    public function none(): bool|int
    {
        return $this->isLimit() ? 0 : false;
    }
}
