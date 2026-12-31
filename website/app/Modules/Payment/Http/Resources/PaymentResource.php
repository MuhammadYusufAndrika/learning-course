<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Payment\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PaymentTransaction */
class PaymentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            /** Nomor yang juga tampil di Midtrans. Sebutkan ini saat meminta bantuan. */
            'order_id' => $this->order_id,
            'plan' => ['code' => $this->plan_code, 'name' => $this->plan_name],
            'kind' => $this->kind->value,
            'amount' => $this->amount,
            'refunded_amount' => $this->refunded_amount,
            'currency' => $this->currency,
            'status' => $this->status->value,
            /** Cara bayar menurut gateway, misalnya `qris`. Null sebelum dipilih. */
            'method' => $this->method,
            /** Buka di browser. Null jika tagihannya tidak bisa dibayar lagi. */
            'checkout_url' => $this->resource->isPayable() ? $this->checkout_url : null,
            'created_at' => $this->created_at->toIso8601ZuluString(),
            'expires_at' => $this->expires_at->toIso8601ZuluString(),
            'paid_at' => $this->paid_at?->toIso8601ZuluString(),
        ];
    }
}
