<?php

namespace App\Modules\Subscription\Services;

use App\Models\User;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Contracts\QuotaSummary;
use App\Modules\Subscription\Enums\LedgerType;
use App\Modules\Subscription\Events\QuotaRanLow;
use App\Modules\Subscription\Models\AiQuotaLedger;
use App\Modules\Subscription\Models\AiQuotaPeriod;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Support\Api\ApiException;
use Illuminate\Support\Facades\DB;

/** Satu-satunya tempat yang mengubah saldo. Tiap perubahan menulis satu baris ledger dalam transaksi yang sama. */
class QuotaLedger implements AiQuota
{
    public function summary(User $user): QuotaSummary
    {
        $period = $this->current($user);

        return new QuotaSummary(
            $period->granted_seconds ?? 0,
            $period->used_seconds ?? 0,
            $period->reserved_seconds ?? 0,
            $period?->ends_at,
            $period === null && ! $user->hasVerifiedEmail(),
        );
    }

    public function ensure(User $user, int $minimum): void
    {
        $this->sufficient($user, $this->current($user), $minimum);
    }

    public function reserve(User $user, int $sessionId, int $minimum, int $limit): int
    {
        $this->current($user);

        return DB::transaction(function () use ($user, $sessionId, $minimum, $limit): int {
            self::lockUser($user->id);
            $period = $this->sufficient($user, AiQuotaPeriod::query()->currentFor($user)->lockForUpdate()->first(), $minimum);
            $seconds = min($period->available(), $limit);
            $period->reserved_seconds += $seconds;
            $this->write($period, LedgerType::Reserve, -$seconds, "session:$sessionId:reserve", $sessionId);

            return $seconds;
        });
    }

    public function settle(int $sessionId, int $seconds): int
    {
        return DB::transaction(function () use ($sessionId, $seconds): int {
            $reserve = AiQuotaLedger::where('idempotency_key', "session:$sessionId:reserve")->first();

            if ($reserve === null) {
                return 0;
            }

            self::lockUser($reserve->user_id);
            // Dibebankan ke periode saat percakapan dimulai, walau periode itu sudah berakhir.
            $period = AiQuotaPeriod::whereKey($reserve->ai_quota_period_id)->lockForUpdate()->firstOrFail();

            if (AiQuotaLedger::where('idempotency_key', "session:$sessionId:release")->exists()) {
                return -(int) AiQuotaLedger::where('idempotency_key', "session:$sessionId:consume")->value('seconds');
            }

            $reserved = -$reserve->seconds;
            $used = max(0, min($seconds, $reserved));

            $period->reserved_seconds -= $reserved;
            $this->write($period, LedgerType::Release, $reserved, "session:$sessionId:release", $sessionId);

            if ($used > 0) {
                $before = $period->available();
                $period->used_seconds += $used;
                $this->write($period, LedgerType::Consume, -$used, "session:$sessionId:consume", $sessionId);
                $this->warn($period, $before);
            }

            return $used;
        });
    }

    /**
     * Koreksi admin. Saldo tidak boleh menjadi negatif.
     *
     * @return bool false jika koreksi dengan kunci ini sudah dicatat
     */
    public function adjust(User $user, int $seconds, string $reason, User $actor, string $key): bool
    {
        $this->current($user);

        return DB::transaction(function () use ($user, $seconds, $reason, $actor, $key): bool {
            self::lockUser($user->id);
            $period = AiQuotaPeriod::query()->currentFor($user)->lockForUpdate()->first();

            if ($period === null) {
                throw new ApiException('no_quota_period', 409, __('This user has no AI quota yet. The email address must be confirmed first.'));
            }

            if (AiQuotaLedger::where('idempotency_key', "adjust:$key")->exists()) {
                return false;
            }

            if ($period->available() + $seconds < 0) {
                throw new ApiException('quota_insufficient', 409, __('The remaining quota cannot be less than zero.'));
            }

            $period->granted_seconds += $seconds;
            $this->write($period, LedgerType::Adjust, $seconds, "adjust:$key", null, $reason, $actor);

            return true;
        });
    }

    /** Kuota untuk satu periode langganan. Periode yang belum mulai baru terpakai pada tanggalnya. */
    public function open(Subscription $subscription, int $seconds): void
    {
        $period = AiQuotaPeriod::create([
            'user_id' => $subscription->user_id,
            'subscription_plan_id' => $subscription->subscription_plan_id,
            'subscription_id' => $subscription->id,
            'starts_at' => $subscription->starts_at,
            'ends_at' => $subscription->ends_at,
            'granted_seconds' => $seconds,
        ])->refresh();
        $this->write($period, LedgerType::Grant, $seconds, "subscription:{$subscription->id}");
    }

