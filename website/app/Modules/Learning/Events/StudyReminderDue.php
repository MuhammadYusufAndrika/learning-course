<?php

namespace App\Modules\Learning\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Siswa yang belakangan aktif belum belajar hari ini, dan harinya hampir selesai. */
final readonly class StudyReminderDue
{
    use Dispatchable;

    public function __construct(public int $userId, public int $streakDays) {}
}
