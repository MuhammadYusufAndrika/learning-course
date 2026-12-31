<?php

namespace App\Modules\Identity\Contracts;

final readonly class Device
{
    public function __construct(public int $id, public string $platform, public string $token) {}
}
