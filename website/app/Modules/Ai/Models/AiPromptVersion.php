<?php

namespace App\Modules\Ai\Models;

use App\Modules\Ai\Enums\PromptStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * Isi versi yang pernah aktif tidak diubah lagi, supaya percakapan lama bisa ditelusuri.
 *
 * @property PromptStatus $status
 * @property CarbonImmutable|null $activated_at
 * @property CarbonImmutable|null $created_at
 */
#[Unguarded]
class AiPromptVersion extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => PromptStatus::class, 'activated_at' => 'datetime'];
    }
}
