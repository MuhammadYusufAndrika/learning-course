<?php

namespace App\Modules\Conversation\Enums;

enum EvaluationStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';

    /** Siswa bicara terlalu sedikit untuk dinilai. */
    case NotEnoughSpeech = 'not_enough_speech';

    case Failed = 'failed';
}
