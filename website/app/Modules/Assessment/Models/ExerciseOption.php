<?php

namespace App\Modules\Assessment\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/** @property bool $is_correct */
#[Unguarded]
class ExerciseOption extends Model
{
    use HasPublicId;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }
}
