<?php

namespace App\Modules\Learning\Enums;

enum CompletionType: string
{
    case Viewed = 'viewed';
    case ExercisePassed = 'exercise_passed';
}
