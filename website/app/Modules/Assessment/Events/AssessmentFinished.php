<?php

namespace App\Modules\Assessment\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Satu tes selesai dinilai. */
final readonly class AssessmentFinished implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  bool|null  $isPassed  null untuk Placement Test, yang menghasilkan level
     * @param  bool  $isLate  dinilai setelah waktunya habis, jadi siswa mungkin sudah tidak membuka halamannya
     */
    public function __construct(
        public int $userId,
        public string $attemptId,
        public string $title,
        public int $percent,
        public ?bool $isPassed,
        public ?string $recommendedLevel,
        public bool $isLate,
    ) {}
}
