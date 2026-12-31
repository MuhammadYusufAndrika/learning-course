<?php

namespace App\Modules\Learning\Models;

use App\Models\MediaFile;
use App\Modules\Learning\Enums\PartOfSpeech;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** @property PartOfSpeech $part_of_speech */
#[Unguarded]
class Vocabulary extends Model
{
    use HasPublicId, SoftDeletes;

    /** @return BelongsTo<CefrLevel, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(CefrLevel::class, 'cefr_level_id');
    }

    /** @return BelongsTo<VocabularyCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(VocabularyCategory::class, 'category_id');
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function audio(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'audio_media_id');
    }

    /** @return HasMany<UserVocabulary, $this> */
    public function userStates(): HasMany
    {
        return $this->hasMany(UserVocabulary::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['part_of_speech' => PartOfSpeech::class];
    }
}
