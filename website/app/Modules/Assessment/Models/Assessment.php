<?php

namespace App\Modules\Assessment\Models;

use App\Modules\Assessment\Enums\AssessmentType;
use App\Modules\Learning\Enums\AccessTier;
use App\Modules\Learning\Enums\PublishStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property AssessmentType $type
 * @property AccessTier $access_tier
 * @property PublishStatus $status
 */
#[Unguarded]
class Assessment extends Model
{
    use HasPublicId, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft', 'access_tier' => 'free', 'passing_score' => 60];

    /** @return HasMany<AssessmentQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class)->orderBy('cefr_level_id')->orderBy('id');
    }

    /** @return HasMany<AssessmentAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(AssessmentAttempt::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => AssessmentType::class, 'access_tier' => AccessTier::class, 'status' => PublishStatus::class];
    }
}
