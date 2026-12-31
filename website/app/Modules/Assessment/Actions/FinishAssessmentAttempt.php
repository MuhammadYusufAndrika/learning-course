<?php

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Enums\AssessmentType;
use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Events\AssessmentFinished;
use App\Modules\Assessment\Models\AssessmentAnswer;
use App\Modules\Assessment\Models\AssessmentAttempt;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Modules\Learning\Enums\ActivityType;
use Illuminate\Support\Facades\DB;

class FinishAssessmentAttempt
{
    /** Nilai minimal satu level untuk naik ke level berikutnya di Placement Test. */
    private const int LEVEL_THRESHOLD = 60;

    public function __construct(private readonly LearningGateway $learning) {}

    /**
     * Menilai attempt. Setelah tenggat, jawaban baru ditolak dan yang dinilai adalah jawaban tersimpan.
     *
     * @param  array<array-key, mixed>  $answers
     */
    public function handle(AssessmentAttempt $attempt, array $answers = []): AssessmentAttempt
    {
        $finished = DB::transaction(function () use ($attempt, $answers): bool {
            $locked = AssessmentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== AttemptStatus::InProgress) {
                return false;
            }

            $late = $locked->isPastDeadline();

            if (! $late) {
                SaveAssessmentAnswers::store($locked, $answers);
            }

            $this->grade($locked);
            $locked->status = $late ? AttemptStatus::Expired : AttemptStatus::Submitted;
            $locked->submitted_at = $late ? $locked->deadline_at : now()->toImmutable();
            $locked->save();

            return true;
        });

        $attempt->refresh()->unsetRelations();

        if ($finished && $user = User::find($attempt->user_id)) {
            $this->learning->recordActivity($user, ActivityType::AssessmentSubmitted, 'assessment', $attempt->assessment_id);
            AssessmentFinished::dispatch(
                $user->id, $attempt->public_id, (string) $attempt->assessment?->title, (int) $attempt->score_percent, $attempt->passed,
                $this->learning->levels()[$attempt->recommended_level_id ?? 0] ?? null, $attempt->status === AttemptStatus::Expired,
            );
        }

        return $attempt;
    }

    private function grade(AssessmentAttempt $attempt): void
    {
        $saved = $attempt->answers()->get()->keyBy('assessment_question_id');
        $scores = $weights = [];

        foreach ($attempt->question_snapshot as $question) {
            /** @var AssessmentAnswer $answer */
            $answer = $saved[$question['question_id']]
                ?? $attempt->answers()->make(['assessment_question_id' => $question['question_id'], 'answer' => []]);
            $grade = QuestionType::from($question['type'])->grader()->grade($question['key'], $answer->answer ?? []);
            $score = round($grade->ratio * $question['weight'], 2);

            $answer->fill(['is_correct' => $grade->isCorrect === true, 'score' => $score, 'feedback' => $grade->notes])->save();

            $level = $question['level_id'] ?? 0;
            $scores[$level] = ($scores[$level] ?? 0) + $score;
            $weights[$level] = ($weights[$level] ?? 0) + $question['weight'];
        }

        $assessment = $attempt->assessment()->firstOrFail();
        $attempt->score_percent = (int) round(array_sum($scores) / max(1, array_sum($weights)) * 100);

        if ($assessment->type === AssessmentType::Placement) {
            $this->recommend($attempt, $scores, $weights);
        } else {
            $attempt->passed = $attempt->score_percent >= $assessment->passing_score;
        }
    }

    /**
     * Level tertinggi yang tercapai dengan semua level di bawahnya juga tercapai.
     *
     * @param  array<int, float|int>  $scores
     * @param  array<int, int>  $weights
     */
    private function recommend(AssessmentAttempt $attempt, array $scores, array $weights): void
    {
        $percents = [];
        $reached = true;

        foreach ($this->learning->levels() as $id => $code) {
            if (! isset($weights[$id])) {
                continue;
            }

            $percents[$code] = (int) round($scores[$id] / max(1, $weights[$id]) * 100);
            // Level termudah menjadi rekomendasi jika belum ada yang tercapai.
            $attempt->recommended_level_id ??= $id;
            $reached = $reached && $percents[$code] >= self::LEVEL_THRESHOLD;

            if ($reached) {
                $attempt->recommended_level_id = $id;
            }
        }

        $attempt->level_scores = $percents;
    }
}
