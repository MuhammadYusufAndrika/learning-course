<?php

namespace App\Modules\Ai\Contracts;

final readonly class VoiceConnection
{
    public function __construct(public string $sessionId, public string $answer) {}
}
