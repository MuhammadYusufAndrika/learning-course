<?php

namespace App\Modules\Ai\Models;

use App\Modules\Ai\Enums\ProviderKind;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu pilihan penyedia untuk satu kegunaan. API key tidak disimpan di sini, hanya di .env.
 *
 * @property ProviderKind $kind
 * @property array<string, mixed>|null $settings
 * @property bool $is_active
 */
#[Unguarded]
class AiProvider extends Model
{
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function isConfigured(): bool
    {
        return (string) config("ai.keys.{$this->driver}") !== '';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['kind' => ProviderKind::class, 'settings' => 'array', 'is_active' => 'boolean'];
    }
}
