<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['learning_goal', 'daily_goal_minutes', 'leaderboard_visible', 'current_cefr_level_id'])]
class UserProfile extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['leaderboard_visible' => 'boolean'];
    }
}
