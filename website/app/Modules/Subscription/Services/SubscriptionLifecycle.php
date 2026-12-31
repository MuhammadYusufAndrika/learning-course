<?php

namespace App\Modules\Subscription\Services;

use App\Models\User;
use App\Modules\Subscription\Contracts\AppliedPeriod;
use App\Modules\Subscription\Contracts\PlanPurchases;
use App\Modules\Subscription\Contracts\PurchaseQuote;
use App\Modules\Subscription\Contracts\StartedPeriod;
use App\Modules\Subscription\Contracts\StorePeriod;
use App\Modules\Subscription\Contracts\StoreSubscriptions;
use App\Modules\Subscription\Enums\PurchaseKind;
use App\Modules\Subscription\Enums\StoreAccess;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Events\StorePeriodStarted;
use App\Modules\Subscription\Events\SubscriptionCanceled;
use App\Modules\Subscription\Events\SubscriptionEnded;
use App\Modules\Subscription\Events\SubscriptionEnding;
use App\Modules\Subscription\Events\SubscriptionPastDue;
use App\Modules\Subscription\Models\AiQuotaPeriod;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Models\UserEntitlement;
use App\Support\Api\ApiException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Satu-satunya tempat yang mengubah langganan. Tiap perubahan menulis satu baris `subscription_events`. */
class SubscriptionLifecycle implements PlanPurchases, StoreSubscriptions
{
    private const string SOURCE = 'subscription';

    private const array REMINDER_DAYS = [1, 3, 7];

    /** Selama ini kabar perpanjangan dari store ditunggu sebelum langganannya dianggap berakhir. */
    private const int STORE_WAIT_HOURS = 24;

    public function __construct(private readonly QuotaLedger $quota) {}

    public function quote(User $user, string $planCode): PurchaseQuote
    {
        $plan = SubscriptionPlan::where('code', $planCode)->where('is_active', true)->where('price', '>', 0)->first();

        if ($plan === null) {
            throw new ApiException('plan_unavailable', 404, __('This plan is not for sale.'));
        }

        $running = Subscription::with('plan')->where('user_id', $user->id)->covering()->first();

        if ($running !== null && $running->isFromStore()) {
            throw self::managedByStore();
        }

        $kind = $this->kindFor($plan, $running, Subscription::where('user_id', $user->id)->upcoming()->exists());

        if ($kind === null) {
            throw new ApiException('already_subscribed', 409, $running?->status === SubscriptionStatus::Suspended
                ? __('Your subscription is suspended. Contact us before you pay.')
                : __('Your next period is already paid. You can buy this plan when that period has started.'));
        }

        $isUpgrade = $kind === PurchaseKind::Upgrade;
        $startsAt = in_array($kind, [PurchaseKind::New, PurchaseKind::Upgrade], true) || $running === null
            ? CarbonImmutable::now()->startOfSecond() : $running->ends_at;

        return new PurchaseQuote(
            $plan->id, $plan->code, $plan->name, $plan->price, $plan->currency, $plan->ai_quota_seconds,
            $kind, $startsAt, self::periodEnd($startsAt),
            $running?->plan->name,
            $isUpgrade ? $running?->ends_at : null,
            $isUpgrade ? $this->quota->summary($user)->available() : 0,
        );
    }

    /** @return array<string, PurchaseKind|null> untuk tiap paket yang dijual di web; null jika belum bisa dibeli */
    public function options(User $user): array
    {
        $running = Subscription::with('plan')->where('user_id', $user->id)->covering()->first();
        $hasNext = Subscription::where('user_id', $user->id)->upcoming()->exists();

        /** @var array<string, PurchaseKind|null> */
        return SubscriptionPlan::forSale()
            ->mapWithKeys(fn (SubscriptionPlan $plan) => [
                $plan->code => $running?->isFromStore() ? null : $this->kindFor($plan, $running, $hasNext),
            ])->all();
    }

