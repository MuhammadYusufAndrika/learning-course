<?php

namespace App\Modules\Subscription\Enums;

enum SubscriptionStatus: string
{
    /** Sudah dibayar, mulai setelah periode sekarang berakhir. */
    case Pending = 'pending';
    case Active = 'active';
    /** Store gagal menagih perpanjangan, dan masa tenggangnya masih berjalan. */
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Expired = 'expired';
    case Canceled = 'canceled';
    case Refunded = 'refunded';

    /** @return list<self> harus sama dengan kolom `running_user_id` */
    public static function running(): array
    {
        return [self::Active, self::PastDue, self::Suspended];
    }

    public function isOver(): bool
    {
        return in_array($this, [self::Expired, self::Canceled, self::Refunded], true);
    }
}
