<?php

namespace App\Support\Api;

use Exception;

/** Kegagalan yang boleh dilihat klien API, dengan kode yang stabil. */
class ApiException extends Exception
{
    /** @param array<string, mixed> $details */
    public function __construct(
        public readonly string $errorCode,
        public readonly int $status,
        string $message,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    public static function unauthenticated(string $code = 'unauthenticated'): self
    {
        return new self($code, 401, __('Please sign in again.'));
    }

    // Kegagalan yang diperkirakan, tidak perlu masuk log error.
    public function report(): bool
    {
        return true;
    }
}