    public function start(int $userId, int $planId): StartedPeriod
    {
        return DB::transaction(function () use ($userId, $planId): StartedPeriod {
            QuotaLedger::lockUser($userId);
            $this->rollOver($userId);

            // Versi yang dibayar, walau harganya sudah berganti sejak checkout.
            $plan = SubscriptionPlan::with('features')->findOrFail($planId);
            $running = $this->running($userId);
            $last = $this->last($userId);
            $now = CarbonImmutable::now()->startOfSecond();
            $kind = match (true) {
                $running === null => PurchaseKind::New,
                // Tagihan web yang terlambat dibayar tidak memotong langganan store, yang tetap ditagih oleh store.
                $running->isFromStore() => PurchaseKind::Renewal,
                default => $this->kindFor($plan, $running, false) ?? PurchaseKind::Renewal,
            };

            if ($kind === PurchaseKind::Upgrade) {
                $this->finish($running, SubscriptionStatus::Expired, 'replaced', ['plan' => $plan->name]);
            }

            $startsAt = in_array($kind, [PurchaseKind::New, PurchaseKind::Upgrade], true) || $last === null ? $now : $last->ends_at;
            // Membayar lagi berarti tidak jadi berhenti.
            if ($last?->isFromStore() === false) {
                $last->update(['canceled_at' => null]);
            }

            $subscription = Subscription::create([
                'user_id' => $userId,
                'subscription_plan_id' => $plan->id,
                'status' => $startsAt > $now ? SubscriptionStatus::Pending : SubscriptionStatus::Active,
                'starts_at' => $startsAt,
                'ends_at' => self::periodEnd($startsAt),
            ]);
            $this->record($subscription, $kind->value, null);
            $this->grant($subscription, $plan);
            $this->realign($userId);

            return new StartedPeriod($subscription->id, $kind, $subscription->starts_at, $subscription->ends_at);
        });
    }

    public function refund(int $subscriptionId): void
    {
        DB::transaction(function () use ($subscriptionId): void {
            $userId = (int) Subscription::whereKey($subscriptionId)->value('user_id');
            QuotaLedger::lockUser($userId);
            $subscription = Subscription::whereKey($subscriptionId)->lockForUpdate()->firstOrFail();

            if ($subscription->status === SubscriptionStatus::Refunded) {
                return;
            }

            $this->finish($subscription, SubscriptionStatus::Refunded, 'refunded');
            $this->realign($userId);
        });
    }

    /** Tanpa perpanjangan otomatis, berhenti berarti tidak diingatkan lagi. Akses yang sudah dibayar tetap utuh. */
    public function cancel(User $user, bool $canceled): void
    {
        DB::transaction(function () use ($user, $canceled): void {
            QuotaLedger::lockUser($user->id);
            $this->rollOver($user->id);
            $last = $this->last($user->id);

            if ($last === null) {
                throw new ApiException('no_subscription', 409, __('You have no paid plan right now.'));
            }

            if ($last->isFromStore()) {
                throw self::managedByStore();
            }

            if (($last->canceled_at !== null) === $canceled) {
                return;
            }

            $last->update(['canceled_at' => $canceled ? now() : null]);
            $this->record($last, $canceled ? 'cancel_requested' : 'cancel_undone', $last->status, actor: $user);

            if ($canceled) {
                SubscriptionCanceled::dispatch($user->id, $last->plan->name, $last->ends_at);
            }
        });
    }

    /** Tindakan admin. Waktu berjalan terus selama ditangguhkan. */
    public function suspend(Subscription $subscription, bool $suspended, string $reason, User $actor): void
    {
        DB::transaction(function () use ($subscription, $suspended, $reason, $actor): void {
            QuotaLedger::lockUser($subscription->user_id);
            $this->rollOver($subscription->user_id);
            $subscription->refresh();
            $from = $suspended ? SubscriptionStatus::Active : SubscriptionStatus::Suspended;

            if ($subscription->status !== $from) {
                throw new ApiException('subscription_not_changeable', 409, __('The status of this subscription has changed. Reload the page.'));
            }

            $subscription->update(['status' => $suspended ? SubscriptionStatus::Suspended : SubscriptionStatus::Active]);
            $this->entitlements($subscription)->update(['revoked_at' => $suspended ? now() : null]);
            AiQuotaPeriod::where('subscription_id', $subscription->id)->update(['status' => $suspended ? 'suspended' : 'active']);
            $this->record($subscription, $suspended ? 'suspended' : 'restored', $from, ['reason' => $reason], $actor);
        });
    }

    /** Dijalankan scheduler: menutup periode yang habis dan memulai yang sudah dibayar. */
    public function rollOverDue(): void
    {
        $due = Subscription::query()
            ->where(fn ($q) => $q->whereIn('status', SubscriptionStatus::running())->where('ends_at', '<=', now()))
            ->orWhere(fn ($q) => $q->where('status', SubscriptionStatus::Pending)->where('starts_at', '<=', now()))
            ->distinct()->pluck('user_id');

        foreach ($due as $userId) {
            DB::transaction(function () use ($userId): void {
                QuotaLedger::lockUser((int) $userId);
                $this->rollOver((int) $userId);
            });
        }
    }

