<?php

namespace App\Modules\Payment\Enums;

enum RefundStatus: string
{
    /** Diajukan Finance, menunggu keputusan Super Admin. */
    case Requested = 'requested';
    /** Disetujui, jawaban gateway belum diterima. */
    case Processing = 'processing';
    case Completed = 'completed';
    /** Ditolak gateway. Bisa dicoba lagi. */
    case Failed = 'failed';
    case Rejected = 'rejected';

    /** @return list<self> yang jumlahnya sudah dikembalikan atau masih mungkin dikembalikan */
    public static function counted(): array
    {
        return [self::Requested, self::Processing, self::Completed, self::Failed];
    }
}
