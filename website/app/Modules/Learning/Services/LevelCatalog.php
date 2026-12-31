<?php

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Models\CefrLevel;

class LevelCatalog
{
    /** @var array<int, string>|null */
    private ?array $codes = null;

    /** @return array<int, string> kode menurut id, dari level termudah */
    public function codes(): array
    {
        return $this->codes ??= CefrLevel::query()->active()->pluck('code', 'id')->all();
    }

    public function currentCode(User $user): ?string
    {
        return $this->codes()[$user->profile->current_cefr_level_id ?? 0] ?? null;
    }

    public function choose(User $user, CefrLevel $level): void
    {
        $user->profile()->updateOrCreate([], ['current_cefr_level_id' => $level->id]);
        $user->unsetRelation('profile');
    }
}
