<?php

namespace Tests\Support;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\GeneratedText;
use App\Modules\Ai\Contracts\TextGenerator;
use App\Modules\Ai\Contracts\TextTask;

/** Model teks palsu, hanya untuk test. */
class FakeText implements TextGenerator
{
    public bool $ready = true;

    public ?TextTask $task = null;

    /** @param array<string, mixed>|null $answer null berarti penyedia gagal */
    public function __construct(public ?array $answer = null) {}

    public function isReady(): bool
    {
        return $this->ready;
    }

    public function generate(TextTask $task): GeneratedText
    {
        $this->task = $task;

        return $this->answer === null ? throw new AiFailure('HTTP 500') : new GeneratedText($this->answer, 'fake-model', 100, 50);
    }
}
