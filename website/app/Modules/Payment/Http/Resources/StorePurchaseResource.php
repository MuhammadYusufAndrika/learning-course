<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Payment\Models\StoreTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StoreTransaction */
class StorePurchaseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'store' => $this->store,
            'plan_code' => $this->product->plan_code,
            /** `pending`, `active`, `grace`, `canceled`, `on_hold`, `paused`, atau `expired`. */
            'state' => $this->state->value,
            'expires_at' => $this->expires_at?->toIso8601ZuluString(),
            'is_renewing' => $this->is_renewing,
        ];
    }
}
