<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Payment\Models\StoreProduct;
use App\Modules\Subscription\Actions\CreatePlan;
use App\Modules\Subscription\Actions\RevisePlan;
use App\Modules\Subscription\Enums\Feature;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Perubahan harga, kuota, atau fitur hanya berlaku untuk pembelian berikutnya (PRD 10.5). */
class PlanController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $subscribers = Subscription::query()->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.subscription_plan_id')
            ->whereIn('subscriptions.status', SubscriptionStatus::running())
            ->groupBy('subscription_plans.code')->selectRaw('subscription_plans.code, COUNT(*) AS total')->pluck('total', 'code');

        return Inertia::render('admin/plans/index', [
            'plans' => SubscriptionPlan::latestVersions()
                ->map(fn (SubscriptionPlan $plan) => [...$this->row($plan), 'subscribers' => (int) ($subscribers[$plan->code] ?? 0)])->values(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/plans/edit', ['plan' => null, 'features' => $this->features(), 'versions' => []]);
    }

    public function store(Request $request, CreatePlan $create): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9-]*$/', 'unique:subscription_plans,code'],
            ...$this->rules(isFree: false),
        ]);

        DB::transaction(function () use ($data, $create): void {
            $plan = $create->handle($data['code'], $this->values($data), $this->featureValues($data));
            $this->sell($plan->code, $data);
            $this->audit->record('plan.created', $plan, [], [...$this->summary($plan), 'google' => $this->googleProduct($plan->code)]);
        });

        return $this->saved();
    }

    public function edit(string $code): Response
    {
        $versions = SubscriptionPlan::where('code', $code)->orderByDesc('version')->get();
        abort_if($versions->isEmpty(), 404);

        return Inertia::render('admin/plans/edit', [
            'plan' => [...$this->row($versions->firstOrFail()), 'google' => $this->googleProduct($code)],
            'features' => $this->features(),
            'versions' => $versions->map(fn (SubscriptionPlan $plan) => [...$this->row($plan), 'created_at' => $plan->created_at?->toIso8601String()]),
        ]);
    }

    public function update(Request $request, string $code, RevisePlan $revise): RedirectResponse
    {
        abort_unless(SubscriptionPlan::where('code', $code)->exists(), 404);
        $isFree = $code === SubscriptionPlan::FREE;
        $data = $request->validate($this->rules($isFree));

        DB::transaction(function () use ($code, $data, $isFree, $revise): void {
            $latest = SubscriptionPlan::where('code', $code)->orderByDesc('version')->lockForUpdate()->firstOrFail();
            $before = [...$this->summary($latest), 'google' => $this->googleProduct($code)];
            // Paket Free selalu gratis dan selalu tersedia.
            $plan = $revise->handle($code, [...$this->values($data), ...($isFree ? ['price' => 0, 'is_active' => true] : [])], $this->featureValues($data));

            if (! $isFree) {
                $this->sell($code, $data);
            }

            $after = [...$this->summary($plan), 'google' => $this->googleProduct($code)];

            if ($before !== $after) {
                $this->audit->record('plan.updated', $plan, $before, $after);
            }
        });

        return $this->saved();
    }

    /** @return array<string, list<string>> */
    private function rules(bool $isFree): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'quota_minutes' => ['required', 'integer', 'min:0', 'max:10000'],
            ...($isFree ? [] : [
                'price' => ['required', 'integer', 'min:1000', 'max:100000000'],
                'is_active' => ['required', 'boolean'],
                'google_product_id' => ['nullable', 'required_with:google_base_plan_id', 'string', 'max:150', 'regex:/^[a-z0-9][a-z0-9._]*$/'],
                'google_base_plan_id' => ['nullable', 'required_with:google_product_id', 'string', 'max:63', 'regex:/^[a-z0-9][a-z0-9-]*$/'],
            ]),
            'features' => ['present', 'array'],
        ];

        foreach (Feature::cases() as $feature) {
            // Batas yang kosong berarti tanpa batas.
            $rules['features.'.str_replace('.', '\.', $feature->value)] = $feature->isLimit()
                ? ['present', 'nullable', 'integer', 'min:0', 'max:10000'] : ['required', 'boolean'];
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, price: int, ai_quota_seconds: int, is_active: bool}
     */
    private function values(array $data): array
    {
        return [
            'name' => (string) $data['name'],
            'price' => (int) ($data['price'] ?? 0),
            'ai_quota_seconds' => 60 * (int) $data['quota_minutes'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, bool|int|null>
     */
    private function featureValues(array $data): array
    {
        $values = [];

        foreach (Feature::cases() as $feature) {
            $value = $data['features'][$feature->value];
            $values[$feature->value] = $feature->isLimit() ? ($value === null ? null : (int) $value) : (bool) $value;
        }

        return $values;
    }

    /** @return list<array{code: string, is_limit: bool}> */
    private function features(): array
    {
        return array_map(fn (Feature $feature) => ['code' => $feature->value, 'is_limit' => $feature->isLimit()], Feature::cases());
    }

    /** @return array<string, mixed> */
    private function row(SubscriptionPlan $plan): array
    {
        return [
            'code' => $plan->code,
            'version' => $plan->version,
            'is_free' => $plan->code === SubscriptionPlan::FREE,
            ...$this->summary($plan),
        ];
    }

    /** @return array{name: string, price: int, currency: string, quota_minutes: int, is_active: bool, features: array<string, bool|int|null>} */
    private function summary(SubscriptionPlan $plan): array
    {
        return [
            'name' => $plan->name,
            'price' => $plan->price,
            'currency' => $plan->currency,
            'quota_minutes' => intdiv($plan->ai_quota_seconds, 60),
            'is_active' => $plan->is_active,
            'features' => $plan->featureValues(),
        ];
    }

    /** @param array<string, mixed> $data */
    private function sell(string $code, array $data): void
    {
        $isTaken = StoreProduct::where('store', 'google')->where('product_id', $data['google_product_id'] ?? null)
            ->where('base_plan_id', $data['google_base_plan_id'] ?? null)->where('plan_code', '!=', $code)->exists();

        // Pembelian dikenali dari produknya, jadi memindahkannya akan mengubah paket pelanggan lama.
        if ($isTaken) {
            throw ValidationException::withMessages(['google_product_id' => __('This product already belongs to another plan.')]);
        }

        StoreProduct::sell($code, 'google', $data['google_product_id'] ?? null, $data['google_base_plan_id'] ?? null);
    }

    /** @return array{product_id: string, base_plan_id: string}|null */
    private function googleProduct(string $code): ?array
    {
        $product = StoreProduct::where('plan_code', $code)->where('store', 'google')->where('is_active', true)->first();

        return $product === null ? null : ['product_id' => (string) $product->product_id, 'base_plan_id' => (string) $product->base_plan_id];
    }

    private function saved(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return redirect()->route('admin.plans.index');
    }
}
