<?php

namespace App\Modules\Assessment\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Assessment\Actions\StartExerciseAttempt;
use App\Modules\Assessment\Actions\SubmitExerciseAttempt;
use App\Modules\Assessment\Http\Requests\AnswersRequest;
use App\Modules\Assessment\Http\Resources\ExerciseAttemptResource;
use App\Modules\Assessment\Http\Resources\ExerciseAttemptSummaryResource;
use App\Modules\Assessment\Http\Resources\ExerciseResource;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Assessment\Models\ExerciseAttempt;
use App\Modules\Assessment\Services\PracticeAccess;
use App\Modules\Learning\Contracts\Rewards;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExerciseController extends Controller
{
    /** Keterangan latihan. Soalnya dikirim saat attempt dimulai. */
    public function show(Request $request, Exercise $exercise, PracticeAccess $access): ExerciseResource
    {
        /** @var User $user */
        $user = $request->user();
        $access->ensureExerciseOpen($user, $exercise);

        return new ExerciseResource($exercise);
    }

    /** Memulai attempt, atau melanjutkan yang belum diserahkan. */
    public function start(Request $request, Exercise $exercise, StartExerciseAttempt $action): ExerciseAttemptResource
    {
        /** @var User $user */
        $user = $request->user();

        return new ExerciseAttemptResource($action->handle($user, $exercise)->refresh());
    }

    /** Riwayat attempt milik sendiri. */
    public function attempts(Request $request, Exercise $exercise): AnonymousResourceCollection
    {
        return ExerciseAttemptSummaryResource::collection(
            $exercise->attempts()->where('user_id', $request->user()?->getAuthIdentifier())
                ->orderByDesc('attempt_no')->cursorPaginate(20),
        );
    }

    /** Soal attempt yang berjalan, atau hasil dan pembahasan setelah diserahkan. */
    public function attempt(Request $request, ExerciseAttempt $attempt): ExerciseAttemptResource
    {
        abort_unless($attempt->user_id === $request->user()?->getAuthIdentifier(), 404);

        return new ExerciseAttemptResource($attempt);
    }

    /** Menyerahkan jawaban. Pengulangan mengembalikan hasil pertama. */
    public function submit(AnswersRequest $request, ExerciseAttempt $attempt, SubmitExerciseAttempt $action, Rewards $rewards): ExerciseAttemptResource
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($attempt->user_id === $user->id, 404);

        $before = $rewards->xp($user);
        $result = $action->handle($user, $attempt, $request->answers());

        return (new ExerciseAttemptResource($result))->additional(['meta' => ['xp_earned' => $rewards->xp($user) - $before]]);
    }
}
