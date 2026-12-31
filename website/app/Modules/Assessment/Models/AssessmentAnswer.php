<?php

namespace App\Modules\Assessment\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, mixed>|null $answer
 * @property bool|null $is_correct
 * @property list<string>|null $feedback
 */
#[Unguarded]
class AssessmentAnswer extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['answer' => 'array', 'is_correct' => 'boolean', 'feedback' => 'array'];
    }
}
