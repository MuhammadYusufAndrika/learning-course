<?php

namespace App\Modules\Assessment\Services;

use App\Models\User;
use App\Modules\Assessment\Contracts\PracticeHistory;
use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Enums\ExerciseType;
use App\Modules\Assessment\Models\AssessmentAttempt;
use App\Modules\Assessment\Models\ExerciseAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

class PracticeHistoryReader implements PracticeHistory
{
    private const string AVERAGE = 'ROUND(AVG(exercise_attempts.score / exercise_attempts.max_score) * 100) AS percent, COUNT(*) AS attempts';

    public function __construct(private readonly PracticeCatalogService $catalog) {}

    public function scoresByType(User $user, CarbonImmutable $since): array
    {
        return array_values($this->attempts($user, $since)->groupBy('exercises.type')->selectRaw('exercises.type, '.self::AVERAGE)->get()
            ->map(fn (object $row) => ['type' => (string) $row->type, 'percent' => (int) $row->percent, 'attempts' => (int) $row->attempts])->all());
    }

    public function grammarScores(User $user, CarbonImmutable $since): array
    {
        return array_values($this->attempts($user, $since)->where('exercises.type', ExerciseType::GrammarQuiz->value)
            ->groupBy('exercises.id', 'exercises.public_id', 'exercises.title')
            ->selectRaw('exercises.public_id, exercises.title, '.self::AVERAGE)->get()
            ->map(fn (object $row) => ['id' => (string) $row->public_id, 'title' => (string) $row->title, 'percent' => (int) $row->percent, 'attempts' => (int) $row->attempts])->all());
    }

    public function assessments(User $user, CarbonImmutable $since): array
    {
        return array_values(AssessmentAttempt::where('user_id', $user->id)->where('submitted_at', '>=', $since)
            ->with('assessment')->latest('submitted_at')->latest('id')->limit(20)->get()
            ->map(fn (AssessmentAttempt $attempt) => $this->catalog->result($attempt))->all());
    }

    private function attempts(User $user, CarbonImmutable $since): Builder
    {
        return ExerciseAttempt::query()->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
            ->where('exercise_attempts.user_id', $user->id)->where('exercise_attempts.status', AttemptStatus::Submitted)
            ->where('exercise_attempts.max_score', '>', 0)->where('exercise_attempts.submitted_at', '>=', $since)
            ->orderBy('percent')->orderByDesc('attempts')->toBase();
    }
}
