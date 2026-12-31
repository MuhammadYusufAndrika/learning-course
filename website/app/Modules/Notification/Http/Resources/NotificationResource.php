<?php

namespace App\Modules\Notification\Http\Resources;

use App\Modules\Notification\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UserNotification */
class NotificationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'type' => $this->notification->type->value,
            'title' => $this->notification->title,
            'body' => $this->notification->body,
            /** Halaman web yang berhubungan, tanpa nama domain. */
            'path' => $this->notification->path(),
            'read_at' => $this->read_at?->toIso8601ZuluString(),
            'created_at' => $this->notification->created_at->toIso8601ZuluString(),
        ];
    }
}
