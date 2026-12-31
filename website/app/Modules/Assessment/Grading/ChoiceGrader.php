<?php

namespace App\Modules\Assessment\Grading;

class ChoiceGrader implements QuestionGrader
{
    public function grade(array $key, array $answer): Grade
    {
        return ($answer['option'] ?? null) === $key['correct'] ? Grade::correct() : Grade::wrong();
    }
}
