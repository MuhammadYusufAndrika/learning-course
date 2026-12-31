<?php

namespace App\Modules\Identity\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->email_verified_at !== null,
            'locale' => $this->locale,
            'timezone' => $this->timezone,
            /** `travel`, `work`, `study`, `exam`, `family`, `hobby`, atau null jika belum dipilih. */
            'learning_goal' => $this->profile?->learning_goal,
            'daily_goal_minutes' => (int) ($this->profile->daily_goal_minutes ?? 15),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