    /** Sisa kuota hangus. Percakapan yang masih berjalan tetap diselesaikan pada periode ini. */
    public function close(Subscription $subscription): void
    {
        $period = AiQuotaPeriod::where('subscription_id', $subscription->id)->lockForUpdate()->first();

        if ($period === null || $period->status === 'ended') {
            return;
        }

        $left = $period->available();
        $period->status = 'ended';
        $period->granted_seconds -= $left;
        $this->write($period, LedgerType::Expire, -$left, "subscription:{$subscription->id}:end");
    }

    /** @return list<int> id periode yang ringkasannya berbeda dari jumlah ledger */
    public function mismatches(): array
    {
        /** @var list<int> */
        return DB::table('ai_quota_periods as p')
            ->leftJoin('ai_quota_ledgers as l', 'l.ai_quota_period_id', '=', 'p.id')
            ->groupBy('p.id', 'p.granted_seconds', 'p.used_seconds', 'p.reserved_seconds')
            ->havingRaw('COALESCE(SUM(l.seconds), 0) <> CAST(p.granted_seconds AS SIGNED) - CAST(p.used_seconds AS SIGNED) - CAST(p.reserved_seconds AS SIGNED)')
            ->pluck('p.id')->all();
    }

    private function sufficient(User $user, ?AiQuotaPeriod $period, int $minimum): AiQuotaPeriod
    {
        $available = $period?->available() ?? 0;

        if ($period === null || $available < $minimum) {
            throw new ApiException(
                'quota_insufficient', 402,
                $period === null && ! $user->hasVerifiedEmail()
                    ? __('Confirm your email address to get your free AI minutes.')
                    : __('Your AI minutes are not enough to start a conversation.'),
                ['available_seconds' => $available, 'minimum_seconds' => $minimum],
            );
        }

        return $period;
    }

    private function current(User $user): ?AiQuotaPeriod
    {
        $period = AiQuotaPeriod::query()->currentFor($user)->first();

        if ($period === null && $this->grantFree($user)) {
            $period = AiQuotaPeriod::query()->currentFor($user)->first();
        }

        return $period;
    }

    /** Kuota Free diberikan sekali seumur akun, setelah emailnya terverifikasi (D-03). */
    private function grantFree(User $user): bool
    {
        if (! $user->hasVerifiedEmail()) {
            return false;
        }

        return DB::transaction(function () use ($user): bool {
            // Supaya dua permintaan pertama tidak sama-sama memberi kuota.
            self::lockUser($user->id);
            $key = "user:{$user->id}:free";

            if (AiQuotaLedger::where('idempotency_key', $key)->exists()) {
                return false;
            }

            $plan = SubscriptionPlan::current(SubscriptionPlan::FREE);
            $period = AiQuotaPeriod::create([
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'starts_at' => now(),
                'granted_seconds' => $plan->ai_quota_seconds,
            ])->refresh();
            $this->write($period, LedgerType::Grant, $plan->ai_quota_seconds, $key);

            return true;
        });
    }

    /** Memberi tahu sekali saat sisanya melewati batas, bukan setiap kali percakapan selesai. */
    private function warn(AiQuotaPeriod $period, int $before): void
    {
        $after = $period->available();
        $minimum = config()->integer('ai.conversation.min_seconds');
        $low = (int) ($period->granted_seconds * QuotaSummary::LOW);

        if ($after < $minimum && $before >= $minimum) {
            QuotaRanLow::dispatch($period->user_id, $after, true);
        } elseif ($after >= $minimum && $after <= $low && $before > $low) {
            QuotaRanLow::dispatch($period->user_id, $after, false);
        }
    }

    /** Kuota dan langganan selalu mengunci pengguna lebih dulu, jadi keduanya tidak saling menunggu. */
    public static function lockUser(int $userId): void
    {
        User::withTrashed()->whereKey($userId)->lockForUpdate()->value('id');
    }

    private function write(AiQuotaPeriod $period, LedgerType $type, int $seconds, string $key, ?int $sessionId = null, ?string $reason = null, ?User $actor = null): void
    {
        $period->save();
        $period->ledgers()->create([
            'user_id' => $period->user_id,
            'ai_session_id' => $sessionId,
            'type' => $type,
            'seconds' => $seconds,
            'balance_after' => $period->available(),
            'idempotency_key' => $key,
            'reason' => $reason,
            'actor_id' => $actor?->id,
        ]);
    }
}
