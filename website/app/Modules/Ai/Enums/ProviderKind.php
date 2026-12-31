<?php

namespace App\Modules\Ai\Enums;

enum ProviderKind: string
{
    /** Percakapan suara langsung. */
    case Voice = 'voice';

    /** Evaluasi percakapan dan penilaian jawaban. */
    case Text = 'text';
}
