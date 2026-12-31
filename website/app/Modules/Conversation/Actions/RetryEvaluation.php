<?php

namespace App\Modules\Conversation\Actions;

use App\Modules\Conversation\Enums\EvaluationStatus;
use App\Modules\Conversation\Jobs\EvaluateConversation;
use App\Modules\Conversation\Models\AiEvaluation;
use App\Modules\Conversation\Models\AiSession;
use App\Support\Api\ApiException;

class RetryEvaluation
{
    public function handle(AiSession $session): AiEvaluation
    {
        // Perubahan bersyarat ini mencegah dua klik menjalankan evaluasi berbayar dua kali.
        $claimed = $session->transcript_deleted_at === null
            && $session->evaluation()->where('status', EvaluationStatus::Failed)->update(['status' => EvaluationStatus::Pending, 'error' => null]) === 1;

        if (! $claimed) {
            throw new ApiException('evaluation_not_retryable', 409, __('This evaluation cannot be repeated.'));
        }

        EvaluateConversation::dispatch($session->id);

        return $session->evaluation()->firstOrFail();
    }
}
