<?php

namespace App\Modules\Learning\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Course baru di level siswa ini. */
final readonly class NewCourseAvailable
{
    use Dispatchable;

    public function __construct(public int $userId, public string $courseId, public string $title, public string $level) {}
}
