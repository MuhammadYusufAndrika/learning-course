<?php

namespace App\Modules\Learning\Contracts;

use App\Models\User;
use App\Modules\Learning\Enums\ActivityType;

/** Pintu modul lain ke materi belajar dan progress. */
interface LearningGateway
{
    /** Gagal dengan 404 jika lesson tidak terbit, atau 403 jika paket pengguna tidak mencakupnya. */
    public function ensureLessonOpen(User $user, int $lessonId): void;

    public function courseIsVisible(int $courseId): bool;

    public function moduleIsVisible(int $moduleId): bool;

    /** @return array{id: string, title: string}|null */
    public function lessonReference(int $lessonId): ?array;

    /** @return array<int, string> kode level menurut id, dari yang termudah */
    public function levels(): array;

    /** Level yang sedang dipelajari, atau null jika belum dipilih. */
    public function currentLevel(User $user): ?string;

    /** @param int $seconds lama kegiatannya, ikut dihitung sebagai waktu belajar */
    public function recordActivity(User $user, ActivityType $type, string $subjectType, int $subjectId, int $seconds = 0): void;

    /** Menyelesaikan lesson yang syaratnya lulus latihan, jika syarat itu kini terpenuhi. */
    public function exerciseWasPassed(User $user, int $lessonId): void;
}
