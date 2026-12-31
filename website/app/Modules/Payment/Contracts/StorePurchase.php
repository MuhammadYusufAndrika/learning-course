<?php

namespace App\Modules\Payment\Contracts;

use App\Modules\Payment\Enums\StoreState;
use Carbon\CarbonImmutable;

/** Satu pembelian menurut store. */
final readonly class StorePurchase
{
    /**
     * @param  string|null  $orderId  pembayaran terakhir yang berhasil
     * @param  string|null  $accountId  penanda akun yang dititipkan aplikasi saat membeli
     * @param  string|null  $previousToken  pembelian yang digantikan oleh pembelian ini
     * @param  array{product_id: string, base_plan_id: string}|null  $next  produk mulai perpanjangan berikutnya
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public StoreState $state,
        public string $productId,
        public string $basePlanId,
        public ?CarbonImmutable $expiresAt,
        public bool $isRenewing,
        public ?string $orderId,
        public ?string $accountId,
        public ?string $previousToken,
        public bool $isAcknowledged,
        public bool $isTest,
        public ?array $next,
        public array $raw,
    ) {}
}
