<?php

namespace App\Modules\Ai\Contracts;

/** Percakapan suara. Penyedianya dipilih admin; session tetap memakai penyedia saat ia dibuat. */
interface VoiceGateway
{
    /** Null jika belum ada penyedia suara yang siap dipakai. */
    public function current(): ?VoiceProfile;

    public function protocol(int $providerId): string;

    /** @throws AiFailure */
    public function connect(int $providerId, VoiceRequest $request): VoiceConnection;

    public function close(int $providerId, string $sessionId): VoiceClosing;

    public function recordUsage(int $providerId, int $userId, int $sessionId, int $seconds): void;
}
