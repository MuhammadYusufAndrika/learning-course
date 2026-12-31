<?php

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Enums\AccessTier;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Subscription\Contracts\EntitlementGate;
use App\Modules\Subscription\Enums\Feature;
use App\Support\Api\ApiException;

class LessonAccess
{
    /** @var array<int, int|null> */
    private array $firstLesson = [];

    public function __construct(private readonly EntitlementGate $entitlements) {}

    /** Lesson pertama setiap course selalu terbuka sebagai contoh (usulan D-08). */
    public function isLocked(?User $user, Lesson $lesson): bool
    {
        $course = $lesson->module?->course;
        $premium = $lesson->access_tier === AccessTier::Premium || $course?->access_tier === AccessTier::Premium;

        return $premium
            && $lesson->id !== $this->firstLessonId((int) $course?->id)
            && ! ($user !== null && $this->entitlements->allows($user, Feature::PremiumLessons));
    }

    public function ensureOpen(User $user, Lesson $lesson): void
    {
        if ($this->isLocked($user, $lesson)) {
            throw new ApiException('entitlement_required', 403, __('This lesson is part of a paid plan.'));
        }
    }

    private function firstLessonId(int $courseId): ?int
    {
        return $this->firstLesson[$courseId] ??= Lesson::query()->visible()
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->where('modules.course_id', $courseId)
            ->orderBy('modules.sort_order')->orderBy('modules.id')
            ->orderBy('lessons.sort_order')->orderBy('lessons.id')
            ->value('lessons.id');
    }
}
