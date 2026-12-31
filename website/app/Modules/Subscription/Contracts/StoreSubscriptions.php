<?php

namespace App\Modules\Subscription\Contracts;

use App\Models\User;
use App\Support\Api\ApiException;

/** Yang dibutuhkan modul Payment untuk langganan yang diatur oleh store. */
interface StoreSubscriptions
{
    /**
     * Menyamakan langganan dengan keadaan di store. Aman dipanggil berulang.
     *
     * @param  int|null  $subscriptionId  periode terakhir dari pembelian yang sama, atau dari pembelian yang digantikannya
     *
     * @throws ApiException `already_subscribed` jika paket lain sedang berjalan
     */
    public function apply(int $userId, ?int $subscriptionId, StorePeriod $period): AppliedPeriod;

    /**
     * Yang terjadi jika pengguna membeli tiap paket lewat store.
     *
     * @return array{blocked_by: string|null, actions: array<string, string>} `blocked_by` berisi `web`, `google`, `apple`, atau `suspended`; `actions` berisi `buy`, `current`, `upgrade`, atau `downgrade` menurut kode paket
     */
    public function storeOptions(User $user, string $source): array;
}
