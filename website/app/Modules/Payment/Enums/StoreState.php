<?php

namespace App\Modules\Payment\Enums;

use App\Modules\Subscription\Enums\StoreAccess;

/** Status pembelian di store. */
enum StoreState: string
{
    /** Belum dibayar, misalnya menunggu bayar tunai di toko. */
    case Pending = 'pending';
    case Active = 'active';
    /** Penagihan gagal, akses masih dibuka selama masa tenggang. */
    case Grace = 'grace';
    /** Tidak diperpanjang lagi. Aksesnya sampai tanggal akhir. */
    case Canceled = 'canceled';
    case OnHold = 'on_hold';
    case Paused = 'paused';
    case Expired = 'expired';

    public function access(): StoreAccess
    {
        return match ($this) {
            self::Active, self::Canceled => StoreAccess::Active,
            self::Grace => StoreAccess::PastDue,
            default => StoreAccess::None,
        };
    }

    /** @return list<self> status yang masih bisa berubah menjadi periode baru */
    public static function open(): array
    {
        return [self::Pending, self::Active, self::Grace, self::Canceled, self::OnHold, self::Paused];
    }
}
