<?php

namespace App\Modules\Conversation\Contracts;

use App\Models\User;
use Carbon\CarbonImmutable;

interface ConversationHistory
{
    /** @return array{count: int, seconds: int} percakapan yang selesai */
    public function usage(User $user, CarbonImmutable $since): array;

    /** @return array<string, int> nilai rata-rata tiap kemampuan; kosong jika belum ada penilaian */
    public function skills(User $user, CarbonImmutable $since): array;
}
