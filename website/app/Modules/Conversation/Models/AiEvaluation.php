<?php

namespace App\Modules\Conversation\Models;

use App\Modules\Conversation\Enums\EvaluationStatus;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property EvaluationStatus $status
 * @property array<string, mixed>|null $details
 * @property int|null $pronunciation
 * @property bool $pronunciation_available
 */
#[Unguarded]
class AiEvaluation extends Model
{
    /** Pronunciation tidak ada di sini karena tidak bisa dinilai dari transcript (PRD 5.7). */
    public const array SKILLS = ['grammar', 'vocabulary', 'fluency', 'comprehension', 'response_quality'];

    /** @return BelongsTo<AiSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AiSession::class, 'ai_session_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => EvaluationStatus::class, 'details' => 'array', 'pronunciation_available' => 'boolean'];
    }
}
