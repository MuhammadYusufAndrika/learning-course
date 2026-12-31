<?php

namespace App\Modules\Conversation\Enums;

enum EndReason: string
{
    case User = 'user';

    /** Batas 15 menit atau kuota yang tersisa sudah habis. */
    case TimeLimit = 'time_limit';

    /** Tanda hidup dari klien berhenti. */
    case ConnectionLost = 'connection_lost';

    /** Klien melaporkan suara tidak pernah tersambung. */
    case ConnectionFailed = 'connection_failed';

    /** Penyedia menolak atau tidak bisa dihubungi. */
    case ProviderFailed = 'provider_failed';
}
