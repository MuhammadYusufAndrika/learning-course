<?php

namespace App\Modules\Learning\Models;

use App\Modules\Learning\Enums\PublishStatus;
use App\Support\HasPublicId;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @phpstan-import-type Block from RichText
 *
 * @property list<Block> $explanation
 * @property PublishStatus $status
 */
#[Unguarded]
class GrammarTopic extends Model
{
    use HasPublicId, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft'];

    /** @return BelongsTo<CefrLevel, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(CefrLevel::class, 'cefr_level_id');
    }

    /** @return HasMany<GrammarExample, $this> */
    public function examples(): HasMany
    {
        return $this->hasMany(GrammarExample::class)->orderBy('sort_order')->orderBy('id');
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
        return ['explanation' => 'array', 'status' => PublishStatus::class];
    }
}
