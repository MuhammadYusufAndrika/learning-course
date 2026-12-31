<?php

namespace App\Modules\Subscription\Contracts;

use App\Models\User;
use App\Support\Api\ApiException;

/** Kuota percakapan AI dalam detik. Aturannya di docs/ai-quota-management.md. */
interface AiQuota
{
    public function summary(User $user): QuotaSummary;

    /** @throws ApiException `quota_insufficient` jika sisanya kurang dari $minimum */
    public function ensure(User $user, int $minimum): void;

    /**
     * Menahan kuota sebelum percakapan dimulai.
     *
     * @return int detik yang ditahan, paling banyak $limit
     *
     * @throws ApiException `quota_insufficient` jika sisanya kurang dari $minimum
     */
    public function reserve(User $user, int $sessionId, int $minimum, int $limit): int;

    /**
     * Mengembalikan yang ditahan lalu memotong pemakaian nyata. Panggilan kedua tidak memotong lagi.
     *
     * @return int detik yang dipotong
     */
    public function settle(int $sessionId, int $seconds): int;
}
