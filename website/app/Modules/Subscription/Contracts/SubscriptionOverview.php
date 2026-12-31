<?php

namespace App\Modules\Subscription\Contracts;

use App\Models\User;

/** Paket yang berlaku sekarang, untuk ditampilkan. Untuk memeriksa hak, pakai EntitlementGate. */
interface SubscriptionOverview
{
    /**
     * @return array{
     *     plan: array{code: string, name: string}, is_paid: bool, status: string|null,
     *     starts_at: string|null, ends_at: string|null, paid_until: string|null, is_canceled: bool,
     *     source: string|null, is_auto_renewing: bool, renews_as: array{code: string, name: string}|null,
     *     next: array{plan: array{code: string, name: string}, starts_at: string, ends_at: string}|null
     * }
     */
    public function of(User $user): array;
}
