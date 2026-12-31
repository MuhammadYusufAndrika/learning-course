<?php

namespace App\Modules\Assessment\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Assessment\Actions\FinishAssessmentAttempt;
use App\Modules\Assessment\Actions\StartAssessmentAttempt;
use App\Modules\Assessment\Actions\StartExerciseAttempt;
use App\Modules\Assessment\Actions\SubmitExerciseAttempt;
use App\Modules\Assessment\Enums\AssessmentType;
use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Http\Requests\AnswersRequest;
use App\Modules\Assessment\Http\Resources\AssessmentAttemptResource;
use App\Modules\Assessment\Http\Resources\ExerciseAttemptResource;
use App\Modules\Assessment\Http\Resources\ExerciseAttemptSummaryResource;
use App\Modules\Assessment\Http\Resources\ExerciseResource;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentAttempt;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Assessment\Models\ExerciseAttempt;
use App\Modules\Assessment\Services\PracticeAccess;
use App\Modules\Assessment\Services\PracticeCatalogService;
use App\Modules\Learning\Contracts\Rewards;
use App\Support\Props;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Halaman latihan dan tes. Aturannya ada di action yang juga dipakai API mobile. */
class PracticeController extends Controller
{
    public function __construct(
        private readonly PracticeAccess $access,
        private readonly PracticeCatalogService $catalog,
        private readonly Rewards $rewards,
    ) {}

    public function exercise(Request $request, Exercise $exercise): Response
    {
        $user = $this->user($request);
        $this->access->ensureExerciseOpen($user, $exercise);

        return Inertia::render('learn/exercises/show', [
            'exercise' => Props::of(new ExerciseResource($exercise)),
            'attempts' => Props::of(ExerciseAttemptSummaryResource::collection(
                $exercise->attempts()->where('user_id', $user->id)->orderByDesc('attempt_no')->limit(20)->get(),
            )),
        ]);
    }

    public function startExercise(Request $request, Exercise $exercise, StartExerciseAttempt $action): RedirectResponse
    {
        return redirect()->route('learn.exercise-attempts.show', $action->handle($this->user($request), $exercise));
    }

    public function exerciseAttempt(Request $request, ExerciseAttempt $attempt): Response
    {
        abort_unless($attempt->user_id === $this->user($request)->id, 404);

        return Inertia::render('learn/exercises/attempt', ['attempt' => Props::of(new ExerciseAttemptResource($attempt))]);
    }

    public function submitExercise(AnswersRequest $request, ExerciseAttempt $attempt, SubmitExerciseAttempt $action): RedirectResponse
    {
        abort_unless($attempt->user_id === $this->user($request)->id, 404);
        $this->showXp($request, fn () => $action->handle($this->user($request), $attempt, $request->answers()));

        return redirect()->route('learn.exercise-attempts.show', $attempt);
    }

    public function assessments(Request $request): Response
    {
        return Inertia::render('learn/assessments/index', [
            'assessments' => $this->catalog->assessments($this->user($request), fn () => null),
        ]);
    }

    public function assessment(Request $request, Assessment $assessment): Response
    {
        $user = $this->user($request);
        $this->access->ensureAssessmentVisible($assessment);

        return Inertia::render('learn/assessments/show', [
            'assessment' => $this->catalog->assessmentSummary($user, $assessment),
            'results' => $assessment->attempts()->with('assessment')->where('user_id', $user->id)->whereNotNull('submitted_at')
                ->orderByDesc('attempt_no')->limit(20)->get()
                ->map(fn (AssessmentAttempt $attempt) => $this->catalog->result($attempt)),
        ]);
    }

    public function startAssessment(Request $request, Assessment $assessment, StartAssessmentAttempt $action): RedirectResponse
    {
        return redirect()->route('learn.assessment-attempts.show', $action->handle($this->user($request), $assessment));
    }

    public function assessmentAttempt(Request $request, AssessmentAttempt $attempt, FinishAssessmentAttempt $finish): Response
    {
        abort_unless($attempt->user_id === $this->user($request)->id, 404);

        if ($attempt->status === AttemptStatus::InProgress && $attempt->isPastDeadline()) {
            $finish->handle($attempt);
        }

        return Inertia::render('learn/assessments/attempt', [
            'attempt' => Props::of(new AssessmentAttemptResource($attempt)),
            'isPlacement' => $attempt->assessment?->type === AssessmentType::Placement,
        ]);
    }

    public function submitAssessment(AnswersRequest $request, AssessmentAttempt $attempt, FinishAssessmentAttempt $action): RedirectResponse
    {
        abort_unless($attempt->user_id === $this->user($request)->id, 404);
        $this->showXp($request, fn () => $action->handle($attempt, $request->answers()));

        return redirect()->route('learn.assessment-attempts.show', $attempt);
    }

    private function showXp(Request $request, callable $submit): void
    {
        $before = $this->rewards->xp($this->user($request));
        $submit();
        $earned = $this->rewards->xp($this->user($request)) - $before;

        if ($earned > 0) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('You earned :count XP.', ['count' => $earned])]);
        }
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
