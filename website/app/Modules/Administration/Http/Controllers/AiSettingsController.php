<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Ai\Actions\ActivateProvider;
use App\Modules\Ai\Actions\CheckProvider;
use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Enums\ProviderKind;
use App\Modules\Ai\Models\AiProvider;
use App\Modules\Ai\Services\UsageRecorder;
use App\Modules\Conversation\Services\ConversationAvailability;
use App\Modules\Subscription\Actions\RevisePlan;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** API key tidak pernah lewat halaman ini. Key hanya ada di `.env` pada server. */
class AiSettingsController extends Controller
{
    private const array KEY_NAMES = ['openai' => 'OPENAI_API_KEY', 'anthropic' => 'ANTHROPIC_API_KEY', 'gemini' => 'GEMINI_API_KEY'];

    public function __construct(private readonly Settings $settings, private readonly AuditLogger $audit) {}

    public function show(): Response
    {
        return Inertia::render('admin/ai/settings', [
            'providers' => AiProvider::orderBy('id')->get()->map(fn (AiProvider $provider) => [
                'code' => $provider->code,
                'kind' => $provider->kind->value,
                'name' => $provider->name,
                'model' => $provider->model,
                'is_active' => $provider->is_active,
                'is_configured' => $provider->isConfigured(),
                'env_name' => self::KEY_NAMES[$provider->driver],
                'prices' => $this->prices($provider),
            ]),
            'general' => $this->general(),
            'costToday' => UsageRecorder::costToday() / 1_000_000,
        ]);
    }

    public function update(Request $request, RevisePlan $plans): RedirectResponse
    {
        $data = $request->validate([
            'sessions_enabled' => ['required', 'boolean'],
            'daily_cost_limit' => ['required', 'numeric', 'min:0', 'max:100000'],
            'free_minutes' => ['required', 'integer', 'min:0', 'max:600'],
        ]);
        $userId = (int) $request->user()?->getAuthIdentifier();

        DB::transaction(function () use ($data, $userId, $plans): void {
            $before = $this->general();
            $this->settings->put(ConversationAvailability::ENABLED, (bool) $data['sessions_enabled'], $userId);
            $this->settings->put(UsageRecorder::DAILY_LIMIT, (int) round(1_000_000 * (float) $data['daily_cost_limit']), $userId);
            $plans->handle(SubscriptionPlan::FREE, ['ai_quota_seconds' => 60 * (int) $data['free_minutes']]);
            $this->audit->record('ai.settings_updated', null, $before, $this->general());
        });

        return $this->saved();
    }

    public function updateProvider(Request $request, AiProvider $provider): RedirectResponse
    {
        $isVoice = $provider->kind === ProviderKind::Voice;
        $price = ['required', 'numeric', 'min:0', 'max:1000'];
        $data = $request->validate([
            'model' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            ...($isVoice ? ['per_minute' => $price] : ['input' => $price, 'output' => $price]),
        ]);

        DB::transaction(function () use ($provider, $data, $isVoice): void {
            $before = ['model' => $provider->model, ...$this->prices($provider)];
            $micros = fn (string $name): int => (int) round(1_000_000 * (float) $data[$name]);
            $provider->update(['model' => $data['model'], ...($isVoice
                ? ['cost_per_minute_micros' => $micros('per_minute')]
                : ['input_cost_micros' => $micros('input'), 'output_cost_micros' => $micros('output')])]);
            $this->audit->record('ai.provider_updated', $provider, $before, ['model' => $provider->model, ...$this->prices($provider)]);
        });

        return $this->saved();
    }

    public function activate(AiProvider $provider, ActivateProvider $activate): RedirectResponse
    {
        if (! $provider->isConfigured()) {
            throw ValidationException::withMessages([$provider->code => __('Add :name to the .env file first.', ['name' => self::KEY_NAMES[$provider->driver]])]);
        }

        DB::transaction(function () use ($provider, $activate): void {
            $before = AiProvider::where('kind', $provider->kind)->where('is_active', true)->value('code');
            $activate->handle($provider);
            $this->audit->record('ai.provider_activated', $provider, ['provider' => $before], ['provider' => $provider->code]);
        });

        return $this->saved();
    }

    /** Mencoba API key dan nama model. Tidak ada percakapan yang dibuat, jadi tidak ada biaya. */
    public function check(AiProvider $provider, CheckProvider $check): RedirectResponse
    {
        try {
            $check->handle($provider);
            Inertia::flash('toast', ['type' => 'success', 'message' => __(':name accepts the key and the model.', ['name' => $provider->name])]);
        } catch (AiFailure $e) {
            throw ValidationException::withMessages([$provider->code => $e->getMessage()]);
        }

        return back();
    }

    /** @return array{sessions_enabled: bool, daily_cost_limit: float, free_minutes: int} */
    private function general(): array
    {
        return [
            'sessions_enabled' => $this->settings->get(ConversationAvailability::ENABLED, true) === true,
            'daily_cost_limit' => (int) $this->settings->get(UsageRecorder::DAILY_LIMIT, 0) / 1_000_000,
            'free_minutes' => intdiv(SubscriptionPlan::current(SubscriptionPlan::FREE)->ai_quota_seconds, 60),
        ];
    }

    /** @return array<string, float> dalam USD */
    private function prices(AiProvider $provider): array
    {
        return $provider->kind === ProviderKind::Voice
            ? ['per_minute' => (int) $provider->cost_per_minute_micros / 1_000_000]
            : ['input' => (int) $provider->input_cost_micros / 1_000_000, 'output' => (int) $provider->output_cost_micros / 1_000_000];
    }

    private function saved(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }
}
