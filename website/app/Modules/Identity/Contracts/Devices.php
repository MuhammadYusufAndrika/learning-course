<?php

namespace App\Modules\Identity\Contracts;

/** Perangkat yang masih masuk dan mengizinkan push. */
interface Devices
{
    /** @return list<Device> */
    public function of(int $userId): array;

    public function find(int $deviceId): ?Device;

    /** Layanan push menyatakan tokennya tidak berlaku lagi. */
    public function forget(int $deviceId): void;
}
