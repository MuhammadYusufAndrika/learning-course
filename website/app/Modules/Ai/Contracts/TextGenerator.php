<?php

namespace App\Modules\Ai\Contracts;

/** Model teks dengan jawaban JSON. Penyedianya dipilih admin. */
interface TextGenerator
{
    public function isReady(): bool;

    /** @throws AiFailure */
    public function generate(TextTask $task): GeneratedText;
}
