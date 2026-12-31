<?php

namespace App\Modules\Analytics\Models;

use App\Modules\Analytics\Enums\AchievementIcon;
use App\Modules\Analytics\Enums\AchievementMetric;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $name
 * @property string $description
 * @property AchievementIcon $icon
 * @property AchievementMetric $metric
 * @property int|null $target
 * @property string|null $level
 * @property int $xp_reward
 * @property bool $is_active
 */
#[Unguarded]
class Achievement extends Model
{
    use HasPublicId;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['icon' => AchievementIcon::class, 'metric' => AchievementMetric::class, 'is_active' => 'boolean'];
    }
}
