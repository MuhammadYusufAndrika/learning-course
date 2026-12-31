<?php

namespace App\Modules\Learning\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Learning\Actions\CompleteLesson;
use App\Modules\Learning\Actions\OpenLesson;
use App\Modules\Learning\Actions\RecordStudyTime;
use App\Modules\Learning\Contracts\Rewards;
use App\Modules\Learning\Http\Requests\StudyTimeRequest;
use App\Modules\Learning\Http\Resources\LessonResource;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Services\MaterialFinder;
use App\Modules\Learning\Services\ProgressReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function __construct(private readonly MaterialFinder $materials) {}

    /** Isi lesson. Membukanya otomatis mendaftarkan siswa ke course. */
    public function show(Request $request, string $lesson, OpenLesson $open): LessonResource
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->materials->lesson($lesson, $user);
        $open->handle($user, $model);

        return new LessonResource($model);
    }

    /** Menandai lesson selesai. Aman diulang. */
    public function complete(Request $request, string $lesson, CompleteLesson $complete, ProgressReader $progress, Rewards $rewards): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->materials->lesson($lesson, $user);
        $before = $rewards->xp($user);
        $result = $complete->handle($user, $model);

        return response()->json(['data' => [
            'first_completed_at' => $result->first_completed_at?->toIso8601ZuluString(),
            'times_completed' => (int) $result->times_completed,
            'course_progress' => $progress->course($user, (int) $model->module?->course_id),
            'xp_earned' => $rewards->xp($user) - $before,
        ]]);
    }

    /** Melaporkan waktu belajar. Server membatasinya sesuai waktu nyata. */
    public function studyTime(StudyTimeRequest $request, RecordStudyTime $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $lesson = Lesson::query()->visible()->where('public_id', $request->string('lesson_id')->toString())->firstOrFail();

        return response()->json(['data' => [
            'accepted_seconds' => $action->report($user, $lesson, $request->integer('seconds')),
        ]]);
    }
}
