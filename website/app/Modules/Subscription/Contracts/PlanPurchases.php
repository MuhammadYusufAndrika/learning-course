<?php

namespace App\Modules\Subscription\Contracts;

use App\Models\User;
use App\Support\Api\ApiException;

/** Yang dibutuhkan modul Payment dari langganan. Harga selalu dari sini, tidak pernah dari klien. */
interface PlanPurchases
{
    /** @throws ApiException `plan_unavailable` atau `already_subscribed` */
    public function quote(User $user, string $planCode): PurchaseQuote;

    /**
     * Memulai atau menjadwalkan periode yang sudah dibayar, beserta hak dan kuotanya.
     * Panggil di dalam transaksi yang juga menandai pembayarannya sudah dipakai.
     */
    public function start(int $userId, int $planId): StartedPeriod;

    /** Mencabut hak dan sisa kuota dari periode yang uangnya dikembalikan. */
    public function refund(int $subscriptionId): void;
}
