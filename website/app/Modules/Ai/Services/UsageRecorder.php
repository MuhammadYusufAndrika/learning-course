<?php

namespace App\Modules\Ai\Services;

use App\Models\User;
use App\Modules\Ai\Enums\AiPurpose;
use App\Modules\Ai\Models\AiProvider;
use App\Modules\Ai\Models\AiUsageRecord;
use App\Modules\Ai\Notifications\DailyCostReached;
use App\Modules\Identity\Enums\PermissionCode;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/** Mencatat perkiraan biaya tiap pemakaian dan memberi tahu admin saat batas harian terlewati. */
class UsageRecorder
{
    public const string DAILY_LIMIT = 'ai.daily_cost_limit_micros';

    public function __construct(private readonly Settings $settings) {}

    public function voice(AiProvider $provider, int $userId, int $sessionId, int $seconds): void
    {
        // Sebagian penyedia menagih durasi minimum walau percakapannya lebih pendek.
        $charged = max($seconds, (int) ($provider->settings['minimum_seconds'] ?? 0));

        $this->save($provider, AiPurpose::Voice, $provider->model, $userId, $sessionId, [
            'seconds' => $seconds,
            'estimated_cost_micros' => (int) ceil($charged * (int) $provider->cost_per_minute_micros / 60),
        ]);
    }

    public function text(AiProvider $provider, AiPurpose $purpose, string $model, ?int $userId, ?int $sessionId, int $input, int $output): void
    {
        $this->save($provider, $purpose, $model, $userId, $sessionId, [
            'input_tokens' => $input,
            'output_tokens' => $output,
            'estimated_cost_micros' => (int) ceil(($input * (int) $provider->input_cost_micros + $output * (int) $provider->output_cost_micros) / 1_000_000),
        ]);
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config()->string('ai.report_timezone'))->startOfDay()->utc();
    }

    public static function costToday(): int
    {
        return (int) AiUsageRecord::where('occurred_at', '>=', self::today())->sum('estimated_cost_micros');
    }

    /** @param array<string, int> $values */
    private function save(AiProvider $provider, AiPurpose $purpose, string $model, ?int $userId, ?int $sessionId, array $values): void
    {
        AiUsageRecord::create([
            'user_id' => $userId,
            'ai_session_id' => $sessionId,
            'ai_provider_id' => $provider->id,
            'purpose' => $purpose,
            'model' => $model,
            'currency' => $provider->cost_currency,
            'occurred_at' => now(),
            ...$values,
        ]);

        $this->alert();
    }

    private function alert(): void
    {
        $limit = (int) $this->settings->get(self::DAILY_LIMIT, 0);

        if ($limit === 0 || ($cost = self::costToday()) < $limit) {
            return;
        }

        // Cukup satu pemberitahuan untuk tiap hari.
        if (Cache::add('ai:cost-alert:'.self::today()->toDateString(), true, now()->addDays(2))) {
            Notification::send(
                User::whereRelation('roles.permissions', 'code', PermissionCode::AiManage->value)->get(),
                new DailyCostReached($cost, $limit),
            );
        }
    }
}
