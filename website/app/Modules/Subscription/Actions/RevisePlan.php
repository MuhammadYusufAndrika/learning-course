<?php

namespace App\Modules\Subscription\Actions;

use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;

class RevisePlan
{
    /**
     * Harga, kuota, atau fitur yang berubah menjadi versi baru untuk pembelian berikutnya.
     * Versi lama tetap ada karena dirujuk oleh langganan dan kuota yang sudah diberikan.
     *
     * @param  array{name?: string, price?: int, ai_quota_seconds?: int, is_active?: bool}  $changes
     * @param  array<string, bool|int|null>  $features  hanya yang ingin diubah
     */
    public function handle(string $code, array $changes, array $features = []): SubscriptionPlan
    {
        return DB::transaction(function () use ($code, $changes, $features): SubscriptionPlan {
            $latest = SubscriptionPlan::where('code', $code)->orderByDesc('version')->lockForUpdate()->firstOrFail();
            $values = $latest->featureValues();
            $wanted = [...$values, ...$features];
            $latest->fill($changes);

            if (! $latest->isDirty(['price', 'ai_quota_seconds']) && $wanted === $values) {
                $latest->save();

                return $latest;
            }

            $next = $latest->replicate(['public_id'])->fill(['version' => $latest->version + 1]);
            $next->unsetRelations()->save();
            $next->saveFeatures($wanted);
            SubscriptionPlan::whereKey($latest->id)->update(['is_active' => false]);

            return $next;
        });
    }
}
