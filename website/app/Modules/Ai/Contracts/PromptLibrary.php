<?php

namespace App\Modules\Ai\Contracts;

/** Prompt yang sedang aktif. Versinya diatur admin. */
interface PromptLibrary
{
    public function active(string $key): Prompt;
}
