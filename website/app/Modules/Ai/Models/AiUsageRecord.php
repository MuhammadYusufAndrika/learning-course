<?php

namespace App\Modules\Ai\Models;

use App\Modules\Ai\Enums\AiPurpose;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property AiPurpose $purpose
 * @property CarbonImmutable $occurred_at
 */
#[Unguarded]
class AiUsageRecord extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['purpose' => AiPurpose::class, 'occurred_at' => 'datetime'];
    }
}
