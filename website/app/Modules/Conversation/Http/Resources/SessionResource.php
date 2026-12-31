<?php

namespace App\Modules\Conversation\Http\Resources;

use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Services\ConversationAccess;
use App\Modules\Learning\Contracts\LearningGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AiSession */
class SessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'mode' => $this->mode->value,
            /** @var string|null */
            'level' => app(LearningGateway::class)->levels()[$this->cefr_level_id] ?? null,
            'tutor' => $this->tutor === null ? null : new TutorResource($this->tutor),
            'scenario' => $this->scenario === null ? null : ['id' => $this->scenario->public_id, 'title' => $this->scenario->title],
            'created_at' => $this->created_at->toIso8601ZuluString(),
            'started_at' => $this->started_at?->toIso8601ZuluString(),
            'deadline_at' => $this->deadline_at?->toIso8601ZuluString(),
            'ended_at' => $this->ended_at?->toIso8601ZuluString(),
            'end_reason' => $this->end_reason?->value,
            /** Detik yang dipotong dari kuota. */
            'billed_seconds' => $this->billed_seconds,
            /** Percakapan ini lebih lama dari yang dibuka paketnya. Isinya tidak dikirim, tetapi masih bisa dihapus. */
            'is_locked' => app(ConversationAccess::class)->isLocked($this->resource),
            'evaluation_status' => $this->evaluation?->status->value,
        ];
    }
}
