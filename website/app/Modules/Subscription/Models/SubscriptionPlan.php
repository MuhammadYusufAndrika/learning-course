<?php

namespace App\Modules\Subscription\Models;

use App\Modules\Subscription\Enums\Feature;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Harga, kuota, dan fitur satu versi tidak pernah berubah. Mengubahnya membuat versi baru,
 * sehingga langganan lama tetap memakai isi yang dibelinya (PRD 10.5).
 *
 * @property int $price
 * @property int $ai_quota_seconds
 * @property bool $is_active
 */
#[Unguarded]
class SubscriptionPlan extends Model
{
    use HasPublicId;

    public const string FREE = 'free';

    /** Versi yang sedang dijual. */
    public static function current(string $code): self
    {
        return self::where('code', $code)->where('is_active', true)->orderByDesc('version')->firstOrFail();
    }

    /** @return Collection<int, self> paket berbayar yang dijual, dari yang termurah */
    public static function forSale(): Collection
    {
        return self::with('features')->where('is_active', true)->where('price', '>', 0)->orderBy('price')->get();
    }

    /** @return Collection<int, self> versi terbaru tiap paket, termasuk yang tidak dijual */
    public static function latestVersions(): Collection
    {
        return self::with('features')
            ->whereIn('id', self::query()->select(DB::raw('MAX(id)'))->groupBy('code'))
            ->orderBy('price')->get();
    }

    /** @return HasMany<SubscriptionFeature, $this> */
    public function features(): HasMany
    {
        return $this->hasMany(SubscriptionFeature::class);
    }

    /** @return array<string, bool|int|null> semua fitur, termasuk yang belum disimpan untuk versi ini */
    public function featureValues(): array
    {
        $values = [];

        foreach (Feature::cases() as $feature) {
            $row = $this->features->firstWhere('feature_code', $feature);
            $values[$feature->value] = $row === null ? $feature->none() : $row->value;
        }

        return $values;
    }

    /** @param array<string, bool|int|null> $values */
    public function saveFeatures(array $values): void
    {
        foreach ($values as $code => $value) {
            $this->features()->updateOrCreate(['feature_code' => $code], ['value' => $value]);
        }

        $this->unsetRelation('features');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
