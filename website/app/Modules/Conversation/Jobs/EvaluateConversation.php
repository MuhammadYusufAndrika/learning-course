<?php

namespace App\Modules\Conversation\Jobs;

use App\Modules\Conversation\Actions\EvaluateSession;
use App\Modules\Conversation\Enums\EvaluationStatus;
use App\Modules\Conversation\Models\AiSession;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class EvaluateConversation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 200;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(private readonly int $sessionId) {}

    public function handle(EvaluateSession $evaluate): void
    {
        $session = AiSession::find($this->sessionId);

        if ($session !== null) {
            $evaluate->handle($session);
        }
    }

    public function failed(?Throwable $e): void
    {
        AiSession::find($this->sessionId)?->evaluation()->where('status', EvaluationStatus::Pending)
            ->update(['status' => EvaluationStatus::Failed, 'error' => mb_substr((string) $e?->getMessage(), 0, 500)]);
    }
}
