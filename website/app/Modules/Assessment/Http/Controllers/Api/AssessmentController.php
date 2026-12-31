<?php

namespace App\Modules\Assessment\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Assessment\Actions\FinishAssessmentAttempt;
use App\Modules\Assessment\Actions\SaveAssessmentAnswers;
use App\Modules\Assessment\Actions\StartAssessmentAttempt;
use App\Modules\Assessment\Enums\AssessmentType;
use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Http\Requests\AnswersRequest;
use App\Modules\Assessment\Http\Resources\AssessmentAttemptResource;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentAttempt;
use App\Modules\Assessment\Services\PracticeCatalogService;
use App\Modules\Learning\Contracts\Rewards;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class AssessmentController extends Controller
{
    /** Tes yang tersedia, termasuk Placement Test. */
    public function index(Request $request, PracticeCatalogService $catalog): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{type?: string|null} $filters */
        $filters = $request->validate(['type' => ['nullable', Rule::enum(AssessmentType::class)]]);

        return response()->json(['data' => $catalog->assessments(
            $user,
            fn (Builder $query) => $query->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type)),
        )]);
    }

    /** Memulai tes, atau melanjutkan yang belum lewat tenggat. */
    public function start(Request $request, Assessment $assessment, StartAssessmentAttempt $action): AssessmentAttemptResource
    {
        /** @var User $user */
        $user = $request->user();

        return new AssessmentAttemptResource($action->handle($user, $assessment)->refresh());
    }

    /** Soal tes yang berjalan, atau hasil dan pembahasannya. */
    public function attempt(Request $request, AssessmentAttempt $attempt, FinishAssessmentAttempt $finish): AssessmentAttemptResource
    {
        $this->ensureOwner($request, $attempt);

        if ($attempt->status === AttemptStatus::InProgress && $attempt->isPastDeadline()) {
            $finish->handle($attempt);
        }

        return new AssessmentAttemptResource($attempt);
    }

    /** Menyimpan jawaban sementara. */
    public function save(AnswersRequest $request, AssessmentAttempt $attempt, SaveAssessmentAnswers $action): Response
    {
        $this->ensureOwner($request, $attempt);
        $action->handle($attempt, $request->answers());

        return response()->noContent();
    }

    /** Menyerahkan tes. Setelah tenggat, yang dinilai hanya jawaban yang sudah tersimpan. */
    public function submit(AnswersRequest $request, AssessmentAttempt $attempt, FinishAssessmentAttempt $action, Rewards $rewards): AssessmentAttemptResource
    {
        $this->ensureOwner($request, $attempt);
        /** @var User $user */
        $user = $request->user();
        $before = $rewards->xp($user);
        $result = $action->handle($attempt, $request->answers());

        return (new AssessmentAttemptResource($result))->additional(['meta' => ['xp_earned' => $rewards->xp($user) - $before]]);
    }

    private function ensureOwner(Request $request, AssessmentAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()?->getAuthIdentifier(), 404);
    }
}
