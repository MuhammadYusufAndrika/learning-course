<?php

namespace App\Modules\Conversation\Http\Resources;

use App\Modules\Ai\Contracts\VoiceGateway;
use App\Modules\Conversation\Models\AiMessage;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Services\ConversationAccess;
use Illuminate\Http\Request;

/** @mixin AiSession */
class SessionDetailResource extends SessionResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $isLocked = app(ConversationAccess::class)->isLocked($this->resource);

        return [
            ...parent::toArray($request),
            /** Format peristiwa di data channel: `openai` atau `gemini`. Null setelah percakapan berakhir. */
            'protocol' => $this->status->isOver() ? null : app(VoiceGateway::class)->protocol($this->ai_provider_id),
            /** Apa yang sedang dilatih, supaya siswa bisa melihatnya sambil bicara. */
            'briefing' => $this->scenario === null ? null : new ScenarioResource($this->scenario),
            'transcript_deleted' => $this->transcript_deleted_at !== null,
            /** @var list<array{sequence: int, speaker: string, content: string, start_ms: int, end_ms: int}> */
            'messages' => $isLocked ? [] : $this->messages->map(fn (AiMessage $message) => [
                'sequence' => $message->sequence,
                'speaker' => $message->speaker->value,
                'content' => $message->content,
                'start_ms' => $message->start_ms,
                'end_ms' => $message->end_ms,
            ])->all(),
            'evaluation' => $isLocked || $this->evaluation === null ? null : new EvaluationResource($this->evaluation),
        ];
    }
}
