<?php

namespace App\Modules\Subscription\Services;

use App\Models\User;
use App\Modules\Subscription\Contracts\EntitlementGate;
use App\Modules\Subscription\Enums\Feature;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Models\UserEntitlement;
use Illuminate\Support\Collection;

/** Fitur paket Free, ditambah hak di `user_entitlements`. Yang paling longgar menang. */
class DatabaseEntitlementGate implements EntitlementGate
{
    /** @var array<string, bool|int|null>|null */
    private ?array $free = null;

    /** @var array<int, Collection<string, list<bool|int|null>>> */
    private array $loaded = [];

    public function allows(User $user, Feature $feature): bool
    {
        return in_array(true, $this->values($user, $feature), true);
    }

    public function limit(User $user, Feature $feature): ?int
    {
        $values = $this->values($user, $feature);

        return in_array(null, $values, true) ? null : (int) max([0, ...array_map(intval(...), $values)]);
    }

    public function all(User $user): array
    {
        $values = [];

        foreach (Feature::cases() as $feature) {
            $values[$feature->value] = $feature->isLimit() ? $this->limit($user, $feature) : $this->allows($user, $feature);
        }

        return $values;
    }

    /** @return list<bool|int|null> */
    private function values(User $user, Feature $feature): array
    {
        $this->free ??= SubscriptionPlan::current(SubscriptionPlan::FREE)->featureValues();

        $this->loaded[$user->id] ??= UserEntitlement::query()->current()->where('user_id', $user->id)->get()
            ->groupBy('feature_code')
            ->map(fn ($rows) => array_values($rows->map(fn (UserEntitlement $row) => $row->value)->all()));

        return [$this->free[$feature->value], ...$this->loaded[$user->id]->get($feature->value, [])];
    }
}
