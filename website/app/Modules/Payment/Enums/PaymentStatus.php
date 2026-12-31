<?php

namespace App\Modules\Payment\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Failed = 'failed';
    case Canceled = 'canceled';
    case Expired = 'expired';
    case Paid = 'paid';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    /**
     * Status hanya bergerak maju, karena pemberitahuan gateway bisa datang terlambat atau tidak urut.
     * Uang yang masuk setelah tagihannya dianggap gagal atau kedaluwarsa tetap diterima.
     */
    public function canBecome(self $next): bool
    {
        return $next->rank() > $this->rank();
    }

    /** Uangnya pernah diterima. */
    public function isPaid(): bool
    {
        return $this->rank() >= self::Paid->rank();
    }

    /** @return list<self> */
    public static function received(): array
    {
        return [self::Paid, self::PartiallyRefunded, self::Refunded];
    }

    private function rank(): int
    {
        return match ($this) {
            self::Pending => 0,
            self::Failed, self::Canceled, self::Expired => 1,
            self::Paid => 2,
            self::PartiallyRefunded => 3,
            self::Refunded => 4,
        };
    }
}
