<?php

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Data\IssuedTokens;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property IssuedTokens $resource */
class TokenResource extends JsonResource
{
    /** @return array{access_token: string, access_expires_at: string, refresh_token: string, refresh_expires_at: string, session_id: string} */
    public function toArray(Request $request): array
    {
        return [
            'access_token' => $this->resource->accessToken,
            'access_expires_at' => $this->resource->accessExpiresAt->toIso8601ZuluString(),
            'refresh_token' => $this->resource->refreshToken,
            'refresh_expires_at' => $this->resource->session->expires_at->toIso8601ZuluString(),
            'session_id' => $this->resource->session->public_id,
        ];
    }
}
