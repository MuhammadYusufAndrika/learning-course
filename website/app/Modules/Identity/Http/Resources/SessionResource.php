<?php

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UserSession */
class SessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'device_name' => $this->device_name,
            'platform' => $this->platform,
            'is_current' => $this->access_token_id !== null
                && $this->access_token_id === $request->user()?->currentAccessToken()->getKey(),
            'last_used_at' => $this->last_used_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
