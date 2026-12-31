<?php

namespace App\Modules\Learning\Actions;

use App\Models\User;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Services\ProgressReader;

class EnrollInCourse
{
    public function __construct(private readonly ProgressReader $progress) {}

    public function handle(User $user, Course $course): CourseEnrollment
    {
        $enrollment = CourseEnrollment::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['enrolled_at' => now()],
        );

        $this->progress->forget($user);

        return $enrollment;
    }
}
