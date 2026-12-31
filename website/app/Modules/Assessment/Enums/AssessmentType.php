<?php

namespace App\Modules\Assessment\Enums;

enum AssessmentType: string
{
    case Placement = 'placement';
    case Module = 'module';
    case Course = 'course';
    case Level = 'level';
}
