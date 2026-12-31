<?php

namespace App\Modules\Learning\Models;

use App\Models\MediaFile;
use App\Modules\Learning\Enums\ContentType;
use App\Modules\Learning\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property ContentType $type
 * @property array<string, mixed> $body
 * @property PublishStatus $status
 */
#[Unguarded]
class LessonContent extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'published'];

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => ContentType::class, 'body' => 'array', 'status' => PublishStatus::class];
    }
}
