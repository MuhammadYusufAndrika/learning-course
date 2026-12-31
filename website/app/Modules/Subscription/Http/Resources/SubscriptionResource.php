<?php

namespace App\Modules\Subscription\Http\Resources;

use App\Modules\Subscription\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Subscription */
class SubscriptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'plan' => ['code' => $this->plan->code, 'name' => $this->plan->name],
            'status' => $this->status->value,
            /** Tempat membeli: `web`, `google`, atau `apple`. */
            'source' => $this->source,
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'ends_at' => $this->ends_at->toIso8601ZuluString(),
        ];
    }
}
