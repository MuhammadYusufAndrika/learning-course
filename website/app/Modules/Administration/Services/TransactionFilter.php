<?php

namespace App\Modules\Administration\Services;

use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\PaymentTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Saringan yang sama untuk daftar transaksi dan ekspornya. */
final readonly class TransactionFilter
{
    private function __construct(
        public string $search,
        public ?PaymentStatus $status,
        public string $plan,
        public ?CarbonImmutable $from,
        public ?CarbonImmutable $to,
        public bool $needsReview,
        private string $timezone,
    ) {}

    public static function from(Request $request): self
    {
        $timezone = $request->user()->timezone ?? 'Asia/Jakarta';
        $date = function (string $name) use ($request, $timezone): ?CarbonImmutable {
            $value = $request->string($name)->toString();

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? CarbonImmutable::parse($value, $timezone) : null;
        };

        return new self(
            $request->string('search')->trim()->limit(100, '')->toString(),
            PaymentStatus::tryFrom($request->string('status')->toString()),
            $request->string('plan')->limit(50, '')->toString(),
            $date('from'), $date('to'),
            $request->boolean('review'),
            $timezone,
        );
    }

    /** @return Builder<PaymentTransaction> */
    public function query(): Builder
    {
        return PaymentTransaction::with('user')
            ->when($this->search !== '', function (Builder $query): void {
                $like = '%'.addcslashes($this->search, '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('order_id', 'like', $like)
                    ->orWhere('provider_transaction_id', $this->search)
                    ->orWhereHas('user', fn (Builder $q) => $q->where('email', 'like', $like)->orWhere('name', 'like', $like)));
            })
            ->when($this->status, fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->plan !== '', fn (Builder $query) => $query->where('plan_code', $this->plan))
            ->when($this->from, fn (Builder $query) => $query->where('created_at', '>=', $this->from?->utc()))
            ->when($this->to, fn (Builder $query) => $query->where('created_at', '<', $this->to?->addDay()->utc()))
            ->when($this->needsReview, fn (Builder $query) => $query->whereNotNull('problem'));
    }

    /** @return array{search: string, status: string, plan: string, from: string, to: string, review: bool} */
    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'status' => $this->status->value ?? '',
            'plan' => $this->plan,
            'from' => $this->from?->toDateString() ?? '',
            'to' => $this->to?->toDateString() ?? '',
            'review' => $this->needsReview,
        ];
    }

    public function timezone(): string
    {
        return $this->timezone;
    }
}
