<?php

namespace App\Modules\Notification\Models;

use App\Modules\Notification\Enums\NotificationType;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * Isi pemberitahuan. Teksnya ditulis dalam bahasa penerima saat dibuat.
 *
 * @property NotificationType $type
 * @property array{path?: string}|null $data
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
class Notification extends Model
{
    use HasPublicId;

    public const UPDATED_AT = null;

    public function path(): string
    {
        return $this->data['path'] ?? '/notifications';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => NotificationType::class, 'data' => 'array'];
    }
}
