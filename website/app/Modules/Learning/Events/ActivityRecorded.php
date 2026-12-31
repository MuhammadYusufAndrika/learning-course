<?php

namespace App\Modules\Learning\Events;

use App\Modules\Learning\Enums\ActivityType;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Satu kegiatan belajar sudah tersimpan. */
final readonly class ActivityRecorded implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /** @param string $localDate tanggal menurut zona waktu siswa */
    public function __construct(public int $userId, public ActivityType $type, public string $localDate) {}
}
