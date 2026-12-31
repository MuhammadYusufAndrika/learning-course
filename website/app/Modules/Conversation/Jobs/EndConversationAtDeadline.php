<?php

namespace App\Modules\Conversation\Jobs;

use App\Modules\Conversation\Actions\EndConversation;
use App\Modules\Conversation\Enums\EndReason;
use App\Modules\Conversation\Models\AiSession;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Batas waktu berlaku walau klien tidak pernah memintanya. */
class EndConversationAtDeadline implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly int $sessionId) {}

    public function handle(EndConversation $end): void
    {
        $session = AiSession::withTrashed()->find($this->sessionId);

        // Queue tanpa penundaan menjalankan ini terlalu awal; scheduler yang akan menutupnya nanti.
        if ($session !== null && $session->isPastDeadline()) {
            $end->handle($session, EndReason::TimeLimit);
        }
    }
}
