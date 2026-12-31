<?php

namespace App\Modules\Payment\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * Produk di store untuk satu paket. Harganya diatur di store.
 *
 * @property string $plan_code
 * @property bool $is_active
 */
#[Unguarded]
class StoreProduct extends Model
{
    /** Produk yang dijual sekarang untuk satu paket. Produk lama dinonaktifkan, tidak dihapus. */
    public static function sell(string $planCode, string $store, ?string $productId, ?string $basePlanId): void
    {
        self::where('plan_code', $planCode)->where('store', $store)->update(['is_active' => false]);

        if ($productId !== null && $basePlanId !== null) {
            self::updateOrCreate(
                ['store' => $store, 'product_id' => $productId, 'base_plan_id' => $basePlanId],
                ['plan_code' => $planCode, 'is_active' => true],
            );
        }
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
