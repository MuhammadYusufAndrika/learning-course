<?php

namespace App\Modules\Ai\Enums;

enum PromptStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Retired = 'retired';
}