    /** Pengingat 7, 3, dan 1 hari sebelum berakhir. Pengingat yang terlewat tidak dikirim menyusul. */
    public function remind(): void
    {
        Subscription::with('plan')->where('source', Subscription::WEB)->where('status', SubscriptionStatus::Active)->whereNull('canceled_at')
            ->whereBetween('ends_at', [now(), now()->addDays(max(self::REMINDER_DAYS))])
            ->eachById(function (Subscription $subscription): void {
                $days = (int) collect(self::REMINDER_DAYS)->first(fn (int $days) => $subscription->ends_at <= now()->addDays($days));
                $type = "reminder_$days";

                if (Subscription::where('user_id', $subscription->user_id)->upcoming()->exists() || $subscription->events()->where('type', $type)->exists()) {
                    return;
                }

                DB::transaction(function () use ($subscription, $type, $days): void {
                    $this->record($subscription, $type, $subscription->status);
                    SubscriptionEnding::dispatch($subscription->user_id, $subscription->plan->name, $subscription->ends_at, $days);
                });
            });
    }

    public function apply(int $userId, ?int $subscriptionId, StorePeriod $period): AppliedPeriod
    {
        return DB::transaction(function () use ($userId, $subscriptionId, $period): AppliedPeriod {
            QuotaLedger::lockUser($userId);
            $this->rollOver($userId);
            $row = $subscriptionId === null ? null : Subscription::with('plan')->where('user_id', $userId)->find($subscriptionId);
            $isRunning = $row !== null && in_array($row->status, SubscriptionStatus::running(), true);

            if ($period->access === StoreAccess::None) {
                if ($isRunning) {
                    $this->endFromStore($row, $period);
                }

                return new AppliedPeriod($row?->id);
            }

            // Store belum memperbarui tanggalnya. Pemeriksaan berikutnya yang menentukan.
            if ($period->endsAt <= now()) {
                return new AppliedPeriod($row?->id, false);
            }

            $running = $this->running($userId);

            if ($running !== null && $running->id !== $row?->id) {
                throw new ApiException('already_subscribed', 409, __('You already have a paid plan. This purchase is not used, and the store returns your money within three days.'));
            }

            // Selama ditangguhkan admin, tanggalnya mengikuti store tetapi periode baru belum dibuka.
            if ($isRunning && $row->status === SubscriptionStatus::Suspended) {
                $this->stretch($row, $period->endsAt);

                return new AppliedPeriod($row->id, false);
            }

            if ($isRunning && $row->plan->code === $period->planCode && ! ($period->isNewPayment && $period->endsAt > $row->ends_at->addMinute())) {
                $this->follow($row, $period);

                return new AppliedPeriod($row->id);
            }

            return new AppliedPeriod($this->openFromStore($userId, $isRunning ? $row : null, $period)->id);
        });
    }

    public function storeOptions(User $user, string $source): array
    {
        $paid = Subscription::with('plan')->where('user_id', $user->id)
            ->whereIn('status', [SubscriptionStatus::Pending, ...SubscriptionStatus::running()])->where('ends_at', '>', now())->orderBy('starts_at')->get();
        $running = $paid->first();
        $actions = SubscriptionPlan::forSale()->mapWithKeys(fn (SubscriptionPlan $plan) => [$plan->code => match (true) {
            $running === null => 'buy',
            $plan->code === $running->plan->code => 'current',
            $plan->price > $running->plan->price => 'upgrade',
            default => 'downgrade',
        }])->all();

        return [
            'blocked_by' => $running?->status === SubscriptionStatus::Suspended ? 'suspended'
                : $paid->first(fn (Subscription $row) => $row->source !== $source)?->source,
            'actions' => $actions,
        ];
    }

