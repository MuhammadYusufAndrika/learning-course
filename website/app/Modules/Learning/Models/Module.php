<?php

namespace App\Modules\Learning\Models;

use App\Modules\Learning\Enums\PublishStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property list<string>|null $objectives
 * @property PublishStatus $status
 */
#[Unguarded]
class Module extends Model
{
    use HasPublicId, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft'];

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->chaperone('module')->orderBy('sort_order')->orderBy('id');
    }

    /** @param Builder<$this> $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), PublishStatus::Published)
            ->whereHas('course', fn (Builder $q) => $q->visible());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['objectives' => 'array', 'status' => PublishStatus::class];
    }
}
