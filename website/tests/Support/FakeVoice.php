<?php

namespace Tests\Support;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\VoiceClosing;
use App\Modules\Ai\Contracts\VoiceConnection;
use App\Modules\Ai\Contracts\VoiceGateway;
use App\Modules\Ai\Contracts\VoiceProfile;
use App\Modules\Ai\Contracts\VoiceRequest;
use App\Modules\Ai\Enums\ProviderKind;
use App\Modules\Ai\Models\AiProvider;
use Illuminate\Support\Str;

/** Penyedia suara palsu, hanya untuk test. */
class FakeVoice implements VoiceGateway
{
    public bool $ready = true;

    public bool $refuses = false;

    public ?VoiceRequest $request = null;

    public VoiceClosing $closing;

    /** @var list<string> */
    public array $closed = [];

    /** @var list<int> */
    public array $usage = [];

    public function __construct()
    {
        $this->closing = new VoiceClosing(true);
    }

    public function current(): ?VoiceProfile
    {
        return $this->ready ? new VoiceProfile(AiProvider::where('kind', ProviderKind::Voice)->firstOrFail()->id, 'openai') : null;
    }

    public function protocol(int $providerId): string
    {
        return 'openai';
    }

    public function connect(int $providerId, VoiceRequest $request): VoiceConnection
    {
        $this->request = $request;

        return $this->refuses ? throw new AiFailure('OpenAI: HTTP 500') : new VoiceConnection('live_'.Str::random(10), "v=0\r\nanswer");
    }

    public function close(int $providerId, string $sessionId): VoiceClosing
    {
        $this->closed[] = $sessionId;

        return $this->closing;
    }

    public function recordUsage(int $providerId, int $userId, int $sessionId, int $seconds): void
    {
        $this->usage[] = $seconds;
    }
}
