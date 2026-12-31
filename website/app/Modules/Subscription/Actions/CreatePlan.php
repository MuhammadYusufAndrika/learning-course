<?php

namespace App\Modules\Subscription\Actions;

use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;

class CreatePlan
{
    /**
     * @param  array{name: string, price: int, ai_quota_seconds: int, is_active: bool}  $plan
     * @param  array<string, bool|int|null>  $features
     */
    public function handle(string $code, array $plan, array $features): SubscriptionPlan
    {
        return DB::transaction(function () use ($code, $plan, $features): SubscriptionPlan {
            $created = SubscriptionPlan::create([...$plan, 'code' => $code, 'version' => 1, 'currency' => 'IDR', 'billing_interval' => 'month']);
            $created->saveFeatures($features);

            return $created;
        });
    }
}
