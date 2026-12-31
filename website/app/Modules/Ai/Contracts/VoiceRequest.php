<?php

namespace App\Modules\Ai\Contracts;

final readonly class VoiceRequest
{
    /** @param array<string, string> $voices nama suara menurut driver */
    public function __construct(
        public string $offer,
        public string $instructions,
        public string $opening,
        public array $voices,
        public string $safetyId,
    ) {}
}
