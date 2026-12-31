<?php

namespace App\Modules\Learning\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Learning\Contracts\PracticeCatalog;
use App\Modules\Learning\Contracts\Rewards;
use App\Modules\Learning\Http\Requests\LevelRequest;
use App\Modules\Learning\Http\Resources\CourseResource;
use App\Modules\Learning\Http\Resources\LessonSummaryResource;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Learning\Services\DashboardReader;
use App\Modules\Learning\Services\LevelCatalog;
use App\Modules\Learning\Services\ProgressReader;
use App\Modules\Learning\Services\VocabularyBrowser;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Contracts\SubscriptionOverview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function __construct(
        private readonly ProgressReader $progress,
        private readonly DashboardReader $dashboard,
        private readonly PracticeCatalog $practice,
        private readonly VocabularyBrowser $vocabulary,
        private readonly SubscriptionOverview $subscriptions,
        private readonly AiQuota $quota,
        private readonly Rewards $rewards,
    ) {}

    /** Ringkasan belajar, progress tiap course, dan riwayat kegiatan. */
    public function progress(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => [
            'summary' => $this->progress->summary($user),
            'practice' => $this->practice->stats($user),
            'vocabulary' => $this->vocabulary->stats($user),
            'rewards' => $this->rewards->summary($user),
            'courses' => CourseResource::collection($this->dashboard->enrolledCourses($user)),
            'activities' => $this->dashboard->activities($user, 20),
        ]]);
    }

    /** Isi beranda siswa. */
    public function dashboard(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $next = $this->dashboard->nextLesson($user);

        return response()->json(['data' => [
            'summary' => $this->progress->summary($user),
            'next_lesson' => $next === null ? null : new LessonSummaryResource($next),
            'recommended_lessons' => LessonSummaryResource::collection($this->dashboard->recommended($user, $next)),
            'latest_assessment' => $this->practice->stats($user)['latest_assessment'],
            'vocabulary' => $this->vocabulary->stats($user),
            'activities' => $this->dashboard->activities($user, 5),
            'rewards' => $this->rewards->summary($user),
            'subscription' => $this->subscriptions->of($user),
            'ai_quota' => $this->quota->summary($user)->toArray(),
        ]]);
    }

    /** Memilih level belajar. */
    public function level(LevelRequest $request, LevelCatalog $levels): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $levels->choose($user, CefrLevel::where('code', $request->string('level')->toString())->firstOrFail());

        return response()->json(['data' => ['current_level' => $levels->currentCode($user)]]);
    }
}
