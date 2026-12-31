<?php

namespace App\Modules\Assessment\Contracts;

use App\Models\User;
use App\Modules\Learning\Contracts\PracticeCatalog;
use Carbon\CarbonImmutable;

/**
 * Nilai latihan dan tes dalam satu rentang waktu.
 *
 * @phpstan-import-type AssessmentResult from PracticeCatalog
 *
 * @phpstan-type ExerciseScore array{id: string, title: string, percent: int, attempts: int}
 */
interface PracticeHistory
{
    /** @return list<array{type: string, percent: int, attempts: int}> rata-rata menurut jenis latihan, dari yang terendah */
    public function scoresByType(User $user, CarbonImmutable $since): array;

    /** @return list<ExerciseScore> rata-rata tiap latihan tata bahasa, dari yang terendah */
    public function grammarScores(User $user, CarbonImmutable $since): array;

    /** @return list<AssessmentResult> dari yang terbaru */
    public function assessments(User $user, CarbonImmutable $since): array;
}
