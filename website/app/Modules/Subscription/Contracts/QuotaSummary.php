<?php

namespace App\Modules\Subscription\Contracts;

use Carbon\CarbonImmutable;

final readonly class QuotaSummary
{
    /** Bagian kuota yang tersisa saat pengguna diperingatkan. */
    public const float LOW = 0.2;

    public function __construct(
        public int $granted,
        public int $used,
        public int $reserved,
        public ?CarbonImmutable $endsAt,
        public bool $needsVerification,
    ) {}

    public function available(): int
    {
        return $this->granted - $this->used - $this->reserved;
    }

    public function isLow(): bool
    {
        return $this->granted > 0 && $this->available() + $this->reserved <= $this->granted * self::LOW;
    }

    /** @return array{granted_seconds: int, used_seconds: int, reserved_seconds: int, available_seconds: int, is_low: bool, needs_verification: bool, ends_at: string|null} */
    public function toArray(): array
    {
        return [
            'granted_seconds' => $this->granted,
            'used_seconds' => $this->used,
            'reserved_seconds' => $this->reserved,
            'available_seconds' => $this->available(),
            'is_low' => $this->isLow(),
            'needs_verification' => $this->needsVerification,
            'ends_at' => $this->endsAt?->toIso8601ZuluString(),
        ];
    }
}
