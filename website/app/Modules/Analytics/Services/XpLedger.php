<?php

namespace App\Modules\Analytics\Services;

use App\Models\User;
use App\Modules\Analytics\Enums\XpReason;
use App\Modules\Analytics\Models\UserXp;
use App\Modules\Analytics\Models\XpTransaction;
use Carbon\CarbonImmutable;

/** Satu-satunya yang menulis XP. Dipanggil di dalam transaksi, setelah `lock`. */
class XpLedger
{
    /** Dua kegiatan yang selesai bersamaan dihitung bergantian. */
    public function lock(User $user): void
    {
        UserXp::insertOrIgnore(['user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        UserXp::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
    }

    public function has(User $user, XpReason $reason, string $sourceType, int $sourceId): bool
    {
        return XpTransaction::where(['user_id' => $user->id, 'reason' => $reason, 'source_type' => $sourceType, 'source_id' => $sourceId])->exists();
    }

    /** @param list<array{reason: XpReason, source_type: string, source_id: int, amount: int, at: CarbonImmutable}> $rewards yang sudah pernah diberikan dilewati */
    public function add(User $user, array $rewards): void
    {
        $key = fn (XpReason $reason, string $type, int $id) => "{$reason->value}:$type:$id";
        $known = XpTransaction::where('user_id', $user->id)->whereIn('source_id', array_column($rewards, 'source_id'))
            ->get(['reason', 'source_type', 'source_id'])
            ->mapWithKeys(fn (XpTransaction $row) => [$key($row->reason, $row->source_type, $row->source_id) => true]);
        $rows = [];

        foreach ($rewards as $reward) {
            if ($reward['amount'] > 0 && ! $known->has($key($reward['reason'], $reward['source_type'], $reward['source_id']))) {
                $rows[] = [
                    'user_id' => $user->id, 'amount' => $reward['amount'], 'reason' => $reward['reason']->value,
                    'source_type' => $reward['source_type'], 'source_id' => $reward['source_id'], 'created_at' => $reward['at'],
                ];
            }
        }

        if ($rows === []) {
            return;
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            XpTransaction::insert($chunk);
        }

        UserXp::where('user_id', $user->id)->update(['total_xp' => (int) XpTransaction::where('user_id', $user->id)->sum('amount')]);
    }
}
