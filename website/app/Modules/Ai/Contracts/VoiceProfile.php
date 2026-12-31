<?php

namespace App\Modules\Ai\Contracts;

/** Yang perlu diketahui klien sebelum menyambung: bahasa peristiwa di data channel berbeda tiap penyedia. */
final readonly class VoiceProfile
{
    public function __construct(public int $providerId, public string $protocol) {}
}