    private function openFromStore(int $userId, ?Subscription $replaced, StorePeriod $period): Subscription
    {
        $plan = SubscriptionPlan::with('features')->where('code', $period->planCode)->orderByDesc('version')->firstOrFail();
        $kind = match (true) {
            $replaced === null => PurchaseKind::New,
            $replaced->plan->code === $plan->code => PurchaseKind::Renewal,
            $plan->price > $replaced->plan->price => PurchaseKind::Upgrade,
            default => PurchaseKind::Downgrade,
        };

        if ($replaced !== null) {
            $kind === PurchaseKind::Renewal
                ? $this->finish($replaced, SubscriptionStatus::Expired, 'ended')
                : $this->finish($replaced, SubscriptionStatus::Expired, 'replaced', ['plan' => $plan->name]);
        }

        $subscription = Subscription::create([
            'user_id' => $userId,
            'subscription_plan_id' => $plan->id,
            'status' => $period->access === StoreAccess::PastDue ? SubscriptionStatus::PastDue : SubscriptionStatus::Active,
            'source' => $period->source,
            'next_plan_code' => $period->nextPlanCode,
            'starts_at' => CarbonImmutable::now()->startOfSecond(),
            'ends_at' => $period->endsAt,
            'canceled_at' => $period->isRenewing ? null : now(),
        ]);
        $this->record($subscription, $kind->value, null);
        $this->grant($subscription, $plan);
        $this->realign($userId);
        StorePeriodStarted::dispatch($userId, $plan->name, $kind, $period->endsAt, $period->isRenewing);

        return $subscription;
    }

    /** Periode yang sama, tetapi keadaannya di store berubah. */
    private function follow(Subscription $row, StorePeriod $period): void
    {
        $from = $row->status;
        $wasCanceled = $row->canceled_at !== null;
        $this->stretch($row, $period->endsAt);
        $row->update([
            'status' => $period->access === StoreAccess::PastDue ? SubscriptionStatus::PastDue : SubscriptionStatus::Active,
            'next_plan_code' => $period->nextPlanCode,
            'canceled_at' => $period->isRenewing ? null : $row->canceled_at ?? now(),
        ]);

        if ($row->status !== $from) {
            $isLate = $row->status === SubscriptionStatus::PastDue;
            $this->record($row, $isLate ? 'payment_late' : 'payment_recovered', $from);

            if ($isLate) {
                SubscriptionPastDue::dispatch($row->user_id, $row->plan->name, $row->ends_at);
            }
        }

        if ($wasCanceled === $period->isRenewing) {
            $this->record($row, $period->isRenewing ? 'cancel_undone' : 'cancel_requested', $row->status);

            if (! $period->isRenewing) {
                SubscriptionCanceled::dispatch($row->user_id, $row->plan->name, $row->ends_at);
            }
        }
    }

    private function endFromStore(Subscription $row, StorePeriod $period): void
    {
        $this->finish($row, match (true) {
            $period->isRefunded => SubscriptionStatus::Refunded,
            $row->canceled_at !== null => SubscriptionStatus::Canceled,
            default => SubscriptionStatus::Expired,
        }, $period->isRefunded ? 'refunded' : 'ended');
        $this->realign($row->user_id);

        if ($this->running($row->user_id) === null) {
            SubscriptionEnded::dispatch($row->user_id, $row->plan->name);
        }
    }

    /** Store menggeser tanggal akhir, misalnya selama masa tenggang. */
    private function stretch(Subscription $row, CarbonImmutable $endsAt): void
    {
        if ($row->ends_at->equalTo($endsAt)) {
            return;
        }

        $before = $row->ends_at->toIso8601ZuluString();
        $row->update(['ends_at' => $endsAt]);
        $this->entitlements($row)->update(['ends_at' => $endsAt]);
        AiQuotaPeriod::where('subscription_id', $row->id)->update(['ends_at' => $endsAt]);
        $this->record($row, 'moved', $row->status, ['from' => $before, 'to' => $endsAt->toIso8601ZuluString()]);
        $this->realign($row->user_id);
    }

    private static function managedByStore(): ApiException
    {
        return new ApiException('managed_by_store', 409, __('Your plan was bought in the app. Change or cancel it in Google Play.'));
    }

    private function kindFor(SubscriptionPlan $plan, ?Subscription $running, bool $hasNext): ?PurchaseKind
    {
        return match (true) {
            $running === null => PurchaseKind::New,
            $running->status === SubscriptionStatus::Suspended => null,
            $plan->code !== $running->plan->code && $plan->price > $running->plan->price => PurchaseKind::Upgrade,
            $hasNext => null,
            $plan->code === $running->plan->code => PurchaseKind::Renewal,
            default => PurchaseKind::Downgrade,
        };
    }

