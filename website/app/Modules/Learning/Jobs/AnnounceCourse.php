<?php

namespace App\Modules\Learning\Jobs;

use App\Models\User;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Learning\Events\NewCourseAvailable;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Services\LevelCatalog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

/** Memberi tahu siswa di level yang sama saat sebuah course terbit untuk pertama kalinya. */
class AnnounceCourse implements ShouldQueue
{
    use Queueable;

    /** Jeda untuk admin yang menerbitkan karena salah pencet. */
    public const int DELAY_MINUTES = 10;

    /** Yang sudah lama tidak membuka aplikasi tidak diganggu. */
    private const int ACTIVE_DAYS = 60;

    /** Diulang berarti sebagian siswa diberi tahu dua kali. */
    public int $tries = 1;

    public function __construct(public readonly int $courseId) {}

    public function handle(LevelCatalog $levels): void
    {
        $course = Course::query()->visible()->with('level')->find($this->courseId);

        if ($course === null) {
            return;
        }

        // Siswa yang belum memilih level dianggap mulai dari level termudah, sama seperti saran di beranda.
        $isFirstLevel = array_key_first($levels->codes()) === $course->cefr_level_id;

        User::where('status', UserStatus::Active)->where('last_active_at', '>=', now()->subDays(self::ACTIVE_DAYS))
            ->whereRelation('roles.permissions', 'code', 'learning.use')
            ->where(fn (Builder $query) => $query->whereRelation('profile', 'current_cefr_level_id', $course->cefr_level_id)
                ->when($isFirstLevel, fn (Builder $q) => $q->orWhereDoesntHave('profile', fn (Builder $p) => $p->whereNotNull('current_cefr_level_id'))))
            ->eachById(fn (User $user) => NewCourseAvailable::dispatch($user->id, $course->public_id, $course->title, (string) $course->level?->code));
    }
}
