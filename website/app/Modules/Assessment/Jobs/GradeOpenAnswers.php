<?php

namespace App\Modules\Assessment\Jobs;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\PromptLibrary;
use App\Modules\Ai\Contracts\TextGenerator;
use App\Modules\Ai\Contracts\TextTask;
use App\Modules\Ai\Enums\AiPurpose;
use App\Modules\Assessment\Actions\ReviewAnswer;
use App\Modules\Assessment\Models\ExerciseAnswer;
use App\Modules\Assessment\Models\ExerciseAttempt;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * AI menilai jawaban terbuka yang tidak ada di daftar jawaban. Jawaban yang tidak yakin dinilai,
 * atau semua jawaban jika AI tidak tersedia, tetap menunggu admin.
 */
class GradeOpenAnswers implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 200;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(private readonly int $attemptId) {}

    /** @throws AiFailure supaya queue mencoba lagi */
    public function handle(TextGenerator $text, PromptLibrary $prompts, ReviewAnswer $review): void
    {
        $attempt = ExerciseAttempt::with('user')->find($this->attemptId);

        if ($attempt === null || ! $text->isReady()) {
            return;
        }

        $answers = $attempt->answers()->whereNull('graded_by')->with('question')->get()->keyBy('id');
        $items = array_values($answers->filter(fn (ExerciseAnswer $answer) => $answer->question !== null)->map(fn (ExerciseAnswer $answer) => [
            'id' => $answer->id,
            'question' => $answer->question?->prompt,
            'accepted_answers' => $answer->question->answer_key['accepted'] ?? [],
            'student_answer' => $answer->answer['text'] ?? '',
        ])->all());

        if ($items === []) {
            return;
        }

        $result = $text->generate(new TextTask(
            AiPurpose::Grading,
            $prompts->active('grading')->fill(['language' => $attempt->user?->locale === 'id' ? 'Indonesian' : 'English']),
            json_encode(['items' => $items], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            self::schema(),
            $attempt->user_id,
        ));

        foreach ((array) ($result->data['grades'] ?? []) as $grade) {
            $answer = $answers->get((int) ($grade['id'] ?? 0));

            if ($answer === null || ($grade['confident'] ?? false) !== true || ! is_bool($grade['correct'] ?? null)) {
                continue;
            }

            $feedback = is_string($grade['feedback'] ?? null) ? mb_substr(trim($grade['feedback']), 0, 500) : '';
            $review->handle($answer, $grade['correct'], 'ai', $feedback === '' ? [] : [$feedback]);
        }
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        $grade = [
            'id' => ['type' => 'integer'],
            'correct' => ['type' => 'boolean'],
            'confident' => ['type' => 'boolean'],
            'feedback' => ['type' => 'string'],
        ];

        return [
            'type' => 'object',
            'properties' => ['grades' => ['type' => 'array', 'items' => [
                'type' => 'object', 'properties' => $grade, 'required' => array_keys($grade), 'additionalProperties' => false,
            ]]],
            'required' => ['grades'],
            'additionalProperties' => false,
        ];
    }
}
