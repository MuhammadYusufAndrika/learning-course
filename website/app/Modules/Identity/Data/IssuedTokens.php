<?php

namespace App\Modules\Identity\Data;

use App\Modules\Identity\Models\UserSession;
use Carbon\CarbonInterface;

/** Token asli hanya ada di objek ini. Database menyimpan hash-nya. */
final readonly class IssuedTokens
{
    public function __construct(
        public UserSession $session,
        public string $accessToken,
        public CarbonInterface $accessExpiresAt,
        public string $refreshToken,
    ) {}
}
