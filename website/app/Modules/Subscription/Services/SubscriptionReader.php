<?php

namespace App\Modules\Subscription\Services;

use App\Models\User;
use App\Modules\Subscription\Contracts\SubscriptionOverview;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;

class SubscriptionReader implements SubscriptionOverview
{
    public function of(User $user): array
    {
        $rows = Subscription::with('plan')->where('user_id', $user->id);
        $current = (clone $rows)->covering()->first();
        $upcoming = (clone $rows)->upcoming()->get();
        $next = $upcoming->first();
        $last = $upcoming->last() ?? $current;
        $plan = $current->plan ?? SubscriptionPlan::current(SubscriptionPlan::FREE);

        $renewsAs = $current?->next_plan_code === null ? null
            : SubscriptionPlan::where('code', $current->next_plan_code)->orderByDesc('version')->first();

        return [
            'plan' => ['code' => $plan->code, 'name' => $plan->name],
            'is_paid' => $current !== null,
            // Periode yang waktunya sudah mulai dianggap aktif walau scheduler belum mengubah statusnya.
            'status' => $current?->status === SubscriptionStatus::Pending ? SubscriptionStatus::Active->value : $current?->status->value,
            'starts_at' => $current?->starts_at->toIso8601ZuluString(),
            'ends_at' => $current?->ends_at->toIso8601ZuluString(),
            /** Akhir periode terakhir yang sudah dibayar. */
            'paid_until' => $last?->ends_at->toIso8601ZuluString(),
            'is_canceled' => $last?->canceled_at !== null,
            /** Tempat membeli: `web`, `google`, atau `apple`. Paket hanya bisa diubah di sana. */
            'source' => $current?->source,
            /** Ditagih lagi oleh store saat periodenya berakhir. */
            'is_auto_renewing' => $current !== null && $current->isFromStore() && $current->canceled_at === null,
            /** Paket mulai perpanjangan berikutnya, jika berbeda dari yang sekarang. */
            'renews_as' => $renewsAs === null ? null : ['code' => $renewsAs->code, 'name' => $renewsAs->name],
            'next' => $next === null ? null : [
                'plan' => ['code' => $next->plan->code, 'name' => $next->plan->name],
                'starts_at' => $next->starts_at->toIso8601ZuluString(),
                'ends_at' => $next->ends_at->toIso8601ZuluString(),
            ],
        ];
    }
}
