<?php

namespace App\Modules\Conversation\Models;

use App\Modules\Conversation\Enums\ConversationMode;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property ConversationMode $mode
 * @property list<string>|null $goals
 * @property bool $is_active
 */
#[Unguarded]
class AiScenario extends Model
{
    use HasPublicId, SoftDeletes;

    /** @param Builder<$this> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  array<int, string>  $levels  kode level menurut id, dari yang termudah
     * @return list<string> kode level yang cocok dengan skenario ini
     */
    public function levelCodes(array $levels): array
    {
        $ids = array_keys($levels);
        $from = (int) array_search($this->cefr_min_id, $ids, true);
        $to = (int) array_search($this->cefr_max_id, $ids, true);

        return array_slice(array_values($levels), $from, max(0, $to - $from + 1));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['mode' => ConversationMode::class, 'goals' => 'array', 'is_active' => 'boolean'];
    }
}
