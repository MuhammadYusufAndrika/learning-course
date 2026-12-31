<?php

namespace App\Modules\Ai\Services;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\GeneratedText;
use App\Modules\Ai\Contracts\TextGenerator;
use App\Modules\Ai\Contracts\TextTask;
use App\Modules\Ai\Contracts\VoiceClosing;
use App\Modules\Ai\Contracts\VoiceConnection;
use App\Modules\Ai\Contracts\VoiceGateway;
use App\Modules\Ai\Contracts\VoiceProfile;
use App\Modules\Ai\Contracts\VoiceRequest;
use App\Modules\Ai\Drivers\Text\ClaudeText;
use App\Modules\Ai\Drivers\Text\GeminiText;
use App\Modules\Ai\Drivers\Text\OpenAiText;
use App\Modules\Ai\Drivers\Text\TextDriver;
use App\Modules\Ai\Drivers\Voice\GeminiVoice;
use App\Modules\Ai\Drivers\Voice\OpenAiVoice;
use App\Modules\Ai\Drivers\Voice\VoiceDriver;
use App\Modules\Ai\Enums\ProviderKind;
use App\Modules\Ai\Models\AiProvider;
use Illuminate\Support\Facades\Log;

/** Meneruskan permintaan ke penyedia yang dipilih admin, lalu mencatat biayanya. */
class AiRouter implements TextGenerator, VoiceGateway
{
    /** Claude tidak menyediakan percakapan suara lewat API, jadi tidak ada di daftar suara. */
    private const array VOICE = ['openai' => OpenAiVoice::class, 'gemini' => GeminiVoice::class];

    private const array TEXT = ['anthropic' => ClaudeText::class, 'openai' => OpenAiText::class, 'gemini' => GeminiText::class];

    public function __construct(private readonly UsageRecorder $usage) {}

    public function isReady(): bool
    {
        return $this->active(ProviderKind::Text)?->isConfigured() ?? false;
    }

    public function generate(TextTask $task): GeneratedText
    {
        $provider = $this->configured(ProviderKind::Text);
        /** @var TextDriver $driver */
        $driver = app(self::TEXT[$provider->driver]);
        $text = $driver->generate($provider->model, $task);
        $this->usage->text($provider, $task->purpose, $text->model, $task->userId, $task->sessionId, $text->inputTokens, $text->outputTokens);

        return $text;
    }

    public function current(): ?VoiceProfile
    {
        $provider = $this->active(ProviderKind::Voice);

        return $provider?->isConfigured() ? new VoiceProfile($provider->id, $provider->driver) : null;
    }

    public function protocol(int $providerId): string
    {
        return AiProvider::findOrFail($providerId)->driver;
    }

    public function connect(int $providerId, VoiceRequest $request): VoiceConnection
    {
        $provider = AiProvider::findOrFail($providerId);

        if (! $provider->isConfigured()) {
            throw AiFailure::notConfigured($provider->name);
        }

        return $this->voiceDriver($provider)->connect($provider->model, $request);
    }

    public function close(int $providerId, string $sessionId): VoiceClosing
    {
        $provider = AiProvider::findOrFail($providerId);
        $closing = $provider->isConfigured() ? $this->voiceDriver($provider)->close($sessionId) : new VoiceClosing(false);

        if (! $closing->confirmed) {
            Log::warning('AI voice session could not be closed at the provider.', ['provider' => $provider->code, 'session' => $sessionId]);
        }

        return $closing;
    }

    public function recordUsage(int $providerId, int $userId, int $sessionId, int $seconds): void
    {
        $this->usage->voice(AiProvider::findOrFail($providerId), $userId, $sessionId, $seconds);
    }

    /** @return list<string> */
    public static function drivers(ProviderKind $kind): array
    {
        return array_keys($kind === ProviderKind::Voice ? self::VOICE : self::TEXT);
    }

    private function active(ProviderKind $kind): ?AiProvider
    {
        return AiProvider::where('kind', $kind)->where('is_active', true)->first();
    }

    private function configured(ProviderKind $kind): AiProvider
    {
        $provider = $this->active($kind);

        return $provider?->isConfigured() ? $provider : throw AiFailure::notConfigured($provider->name ?? 'AI');
    }

    private function voiceDriver(AiProvider $provider): VoiceDriver
    {
        /** @var VoiceDriver */
        return app(self::VOICE[$provider->driver]);
    }
}
