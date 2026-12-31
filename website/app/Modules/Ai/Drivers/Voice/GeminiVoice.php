<?php

namespace App\Modules\Ai\Drivers\Voice;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\VoiceClosing;
use App\Modules\Ai\Contracts\VoiceConnection;
use App\Modules\Ai\Contracts\VoiceRequest;
use App\Modules\Ai\Services\ProviderHttp;

/**
 * Gemini Live lewat WebRTC. Penyedia ini tidak melaporkan durasi resmi, jadi kuota memakai jam server.
 *
 * @see https://ai.google.dev/gemini-api/docs/live-api/live-interactions
 */
class GeminiVoice implements VoiceDriver
{
    public function __construct(private readonly ProviderHttp $http) {}

    public function connect(string $model, VoiceRequest $request): VoiceConnection
    {
        $id = $this->http->gemini('interactions', [
            'model' => $model,
            'store' => false,
            'system_instruction' => "{$request->instructions}\n\n{$request->opening}",
            'generation_config' => [
                'thinking_level' => 'minimal',
                'speech_config' => [['voice' => $request->voices['gemini'] ?? 'Kore', 'language' => 'de-DE']],
            ],
        ])['id'] ?? null;

        if (! is_string($id)) {
            throw new AiFailure('Gemini: the answer has no interaction ID.');
        }

        // Sambungan dengan token terbatas ini tidak boleh mengubah instruksi. Dengan API key, browser bisa.
        $token = $this->http->gemini("interactions/$id/auth_tokens", ['expire_time' => now()->addMinutes(2)->toIso8601ZuluString()])['auth_token'] ?? null;

        if (! is_string($token)) {
            throw new AiFailure('Gemini: the answer has no token.');
        }

        $sdp = $this->http->gemini("interactions/$id:webrtc?auth_token=".rawurlencode($token), ['offer_sdp' => $request->offer], withKey: false)['answer_sdp'] ?? null;

        if (! is_string($sdp)) {
            throw new AiFailure('Gemini: the answer has no SDP.');
        }

        return new VoiceConnection($id, $sdp);
    }

    public function close(string $sessionId): VoiceClosing
    {
        try {
            $this->http->gemini("interactions/$sessionId/cancel", [], timeout: 5);
        } catch (AiFailure $e) {
            // 404 dan 409 berarti sudah selesai lebih dulu.
            return new VoiceClosing(preg_match('/HTTP (404|409)/', $e->getMessage()) === 1);
        }

        return new VoiceClosing(true);
    }
}
