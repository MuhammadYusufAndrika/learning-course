<?php

namespace App\Modules\Ai\Contracts;

final readonly class GeneratedText
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public array $data,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
    ) {}
}
