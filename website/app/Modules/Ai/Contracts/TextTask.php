<?php

namespace App\Modules\Ai\Contracts;

use App\Modules\Ai\Enums\AiPurpose;

final readonly class TextTask
{
    /** @param array<string, mixed> $schema JSON Schema; semua properti wajib dan additionalProperties false */
    public function __construct(
        public AiPurpose $purpose,
        public string $instructions,
        public string $input,
        public array $schema,
        public ?int $userId = null,
        public ?int $sessionId = null,
    ) {}
}
