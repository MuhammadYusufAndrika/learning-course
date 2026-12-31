<?php

namespace App\Modules\Conversation\Models;

use App\Modules\Conversation\Enums\Speaker;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/** @property Speaker $speaker */
#[Unguarded]
class AiMessage extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['speaker' => Speaker::class];
    }
}
