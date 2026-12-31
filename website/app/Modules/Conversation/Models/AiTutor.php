<?php

namespace App\Modules\Conversation\Models;

use App\Models\MediaFile;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property array<string, string> $voices nama suara menurut driver penyedia
 * @property list<string>|null $recommended_levels
 * @property bool $is_active
 */
#[Unguarded]
class AiTutor extends Model
{
    use HasPublicId, SoftDeletes;

    /** @return BelongsTo<MediaFile, $this> */
    public function avatar(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'avatar_media_id');
    }

    /** @param Builder<$this> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['voices' => 'array', 'recommended_levels' => 'array', 'is_active' => 'boolean'];
    }
}
