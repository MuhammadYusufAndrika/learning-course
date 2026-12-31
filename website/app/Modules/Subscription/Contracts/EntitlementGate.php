<?php

namespace App\Modules\Subscription\Contracts;

use App\Models\User;
use App\Modules\Subscription\Enums\Feature;

/** Menjawab "apakah paketnya mencakup ini". Peran pengguna diperiksa terpisah lewat permission. */
interface EntitlementGate
{
    public function allows(User $user, Feature $feature): bool;

    /** @return int|null null berarti tanpa batas */
    public function limit(User $user, Feature $feature): ?int;

    /** @return array<string, bool|int|null> nilai yang berlaku sekarang untuk tiap fitur */
    public function all(User $user): array;
}
