<?php

namespace App\Modules\Subscription\Contracts;

use App\Modules\Subscription\Enums\StoreAccess;
use Carbon\CarbonImmutable;

/** Keadaan satu langganan store menurut store itu sendiri. */
final readonly class StorePeriod
{
    /**
     * @param  string  $source  `google` atau `apple`
     * @param  bool  $isNewPayment  ada pembayaran yang belum pernah dipakai untuk satu periode
     * @param  string|null  $nextPlanCode  paket mulai perpanjangan berikutnya, jika berbeda
     */
    public function __construct(
        public string $source,
        public string $planCode,
        public StoreAccess $access,
        public CarbonImmutable $endsAt,
        public bool $isRenewing,
        public bool $isNewPayment,
        public ?string $nextPlanCode = null,
        public bool $isRefunded = false,
    ) {}
}
