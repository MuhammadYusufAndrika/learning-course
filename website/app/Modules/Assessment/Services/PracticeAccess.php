<?php

namespace App\Modules\Assessment\Services;

use App\Models\User;
use App\Modules\Assessment\Enums\AssessmentType;
use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Assessment\Models\ExerciseAttempt;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Modules\Learning\Enums\AccessTier;
use App\Modules\Learning\Enums\PublishStatus;
use App\Modules\Subscription\Contracts\EntitlementGate;
use App\Modules\Subscription\Enums\Feature;
use App\Support\Api\ApiException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class PracticeAccess
{
    public function __construct(
        private readonly LearningGateway $learning,
        private readonly EntitlementGate $entitlements,
    ) {}

    public function exerciseIsLocked(?User $user, Exercise $exercise): bool
    {
        return $exercise->access_tier === AccessTier::Premium
            && ! ($user !== null && $this->entitlements->allows($user, Feature::PremiumLessons));
    }

    public function assessmentIsLocked(?User $user, Assessment $assessment): bool
    {
        return $assessment->type !== AssessmentType::Placement
            && $assessment->access_tier === AccessTier::Premium
            && ! ($user !== null && $this->entitlements->allows($user, Feature::PremiumAssessments));
    }

    /** Latihan di dalam lesson mengikuti akses lesson-nya. */
    public function ensureExerciseOpen(User $user, Exercise $exercise): void
    {
        $this->ensurePublished($exercise);

        if ($exercise->lesson_id !== null) {
            $this->learning->ensureLessonOpen($user, $exercise->lesson_id);
        }

        if ($this->exerciseIsLocked($user, $exercise)) {
            throw new ApiException('entitlement_required', 403, __('This exercise is part of a paid plan.'));
        }
    }

    public function ensureAssessmentVisible(Assessment $assessment): void
    {
        $this->ensurePublished($assessment);

        if (($assessment->course_id !== null && ! $this->learning->courseIsVisible($assessment->course_id))
            || ($assessment->module_id !== null && ! $this->learning->moduleIsVisible($assessment->module_id))) {
            throw (new ModelNotFoundException)->setModel($assessment::class);
        }
    }

    public function ensureAssessmentOpen(User $user, Assessment $assessment): void
    {
        $this->ensureAssessmentVisible($assessment);

        if ($this->assessmentIsLocked($user, $assessment)) {
            throw new ApiException('entitlement_required', 403, __('This test is part of a paid plan.'));
        }
    }

    public function ensureAttemptsLeft(User $user, Exercise $exercise): void
    {
        $submitted = $exercise->attempts()->where('user_id', $user->id)->where('status', AttemptStatus::Submitted)->count();

        if ($exercise->max_attempts !== null && $submitted >= $exercise->max_attempts) {
            throw new ApiException('attempts_exhausted', 409, __('You have used every attempt.'));
        }

        $limit = $this->entitlements->limit($user, Feature::ExerciseDailyLimit);

        if ($limit !== null && ExerciseAttempt::where('user_id', $user->id)
            ->where('started_at', '>=', CarbonImmutable::now($user->timezone)->startOfDay()->utc())->count() >= $limit) {
            throw new ApiException('daily_limit_reached', 403, __('You have reached today\'s exercise limit.'));
        }
    }

    private function ensurePublished(Exercise|Assessment $model): void
    {
        if ($model->status !== PublishStatus::Published) {
            throw (new ModelNotFoundException)->setModel($model::class);
        }
    }
}
