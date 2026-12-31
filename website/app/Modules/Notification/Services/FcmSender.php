<?php

namespace App\Modules\Notification\Services;

use App\Modules\Notification\Contracts\PushMessage;
use App\Modules\Notification\Contracts\PushSender;
use App\Support\Google\GoogleFailure;
use App\Support\Google\ServiceAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** @see https://firebase.google.com/docs/reference/fcm/rest/v1/projects.messages/send */
class FcmSender implements PushSender
{
    private const string SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private readonly ServiceAccount $account;

    public function __construct()
    {
        $path = config('services.firebase.service_account');
        $this->account = new ServiceAccount(is_string($path) ? $path : null);
    }

    public function isConfigured(): bool
    {
        return $this->account->isConfigured();
    }

    public function send(string $token, PushMessage $message): bool
    {
        $custom = config('services.firebase.api_url');
        $base = is_string($custom) && $custom !== '' ? rtrim($custom, '/') : 'https://fcm.googleapis.com';

        try {
            $response = Http::withToken($this->account->token(self::SCOPE))->acceptJson()->connectTimeout(5)->timeout(15)
                ->post("$base/v1/projects/{$this->account->projectId()}/messages:send", ['message' => [
                    'fid' => $token,
                    'notification' => ['title' => $message->title, 'body' => $message->body],
                    'data' => $message->data,
                    'android' => ['priority' => 'HIGH', 'notification' => ['channel_id' => $message->channel]],
                ]]);
        } catch (ConnectionException $e) {
            throw new GoogleFailure('Firebase cannot be reached.', previous: $e);
        }

        if ($response->successful()) {
            return true;
        }

        // 404: aplikasinya sudah dihapus. 403 SENDER_ID_MISMATCH: berasal dari project Firebase lain.
        $details = $response->json('error.details');
        $codes = is_array($details) ? array_column($details, 'errorCode') : [];

        if ($response->status() === 404 || in_array('UNREGISTERED', $codes, true) || in_array('SENDER_ID_MISMATCH', $codes, true)) {
            return false;
        }

        throw new GoogleFailure(mb_substr("Firebase {$response->status()}: ".((string) $response->json('error.message') ?: 'unexpected answer'), 0, 480));
    }
}