    private function rollOver(int $userId): void
    {
        $ended = null;

        foreach (Subscription::with('plan')->where('user_id', $userId)->whereIn('status', SubscriptionStatus::running())->where('ends_at', '<=', now())->get() as $row) {
            if ($row->isFromStore() && $row->canceled_at === null && $row->ends_at > now()->subHours(self::STORE_WAIT_HOURS)) {
                continue;
            }

            $this->finish($ended = $row, $row->canceled_at === null ? SubscriptionStatus::Expired : SubscriptionStatus::Canceled, 'ended');
        }

        foreach (Subscription::with('plan')->where('user_id', $userId)->where('status', SubscriptionStatus::Pending)->where('starts_at', '<=', now())->orderBy('starts_at')->get() as $row) {
            if ($row->ends_at <= now()) {
                $this->finish($ended = $row, SubscriptionStatus::Expired, 'ended');
            } elseif ($this->running($userId) === null) {
                $row->update(['status' => SubscriptionStatus::Active]);
                $this->record($row, 'started', SubscriptionStatus::Pending);
                $ended = null;
            }
        }

        if ($ended !== null) {
            SubscriptionEnded::dispatch($userId, $ended->plan->name);
        }
    }

    /** Merapatkan periode yang sudah dibayar supaya tidak ada yang tumpang tindih atau terputus. */
    private function realign(int $userId): void
    {
        $startsAt = $this->running($userId)->ends_at ?? CarbonImmutable::now()->startOfSecond();

        foreach (Subscription::where('user_id', $userId)->where('status', SubscriptionStatus::Pending)->orderBy('starts_at')->orderBy('id')->get() as $row) {
            if (! $row->starts_at->equalTo($startsAt)) {
                $dates = ['starts_at' => $startsAt, 'ends_at' => self::periodEnd($startsAt)];
                $before = $row->starts_at->toIso8601ZuluString();
                $row->update($dates);
                $this->entitlements($row)->update($dates);
                AiQuotaPeriod::where('subscription_id', $row->id)->update($dates);
                $this->record($row, 'moved', $row->status, ['from' => $before, 'to' => $startsAt->toIso8601ZuluString()]);
            }

            $startsAt = $row->ends_at;
        }

        $this->rollOver($userId);
    }

    private function grant(Subscription $subscription, SubscriptionPlan $plan): void
    {
        foreach ($plan->featureValues() as $code => $value) {
            UserEntitlement::create([
                'user_id' => $subscription->user_id,
                'feature_code' => $code,
                'value' => $value,
                'source_type' => self::SOURCE,
                'source_id' => $subscription->id,
                'starts_at' => $subscription->starts_at,
                'ends_at' => $subscription->ends_at,
            ]);
        }

        $this->quota->open($subscription, $plan->ai_quota_seconds);
    }

    /** @param array<string, mixed> $data */
    private function finish(Subscription $subscription, SubscriptionStatus $status, string $type, array $data = []): void
    {
        $from = $subscription->status;
        $now = CarbonImmutable::now()->startOfSecond();

        if ($subscription->ends_at > $now) {
            $this->entitlements($subscription)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            // Tanggal aslinya dicatat, karena di bawah ini tanggal akhirnya dipotong.
            $data['original_end'] = $subscription->ends_at->toIso8601ZuluString();
            $subscription->ends_at = $subscription->starts_at <= $now ? $now : $subscription->ends_at;
        }

        $subscription->status = $status;
        $subscription->save();

        $this->quota->close($subscription);
        $this->record($subscription, $type, $from, $data);
    }

    /** @param array<string, mixed> $data */
    private function record(Subscription $subscription, string $type, ?SubscriptionStatus $from, array $data = [], ?User $actor = null): void
    {
        $subscription->events()->create([
            'type' => $type,
            'from_status' => $from,
            'to_status' => $subscription->status,
            'actor_id' => $actor?->id,
            'data' => $data === [] ? null : $data,
        ]);
    }

    private function running(int $userId): ?Subscription
    {
        return Subscription::with('plan')->where('user_id', $userId)->whereIn('status', SubscriptionStatus::running())->first();
    }

    /** Periode terakhir yang masih berlaku atau akan berlaku. */
    private function last(int $userId): ?Subscription
    {
        return Subscription::with('plan')->where('user_id', $userId)
            ->whereIn('status', [SubscriptionStatus::Pending, ...SubscriptionStatus::running()])->orderByDesc('ends_at')->first();
    }

    /** @return Builder<UserEntitlement> */
    private function entitlements(Subscription $subscription): Builder
    {
        return UserEntitlement::where('source_type', self::SOURCE)->where('source_id', $subscription->id);
    }

    private static function periodEnd(CarbonImmutable $startsAt): CarbonImmutable
    {
        return $startsAt->addMonthNoOverflow();
    }
}
