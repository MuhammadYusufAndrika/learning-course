<?php

namespace App\Modules\Subscription\Contracts;

use App\Modules\Subscription\Enums\PurchaseKind;
use Carbon\CarbonImmutable;

/** Apa yang didapat pengguna jika ia membayar paket ini sekarang. */
final readonly class PurchaseQuote
{
    public function __construct(
        public int $planId,
        public string $planCode,
        public string $planName,
        public int $price,
        public string $currency,
        public int $quotaSeconds,
        public PurchaseKind $kind,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        /** Paket yang berjalan, jika ada. */
        public ?string $currentPlanName,
        /** Hanya untuk upgrade: akhir periode lama dan sisa menit yang hangus (D-05). */
        public ?CarbonImmutable $forfeitedUntil,
        public int $forfeitedSeconds,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'plan' => ['code' => $this->planCode, 'name' => $this->planName, 'ai_quota_seconds' => $this->quotaSeconds],
            'price' => $this->price,
            'currency' => $this->currency,
            'kind' => $this->kind->value,
            'starts_at' => $this->startsAt->toIso8601ZuluString(),
            'ends_at' => $this->endsAt->toIso8601ZuluString(),
            'current_plan' => $this->currentPlanName,
            'forfeited_until' => $this->forfeitedUntil?->toIso8601ZuluString(),
            'forfeited_seconds' => $this->forfeitedSeconds,
        ];
    }
}
