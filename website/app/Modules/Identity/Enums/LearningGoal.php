<?php

namespace App\Modules\Identity\Enums;

enum LearningGoal: string
{
    case Travel = 'travel';
    case Work = 'work';
    case Study = 'study';
    case Exam = 'exam';
    case Family = 'family';
    case Hobby = 'hobby';
}
