<?php

namespace App\Modules\Learning\Actions;

use App\Models\User;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use Illuminate\Support\Facades\Cache;

/** Durasi dari klien hanya dipercaya sebatas waktu nyata sejak laporan sebelumnya. */
class RecordStudyTime
{
    private const int MAX_PER_REPORT = 120;

    public function __construct(private readonly RecordActivity $activity) {}

    public function start(User $user): void
    {
        Cache::put($this->key($user), now()->getTimestamp(), now()->addHours(2));
    }

    /** @return int detik yang diterima */
    public function report(User $user, Lesson $lesson, int $seconds): int
    {
        // Satu jam per pengguna, jadi beberapa tab tidak menggandakan waktu belajar.
        $last = Cache::get($this->key($user));
        $this->start($user);

        // Redis mengembalikan angka sebagai string.
        $accepted = is_numeric($last) ? max(0, min($seconds, now()->getTimestamp() - (int) $last, self::MAX_PER_REPORT)) : 0;

        if ($accepted > 0) {
            LessonProgress::where('user_id', $user->id)->where('lesson_id', $lesson->id)->increment('seconds_spent', $accepted);
            $this->activity->handle($user, ActivityType::StudyTime, 'lesson', $lesson->id, $accepted);
        }

        return $accepted;
    }

    private function key(User $user): string
    {
        return "learning:study-clock:{$user->id}";
    }
}
