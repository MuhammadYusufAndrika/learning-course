<?php

namespace App\Modules\Learning\Contracts;

use App\Models\User;
use App\Modules\Learning\Enums\ActivityType;
use Carbon\CarbonImmutable;

/** Riwayat belajar untuk modul yang menghitungnya, misalnya Analytics. Tanggal selalu menurut zona waktu siswa. */
interface LearningHistory
{
    /** @return list<array{type: ActivityType, subject_type: string, subject_id: int, at: CarbonImmutable}> tiap materi sekali, dengan waktu pertamanya */
    public function finished(User $user, ?string $since = null): array;

    /** @return array<string, int> detik belajar menurut tanggal, hanya hari yang terisi */
    public function secondsByDay(User $user, ?string $since = null): array;

    /** @return list<string> hari yang dihitung untuk streak, dari yang terlama */
    public function studyDays(User $user): array;

    public function dailyGoalSeconds(User $user): int;

    /** @return array{lessons_completed: int, grammar_lessons_completed: int, conversations_completed: int, words_mastered: int} */
    public function milestones(User $user): array;

    /** @return array<string, array{completed: int, total: int}> lesson terbit yang selesai menurut kode level */
    public function levelProgress(User $user): array;

    /** @return array<int, int> jumlah kartu menurut kotak review, dari kata baru sampai yang dikuasai */
    public function vocabularyBoxes(User $user): array;
}
