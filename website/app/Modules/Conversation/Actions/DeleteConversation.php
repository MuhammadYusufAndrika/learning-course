<?php

namespace App\Modules\Conversation\Actions;

use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Services\TranscriptEraser;
use App\Support\Api\ApiException;

class DeleteConversation
{
    public function __construct(private readonly TranscriptEraser $eraser) {}

    public function handle(AiSession $session): void
    {
        if (! $session->status->isOver()) {
            throw new ApiException('session_running', 409, __('End the conversation before deleting it.'));
        }

        $this->eraser->erase($session);
        $session->delete();
    }
}
