<?php

namespace App\Modules\Ai\Contracts;

use RuntimeException;

/** Penyedia AI menolak atau tidak bisa dihubungi. Pesannya untuk admin, bukan untuk siswa. */
class AiFailure extends RuntimeException
{
    public static function notConfigured(string $provider): self
    {
        return new self("$provider: the API key is not set.");
    }
}
