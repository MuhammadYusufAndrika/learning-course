<?php

namespace App\Modules\Payment\Enums;

/** Alasan sebuah transaksi perlu dilihat Finance. */
enum PaymentProblem: string
{
    /** Kartu ditahan untuk diperiksa di dashboard Midtrans. */
    case Challenge = 'challenge';
    /** Jumlah atau mata uang di gateway berbeda dari tagihan. Paket tidak diaktifkan. */
    case Mismatch = 'mismatch';
    case Chargeback = 'chargeback';
    case GatewayError = 'gateway_error';
}
