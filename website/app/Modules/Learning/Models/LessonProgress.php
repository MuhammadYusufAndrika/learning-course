<?php

namespace App\Modules\Learning\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonImmutable|null $first_completed_at
 * @property CarbonImmutable|null $last_viewed_at
 */
#[Table('lesson_progress')]
#[Unguarded]
class LessonProgress extends Model
{
    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['first_completed_at' => 'datetime', 'last_viewed_at' => 'datetime'];
    }
}
