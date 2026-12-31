<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Contracts\Device;
use App\Modules\Identity\Contracts\Devices;
use App\Modules\Identity\Models\DeviceToken;
use App\Modules\Identity\Models\UserSession;
use Illuminate\Database\Eloquent\Builder;

class DeviceRegistry implements Devices
{
    public function of(int $userId): array
    {
        return array_values($this->active()->where('user_id', $userId)->get()->map(self::device(...))->all());
    }

    public function find(int $deviceId): ?Device
    {
        $row = $this->active()->find($deviceId);

        return $row === null ? null : self::device($row);
    }

    public function forget(int $deviceId): void
    {
        DeviceToken::whereKey($deviceId)->delete();
    }

    /** Token pindah ke akun yang terakhir masuk di perangkat itu, jadi akun sebelumnya tidak lagi mengirim ke sana. */
    public function register(UserSession $session, string $token): void
    {
        DeviceToken::where('user_session_id', $session->id)->where('token', '!=', $token)->delete();
        DeviceToken::updateOrCreate(['token' => $token], [
            'user_id' => $session->user_id,
            'user_session_id' => $session->id,
            'platform' => $session->platform,
            'last_seen_at' => now(),
        ]);
    }

    /** @return Builder<DeviceToken> */
    private function active(): Builder
    {
        // Token FCM di Android berhenti berlaku setelah 270 hari tanpa dipakai.
        return DeviceToken::query()->where('last_seen_at', '>', now()->subDays(270))
            ->whereIn('user_session_id', UserSession::query()->active()->select('id'));
    }

    private static function device(DeviceToken $row): Device
    {
        return new Device($row->id, $row->platform, $row->token);
    }
}
