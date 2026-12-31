<?php

namespace App\Modules\Assessment\Models;

use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Support\QuestionSnapshot;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @phpstan-import-type Snapshot from QuestionSnapshot
 *
 * @property AttemptStatus $status
 * @property list<Snapshot> $question_snapshot
 * @property CarbonImmutable $deadline_at
 * @property int|null $score_percent
 * @property int|null $recommended_level_id
 * @property bool|null $passed
 * @property array<string, int>|null $level_scores
 * @property CarbonImmutable|null $submitted_at
 */
#[Unguarded]
class AssessmentAttempt extends Model
{
    use HasPublicId;

    /** Kelonggaran untuk jawaban yang terlambat di jaringan. */
    public const int GRACE_SECONDS = 10;

    /** @return BelongsTo<Assessment, $this> */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class)->withTrashed();
    }

    /** @return HasMany<AssessmentAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(AssessmentAnswer::class);
    }

    public function isPastDeadline(): bool
    {
        return now()->greaterThan($this->deadline_at->addSeconds(self::GRACE_SECONDS));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => AttemptStatus::class,
            'question_snapshot' => 'array',
            'deadline_at' => 'datetime',
            'passed' => 'boolean',
            'level_scores' => 'array',
            'submitted_at' => 'datetime',
        ];
    }
}
