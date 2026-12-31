<?php

namespace App\Modules\Ai\Services;

use App\Modules\Ai\Contracts\Prompt;
use App\Modules\Ai\Contracts\PromptLibrary;
use App\Modules\Ai\Enums\PromptStatus;
use App\Modules\Ai\Models\AiPromptVersion;

class PromptStore implements PromptLibrary
{
    /** Urutan ini juga dipakai di halaman admin. */
    public const array KEYS = [
        'base', 'correction',
        'level.A1', 'level.A2', 'level.B1', 'level.B2', 'level.C1', 'level.C2',
        'mode.guided', 'mode.free', 'mode.roleplay',
        'evaluation', 'grading',
    ];

    public function active(string $key): Prompt
    {
        $prompt = AiPromptVersion::where('key', $key)->where('status', PromptStatus::Active)->firstOrFail();

        return new Prompt($prompt->id, $prompt->key, $prompt->version, $prompt->content);
    }
}
