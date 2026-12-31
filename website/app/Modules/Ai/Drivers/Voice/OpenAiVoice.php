<?php

namespace App\Modules\Ai\Drivers\Voice;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\VoiceClosing;
use App\Modules\Ai\Contracts\VoiceConnection;
use App\Modules\Ai\Contracts\VoiceRequest;
use App\Modules\Ai\Services\ProviderHttp;
use Throwable;
use WebSocket\Client;
use WebSocket\Exception\HandshakeException;
use WebSocket\Message\Text;

/**
 * OpenAI GPT-Live lewat WebRTC.
 *
 * @see https://developers.openai.com/api/docs/guides/live-conversations.md
 */
class OpenAiVoice implements VoiceDriver
{
    /** Bagian ini dikenali GPT-Live menurut judulnya, jadi judulnya tidak diterjemahkan. */
    private const string POLICIES = <<<'TEXT'


        Backchannel policy: Use few backchannels. Do not talk over the learner.
        Interruption policy: Stop speaking when the learner interrupts. Listen to what they say.
        Delegation policy: There is no backend and there are no tools. Never delegate. Answer everything yourself.
        When you ask a question, give the learner plenty of time to answer. Silence alone is not a reason to follow up.
        TEXT;

    private const int CLOSE_TIMEOUT = 5;

    public function __construct(private readonly ProviderHttp $http) {}

    public function connect(string $model, VoiceRequest $request): VoiceConnection
    {
        $answer = $this->http->openai('live/sessions', [
            'session' => [
                'model' => $model,
                'instructions' => $request->instructions.self::POLICIES,
                'input' => [[
                    'type' => 'message',
                    'role' => 'developer',
                    'content' => [['type' => 'input_text', 'text' => $request->opening]],
                ]],
                'audio' => ['output' => ['voice' => $request->voices['openai'] ?? 'juni']],
                'speech_eagerness' => 'low',
                'store' => false,
                'safety_identifier' => $request->safetyId,
                'delegation' => ['type' => 'client'],
                // Browser hanya boleh membisukan mikrofon dan menutup, tidak mengubah instruksi.
                'client' => ['data_channel' => [
                    'allowed_client_events' => ['session.input_audio.mute', 'session.input_audio.unmute', 'session.close'],
                    'allowed_server_events' => 'all',
                ]],
            ],
            'transport' => ['type' => 'webrtc', 'sdp' => $request->offer],
        ]);

        $id = $answer['session']['id'] ?? null;
        $sdp = $answer['transport']['sdp'] ?? null;

        if (! is_string($id) || ! is_string($sdp)) {
            throw new AiFailure('OpenAI: the answer has no session or SDP.');
        }

        return new VoiceConnection($id, $sdp);
    }

    /** WebSocket singkat ke session yang berjalan: minta tutup, lalu baca durasi resminya. */
    public function close(string $sessionId): VoiceClosing
    {
        $url = preg_replace('/^http/', 'ws', config()->string('ai.urls.openai')).'/live/sessions/'.rawurlencode($sessionId).'/attach';
        $client = (new Client($url))->setTimeout(self::CLOSE_TIMEOUT)
            ->addHeader('Authorization', 'Bearer '.config()->string('ai.keys.openai'));
        $until = microtime(true) + self::CLOSE_TIMEOUT;
        $seconds = null;

        try {
            $client->connect();
            $client->text(json_encode(['type' => 'session.close'], JSON_THROW_ON_ERROR));

            while (microtime(true) < $until) {
                $message = $client->receive();
                $event = $message instanceof Text ? json_decode($message->getContent(), true) : [];

                if (is_numeric($event['usage']['seconds'] ?? null)) {
                    $seconds = (int) ceil((float) $event['usage']['seconds']);
                }

                if (($event['type'] ?? null) === 'session.closed') {
                    return new VoiceClosing(true, $seconds);
                }
            }
        } catch (HandshakeException $e) {
            // 4xx berarti session sudah tidak ada, misalnya karena tab browser ditutup lebih dulu.
            $status = (int) $e->getResponse()?->getStatusCode();

            return new VoiceClosing($status >= 400 && $status < 500 && ! in_array($status, [401, 403, 429], true), $seconds);
        } catch (Throwable) {
            return new VoiceClosing(false, $seconds);
        } finally {
            try {
                $client->disconnect();
            } catch (Throwable) {
                // Sudah terputus.
            }
        }

        return new VoiceClosing(false, $seconds);
    }
}
