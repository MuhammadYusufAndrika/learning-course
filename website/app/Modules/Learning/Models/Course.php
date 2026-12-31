<?php

namespace App\Modules\Learning\Models;

use App\Models\MediaFile;
use App\Modules\Learning\Enums\AccessTier;
use App\Modules\Learning\Enums\PublishStatus;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property list<string>|null $objectives
 * @property PublishStatus $status
 * @property AccessTier $access_tier
 * @property CarbonImmutable|null $published_at
 */
#[Unguarded]
class Course extends Model
{
    use HasPublicId, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft', 'access_tier' => 'free'];

    /** @return BelongsTo<CefrLevel, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(CefrLevel::class, 'cefr_level_id');
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function thumbnail(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'thumbnail_media_id');
    }

    /** @return HasMany<Module, $this> */
    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->chaperone('course')->orderBy('sort_order')->orderBy('id');
    }

    /** @param Builder<$this> $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), PublishStatus::Published)
            ->whereHas('level', fn (Builder $q) => $q->where('is_active', true));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'objectives' => 'array',
            'status' => PublishStatus::class,
            'access_tier' => AccessTier::class,
            'published_at' => 'datetime',
        ];
    }
}
