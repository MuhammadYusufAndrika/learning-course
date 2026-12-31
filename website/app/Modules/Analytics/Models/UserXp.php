<?php

namespace App\Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/** @property int $total_xp */
#[Unguarded]
class UserXp extends Model
{
    protected $table = 'user_xp';
}
