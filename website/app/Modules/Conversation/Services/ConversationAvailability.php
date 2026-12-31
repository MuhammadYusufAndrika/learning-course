<?php

namespace App\Modules\Conversation\Services;

use App\Modules\Ai\Contracts\VoiceGateway;
use App\Support\Api\ApiException;
use App\Support\Settings;

class ConversationAvailability
{
    /** Sakelar admin untuk menghentikan percakapan baru. */
    public const string ENABLED = 'ai.sessions_enabled';

    public function __construct(private readonly VoiceGateway $voice, private readonly Settings $settings) {}

    /** @return 'open'|'paused'|'not_configured' */
    public function state(): string
    {
        return match (true) {
            $this->voice->current() === null => 'not_configured',
            $this->settings->get(self::ENABLED, true) !== true => 'paused',
            default => 'open',
        };
    }

    public function ensureOpen(): void
    {
        match ($this->state()) {
            'not_configured' => throw new ApiException('not_configured', 503, __('AI conversations are not set up yet.')),
            'paused' => throw new ApiException('ai_paused', 503, __('AI conversations are paused for now. Please try again later.')),
            default => null,
        };
    }
}
