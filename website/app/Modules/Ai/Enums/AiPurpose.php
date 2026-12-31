<?php

namespace App\Modules\Ai\Enums;

enum AiPurpose: string
{
    case Voice = 'voice';
    case Evaluation = 'evaluation';
    case Grading = 'grading';
}
