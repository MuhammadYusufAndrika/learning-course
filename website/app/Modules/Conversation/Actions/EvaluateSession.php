<?php

namespace App\Modules\Conversation\Actions;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\PromptLibrary;
use App\Modules\Ai\Contracts\TextGenerator;
use App\Modules\Ai\Contracts\TextTask;
use App\Modules\Ai\Enums\AiPurpose;
use App\Modules\Conversation\Enums\EvaluationStatus;
use App\Modules\Conversation\Enums\Speaker;
use App\Modules\Conversation\Models\AiEvaluation;
use App\Modules\Conversation\Models\AiMessage;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Services\ConversationAccess;
use App\Modules\Conversation\Services\EvaluationFormat;
use App\Modules\Conversation\Services\PromptBuilder;
use App\Modules\Conversation\Services\SpeechStats;
use App\Modules\Conversation\Services\TranscriptEraser;
use App\Modules\Learning\Contracts\LearningGateway;
use Illuminate\Database\Eloquent\Collection;

class EvaluateSession
{
    /** Kira-kira dua kali percakapan 15 menit. Bagian awal yang lebih panjang dari ini dipotong. */
    private const int MAX_CHARACTERS = 40000;

    public function __construct(
        private readonly TextGenerator $text,
        private readonly PromptLibrary $prompts,
        private readonly LearningGateway $learning,
        private readonly TranscriptEraser $eraser,
        private readonly ConversationAccess $access,
    ) {}

    /** @throws AiFailure supaya queue mencoba lagi */
    public function handle(AiSession $session): void
    {
        $evaluation = $session->evaluation;

        if ($evaluation?->status !== EvaluationStatus::Pending || $session->user === null) {
            return;
        }

        $messages = $session->messages()->get();
        $stats = SpeechStats::of($messages);

        if ($stats->seconds < config()->integer('ai.conversation.min_speech_seconds')) {
            $evaluation->update(['status' => EvaluationStatus::NotEnoughSpeech, 'details' => ['stats' => $stats->toArray()]]);
            $this->clean($session);

            return;
        }

        if (! $this->text->isReady()) {
            $evaluation->update(['status' => EvaluationStatus::Failed, 'error' => 'The text provider has no API key.']);

            return;
        }

        $this->evaluate($session, $evaluation, $messages, $stats);
        $this->clean($session);
    }

    /** @param Collection<int, AiMessage> $messages */
    private function evaluate(AiSession $session, AiEvaluation $evaluation, Collection $messages, SpeechStats $stats): void
    {
        $prompt = $this->prompts->active('evaluation');
        $level = $this->learning->levels()[$session->cefr_level_id] ?? 'A1';
        $answer = $this->text->generate(new TextTask(
            AiPurpose::Evaluation,
            $prompt->fill(['level' => $level, 'language' => $session->user === null ? 'English' : PromptBuilder::language($session->user)]),
            json_encode([
                'statistics' => $stats->toArray(),
                'scenario' => $session->scenario?->title,
                'transcript' => $this->lines($messages),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            EvaluationFormat::schema(),
            $session->user_id,
            $session->id,
        ));

        $spoken = $messages->where('speaker', Speaker::User)->pluck('content')->implode("\n");
        [$scores, $details] = EvaluationFormat::clean($answer->data, $spoken);

        $evaluation->update([
            ...$scores,
            'status' => EvaluationStatus::Completed,
            'details' => [...$details, 'stats' => $stats->toArray()],
            'pronunciation' => null,
            'pronunciation_available' => false,
            'prompt_version_id' => $prompt->id,
            'model' => $answer->model,
            'error' => null,
        ]);
        $session->update(['is_evaluation_detailed' => $this->access->grantsDetails($session)]);
    }

    /**
     * @param  Collection<int, AiMessage>  $messages
     * @return list<array{speaker: string, text: string}>
     */
    private function lines(Collection $messages): array
    {
        $lines = [];
        $length = 0;

        foreach ($messages->reverse() as $message) {
            $length += mb_strlen($message->content);

            if ($length > self::MAX_CHARACTERS) {
                break;
            }

            array_unshift($lines, ['speaker' => $message->speaker === Speaker::User ? 'learner' : 'tutor', 'text' => $message->content]);
        }

        return $lines;
    }

    private function clean(AiSession $session): void
    {
        if (! $session->keep_transcript) {
            $this->eraser->erase($session, withEvaluation: false);
        }
    }
}
