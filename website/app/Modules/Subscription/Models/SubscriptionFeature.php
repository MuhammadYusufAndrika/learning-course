<?php

namespace App\Modules\Subscription\Models;

use App\Modules\Subscription\Enums\Feature;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property Feature $feature_code
 * @property bool|int|null $value
 */
#[Unguarded]
class SubscriptionFeature extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['feature_code' => Feature::class, 'value' => 'json'];
    }
}
