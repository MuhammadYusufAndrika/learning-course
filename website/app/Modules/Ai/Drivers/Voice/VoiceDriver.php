<?php

namespace App\Modules\Ai\Drivers\Voice;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\VoiceClosing;
use App\Modules\Ai\Contracts\VoiceConnection;
use App\Modules\Ai\Contracts\VoiceRequest;

interface VoiceDriver
{
    /** @throws AiFailure */
    public function connect(string $model, VoiceRequest $request): VoiceConnection;

    /** Tidak pernah gagal: percakapan harus bisa diselesaikan walau penyedianya sedang mati. */
    public function close(string $sessionId): VoiceClosing;
}
