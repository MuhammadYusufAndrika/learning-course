<?php

namespace App\Modules\Notification\Contracts;

use App\Support\Google\GoogleFailure;

interface PushSender
{
    public function isConfigured(): bool;

    /**
     * @param  string  $token  Firebase Installation ID perangkatnya
     * @return bool false jika perangkatnya tidak terdaftar lagi dan harus dihapus
     *
     * @throws GoogleFailure gagal untuk sementara, boleh dicoba lagi
     */
    public function send(string $token, PushMessage $message): bool;
}
