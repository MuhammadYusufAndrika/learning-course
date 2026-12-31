<?php

namespace App\Modules\Learning\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kartu review satu pengguna, memakai sistem Leitner lima kotak.
 *
 * @property bool $is_favorite
 * @property CarbonImmutable|null $saved_at
 * @property CarbonImmutable|null $next_review_at
 */
#[Unguarded]
class UserVocabulary extends Model
{
    /** Jarak review dalam hari untuk setiap kotak. */
    public const array INTERVALS = [1 => 1, 2 => 2, 3 => 4, 4 => 8, 5 => 16];

    /** @return BelongsTo<Vocabulary, $this> */
    public function vocabulary(): BelongsTo
    {
        return $this->belongsTo(Vocabulary::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_favorite' => 'boolean', 'saved_at' => 'datetime', 'next_review_at' => 'datetime'];
    }
}
