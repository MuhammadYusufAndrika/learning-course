<?php

namespace App\Modules\Analytics\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/** @property CarbonImmutable $earned_at */
#[Unguarded]
class UserAchievement extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['earned_at' => 'datetime'];
    }
}
