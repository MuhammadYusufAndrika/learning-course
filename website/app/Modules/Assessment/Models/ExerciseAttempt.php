<?php

namespace App\Modules\Assessment\Models;

use App\Models\User;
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
 * @property float|string|null $score
 * @property float|string|null $max_score
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $submitted_at
 */
#[Unguarded]
class ExerciseAttempt extends Model
{
    use HasPublicId;

    /** @return BelongsTo<Exercise, $this> */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<ExerciseAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(ExerciseAnswer::class);
    }

    /** Null jika semua jawabannya masih menunggu penilaian. */
    public function percent(): ?int
    {
        return (float) $this->max_score > 0 ? (int) round((float) $this->score / (float) $this->max_score * 100) : null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => AttemptStatus::class,
            'question_snapshot' => 'array',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }
}
