<?php

namespace App\Modules\Learning\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Learning\Actions\CompleteLesson;
use App\Modules\Learning\Actions\EnrollInCourse;
use App\Modules\Learning\Actions\OpenLesson;
use App\Modules\Learning\Contracts\PracticeCatalog;
use App\Modules\Learning\Contracts\Rewards;
use App\Modules\Learning\Http\Controllers\Api\ProgressController;
use App\Modules\Learning\Http\Requests\LevelRequest;
use App\Modules\Learning\Http\Resources\CefrLevelResource;
use App\Modules\Learning\Http\Resources\CourseResource;
use App\Modules\Learning\Http\Resources\GrammarTopicResource;
use App\Modules\Learning\Http\Resources\GrammarTopicSummaryResource;
use App\Modules\Learning\Http\Resources\LessonResource;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Learning\Services\LevelCatalog;
use App\Modules\Learning\Services\MaterialFinder;
use App\Support\Props;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LearnController extends Controller
{
    public function __construct(private readonly MaterialFinder $materials) {}

    public function index(Request $request, LevelCatalog $levels): Response
    {
        return Inertia::render('learn/index', [
            'levels' => Props::of(CefrLevelResource::collection($this->materials->levels())),
            'currentLevel' => $levels->currentCode($this->user($request)),
        ]);
    }

    public function course(Request $request, string $course, PracticeCatalog $practice): Response
    {
        $model = $this->materials->course($course);

        return Inertia::render('learn/course', [
            'course' => Props::of(new CourseResource($model)),
            'assessments' => $practice->assessmentsForCourse($this->user($request), $model->id),
        ]);
    }

    public function enroll(Request $request, string $course, EnrollInCourse $action): RedirectResponse
    {
        $action->handle($this->user($request), $this->materials->course($course));

        return back();
    }

    public function lesson(Request $request, string $lesson, OpenLesson $open): Response
    {
        $model = $this->materials->lesson($lesson, $this->user($request));
        $open->handle($this->user($request), $model);

        return Inertia::render('learn/lesson', [
            'lesson' => Props::of(new LessonResource($model)),
            'preview' => false,
        ]);
    }

    public function complete(Request $request, string $lesson, CompleteLesson $action, Rewards $rewards): RedirectResponse
    {
        $user = $this->user($request);
        $before = $rewards->xp($user);
        $action->handle($user, $this->materials->lesson($lesson, null));
        $earned = $rewards->xp($user) - $before;

        Inertia::flash('toast', ['type' => 'success', 'message' => $earned > 0
            ? __('Lesson completed. You earned :count XP.', ['count' => $earned]) : __('Lesson completed.')]);

        return back();
    }

    public function grammarIndex(): Response
    {
        return Inertia::render('learn/grammar/index', [
            'topics' => Props::of(GrammarTopicSummaryResource::collection($this->materials->grammarTopics()->get())),
        ]);
    }

    public function grammar(string $topic): Response
    {
        return Inertia::render('learn/grammar/show', [
            'topic' => Props::of(new GrammarTopicResource($this->materials->grammarTopic($topic))),
        ]);
    }

    public function progress(Request $request, ProgressController $api, Rewards $rewards): Response
    {
        return Inertia::render('learn/progress', [
            ...$api->progress($request)->getData(true)['data'],
            'achievements' => $rewards->achievements($this->user($request)),
        ]);
    }

    public function level(LevelRequest $request, LevelCatalog $levels): RedirectResponse
    {
        $levels->choose($this->user($request), CefrLevel::where('code', $request->string('level')->toString())->firstOrFail());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Level updated.')]);

        return back();
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
