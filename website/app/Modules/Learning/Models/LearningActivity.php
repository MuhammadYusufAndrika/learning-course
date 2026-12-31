<?php

namespace App\Modules\Learning\Models;

use App\Modules\Learning\Enums\ActivityType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property ActivityType $type
 * @property int $seconds
 * @property CarbonImmutable $occurred_at
 * @property string $local_date
 */
#[Unguarded]
class LearningActivity extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        // `local_date` sengaja tetap teks: itu tanggal menurut pengguna, bukan titik waktu UTC.
        return ['type' => ActivityType::class, 'occurred_at' => 'datetime'];
    }
}
