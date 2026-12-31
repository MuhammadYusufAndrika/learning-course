<?php

namespace App\Modules\Assessment\Models;

use App\Modules\Assessment\Enums\ExerciseType;
use App\Modules\Learning\Enums\AccessTier;
use App\Modules\Learning\Enums\PublishStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property ExerciseType $type
 * @property bool $shuffle_questions
 * @property AccessTier $access_tier
 * @property PublishStatus $status
 */
#[Unguarded]
class Exercise extends Model
{
    use HasPublicId, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft', 'access_tier' => 'free', 'shuffle_questions' => true];

    /** @return HasMany<ExerciseQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(ExerciseQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<ExerciseAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => ExerciseType::class,
            'shuffle_questions' => 'boolean',
            'access_tier' => AccessTier::class,
            'status' => PublishStatus::class,
        ];
    }
}
