<?php

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Enums\AssessmentType;
use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentAttempt;
use App\Modules\Assessment\Models\AssessmentQuestion;
use App\Modules\Assessment\Services\PracticeAccess;
use App\Modules\Assessment\Support\QuestionSnapshot;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Support\Api\ApiException;
use Illuminate\Database\UniqueConstraintViolationException;

class StartAssessmentAttempt
{
    public function __construct(
        private readonly PracticeAccess $access,
        private readonly LearningGateway $learning,
        private readonly FinishAssessmentAttempt $finish,
    ) {}

    public function handle(User $user, Assessment $assessment): AssessmentAttempt
    {
        $this->access->ensureAssessmentOpen($user, $assessment);

        if ($open = $this->openAttempt($user, $assessment)) {
            if (! $open->isPastDeadline()) {
                return $open;
            }

            $this->finish->handle($open);
        }

        $used = $assessment->attempts()->where('user_id', $user->id)->count();

        if ($assessment->max_attempts !== null && $used >= $assessment->max_attempts) {
            throw new ApiException('attempts_exhausted', 409, __('You have used every attempt.'));
        }

        $questions = $this->draw($assessment);

        if ($questions === []) {
            throw new ApiException('not_ready', 409, __('This test has no questions yet.'));
        }

        try {
            return $assessment->attempts()->create([
                'user_id' => $user->id,
                'attempt_no' => 1 + (int) $assessment->attempts()->where('user_id', $user->id)->max('attempt_no'),
                'question_snapshot' => array_map(fn (AssessmentQuestion $question) => QuestionSnapshot::of($question, true), $questions),
                'status' => AttemptStatus::InProgress,
                'deadline_at' => now()->addSeconds($assessment->time_limit_seconds),
            ]);
        } catch (UniqueConstraintViolationException $e) {
            return $this->openAttempt($user, $assessment) ?? throw $e;
        }
    }

    /** @return list<AssessmentQuestion> */
    private function draw(Assessment $assessment): array
    {
        $bank = $assessment->questions()->get()->shuffle();

        if ($assessment->type !== AssessmentType::Placement) {
            return array_values($bank->take($assessment->questions_per_attempt)->all());
        }

        // Placement Test membagi soal rata dan naik dari level termudah.
        $byLevel = $bank->groupBy('cefr_level_id');
        $levels = array_filter(array_keys($this->learning->levels()), fn (int $id) => $byLevel->has($id));
        $perLevel = max(1, intdiv($assessment->questions_per_attempt, max(1, count($levels))));

        return array_merge([], ...array_map(
            fn (int $id) => array_values($byLevel->get($id)?->take($perLevel)->all() ?? []),
            array_values($levels),
        ));
    }

    private function openAttempt(User $user, Assessment $assessment): ?AssessmentAttempt
    {
        return $assessment->attempts()->where('user_id', $user->id)->where('status', AttemptStatus::InProgress)->first();
    }
}
