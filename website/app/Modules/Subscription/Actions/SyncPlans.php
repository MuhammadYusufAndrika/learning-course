<?php

namespace App\Modules\Subscription\Actions;

use App\Modules\Subscription\Enums\Feature;
use App\Modules\Subscription\Models\SubscriptionPlan;

/** Paket awal dari PRD 6.2 dan batas D-08. Paket yang sudah ada tidak diubah. */
class SyncPlans
{
    /** @var array<string, array{name: string, price: int, ai_quota_seconds: int}> */
    private const array PLANS = [
        'free' => ['name' => 'Free', 'price' => 0, 'ai_quota_seconds' => 300],
        'basic' => ['name' => 'Basic', 'price' => 49_000, 'ai_quota_seconds' => 1_800],
        'pro' => ['name' => 'Pro', 'price' => 99_000, 'ai_quota_seconds' => 4_500],
        'premium' => ['name' => 'Premium', 'price' => 199_000, 'ai_quota_seconds' => 9_000],
    ];

    public function handle(): void
    {
        foreach (self::PLANS as $code => $plan) {
            if (! SubscriptionPlan::where('code', $code)->exists()) {
                SubscriptionPlan::create([...$plan, 'code' => $code, 'version' => 1, 'currency' => 'IDR', 'billing_interval' => $code === 'free' ? null : 'month']);
            }

            SubscriptionPlan::where('code', $code)->doesntHave('features')->get()
                ->each(fn (SubscriptionPlan $version) => $version->saveFeatures(self::features($code)));
        }
    }

    /** @return array<string, bool|int|null> */
    private static function features(string $code): array
    {
        $paid = $code !== 'free';
        $full = in_array($code, ['pro', 'premium'], true);

        return [
            Feature::PremiumLessons->value => $paid,
            Feature::ExerciseDailyLimit->value => $paid ? null : 10,
            Feature::PremiumAssessments->value => $paid,
            Feature::ConversationHistory->value => $paid ? null : 3,
            Feature::AdvancedEvaluations->value => $full ? null : ($paid ? 2 : 0),
            Feature::FullAnalytics->value => $full,
        ];
    }
}
