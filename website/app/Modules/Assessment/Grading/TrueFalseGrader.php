<?php

namespace App\Modules\Assessment\Grading;

class TrueFalseGrader implements QuestionGrader
{
    public function grade(array $key, array $answer): Grade
    {
        return ($answer['value'] ?? null) === $key['correct'] ? Grade::correct() : Grade::wrong();
    }
}
