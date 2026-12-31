<?php

namespace App\Modules\Analytics\Models;

use App\Modules\Analytics\Enums\XpReason;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $amount
 * @property XpReason $reason
 * @property string $source_type
 * @property int $source_id
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
class XpTransaction extends Model
{
    public const null UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reason' => XpReason::class];
    }
}
