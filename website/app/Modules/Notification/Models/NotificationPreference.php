<?php

namespace App\Modules\Notification\Models;

use App\Modules\Notification\Enums\NotificationType;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property NotificationType $type
 * @property bool $email
 * @property bool $push
 */
#[Unguarded]
class NotificationPreference extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => NotificationType::class, 'email' => 'boolean', 'push' => 'boolean'];
    }
}
