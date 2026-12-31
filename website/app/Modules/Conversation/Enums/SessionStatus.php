<?php

namespace App\Modules\Conversation\Enums;

enum SessionStatus: string
{
    /** Pilihan tersimpan, kuota belum ditahan. */
    case Created = 'created';

    /** Kuota ditahan, menunggu penyedia. */
    case Initializing = 'initializing';

    case Active = 'active';

    /** Sedang ditutup di penyedia. */
    case Ending = 'ending';

    case Completed = 'completed';

    /** Tidak pernah tersambung, jadi tidak memotong kuota. */
    case Failed = 'failed';

    /** Dibatalkan sebelum dimulai. */
    case Canceled = 'canceled';

    public function isOver(): bool
    {
        return in_array($this, [self::Completed, self::Failed, self::Canceled], true);
    }
}
