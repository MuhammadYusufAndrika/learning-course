<?php

namespace App\Modules\Subscription\Enums;

enum PurchaseKind: string
{
    case New = 'new';
    /** Paket yang sama, menyambung dari akhir periode. */
    case Renewal = 'renewal';
    /** Berlaku seketika. Sisa hari dan menit paket lama hangus (D-05). */
    case Upgrade = 'upgrade';
    /** Mulai setelah periode sekarang berakhir. */
    case Downgrade = 'downgrade';
}
