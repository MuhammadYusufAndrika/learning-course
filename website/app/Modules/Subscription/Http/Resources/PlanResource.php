<?php

namespace App\Modules\Subscription\Http\Resources;

use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SubscriptionPlan */
class PlanResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            /** Dalam satuan terkecil mata uangnya. Rupiah tidak memakai sen. */
            'price' => $this->price,
            'currency' => $this->currency,
            /** `month`, atau null untuk paket Free. */
            'billing_interval' => $this->billing_interval,
            /** Untuk paket Free diberikan sekali per akun, bukan setiap bulan. */
            'ai_quota_seconds' => $this->ai_quota_seconds,
            /**
             * Nilai tiap fitur. Untuk batas berupa angka, null berarti tanpa batas.
             *
             * @var array<string, bool|int|null>
             */
            'features' => $this->resource->featureValues(),
        ];
    }
}
