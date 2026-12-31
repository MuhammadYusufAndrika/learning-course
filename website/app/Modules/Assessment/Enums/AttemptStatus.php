<?php

namespace App\Modules\Assessment\Enums;

enum AttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';

    /** Ditutup server setelah tenggat dan dinilai dari jawaban yang tersimpan. */
    case Expired = 'expired';
}
