<?php

namespace App\Modules\Learning\Actions;

use App\Models\User;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Services\LessonAccess;

class OpenLesson
{
    public function __construct(
        private readonly LessonAccess $access,
        private readonly EnrollInCourse $enroll,
        private readonly RecordStudyTime $studyTime,
    ) {}

    /** Membuka lesson otomatis mendaftarkan siswa ke course-nya. */
    public function handle(User $user, Lesson $lesson): void
    {
        $this->access->ensureOpen($user, $lesson);

        LessonProgress::updateOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            ['last_viewed_at' => now()],
        );

        $this->enroll->handle($user, $lesson->module()->firstOrFail()->course()->firstOrFail())
            ->update(['last_lesson_id' => $lesson->id]);

        $this->studyTime->start($user);
    }
}
