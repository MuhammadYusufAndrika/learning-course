<?php

namespace Tests\Feature\Ai;

use App\Models\User;
use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\VoiceGateway;
use App\Modules\Ai\Contracts\VoiceRequest;
use App\Modules\Ai\Drivers\Voice\GeminiVoice;
use App\Modules\Ai\Drivers\Voice\OpenAiVoice;
use App\Modules\Ai\Models\AiProvider;
use App\Modules\Ai\Models\AiUsageRecord;
use App\Modules\Ai\Services\UsageRecorder;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Models\AiTutor;
use App\Modules\Learning\Models\CefrLevel;
use Database\Seeders\ConversationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VoiceDriversTest extends TestCase
{
    use RefreshDatabase;

    /** @var resource|null */
    private $server = null;

    /** @var array<int, resource> */
    private array $pipes = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.keys' => ['openai' => 'sk-openai', 'anthropic' => null, 'gemini' => 'g-key']]);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        if ($this->server !== null) {
            proc_terminate($this->server);
        }

        parent::tearDown();
    }

    private function request(): VoiceRequest
    {
        return new VoiceRequest("v=0\r\noffer", 'You are Anna.', 'Greet the learner.', ['openai' => 'nuri', 'gemini' => 'Sulafat'], 'abc123');
    }

    public function test_openai_exchanges_the_sdp_without_letting_the_browser_change_instructions(): void
    {
        Http::fake(['api.openai.com/v1/live/sessions' => Http::response([
            'session' => ['id' => 'live_1'], 'transport' => ['type' => 'webrtc', 'sdp' => "v=0\r\nanswer"],
        ], 201)]);

        $connection = app(OpenAiVoice::class)->connect('gpt-live-1.2', $this->request());

        $this->assertSame('live_1', $connection->sessionId);
        $this->assertSame("v=0\r\nanswer", $connection->answer);
        Http::assertSent(function (Request $request): bool {
            $session = $request['session'];

            return $request->hasHeader('Authorization', 'Bearer sk-openai')
                && $request['transport'] === ['type' => 'webrtc', 'sdp' => "v=0\r\noffer"]
                && $session['model'] === 'gpt-live-1.2'
                && str_starts_with($session['instructions'], 'You are Anna.')
                && str_contains($session['instructions'], 'Delegation policy:')
                && $session['audio']['output']['voice'] === 'nuri'
                && $session['store'] === false
                && $session['safety_identifier'] === 'abc123'
                && $session['input'][0]['role'] === 'developer'
                && $session['client']['data_channel']['allowed_client_events'] === ['session.input_audio.mute', 'session.input_audio.unmute', 'session.close'];
        });
        Http::assertSentCount(1);
    }

    public function test_a_refused_session_is_not_tried_again(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429)]);

        try {
            app(OpenAiVoice::class)->connect('gpt-live-1.2', $this->request());
            $this->fail('The provider refused, so this must throw.');
        } catch (AiFailure $e) {
            $this->assertSame('OpenAI: HTTP 429 Quota exceeded', $e->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_gemini_uses_a_limited_token_for_the_connection(): void
    {
        Http::fake([
            '*/interactions' => Http::response(['id' => 'int_1']),
            '*/interactions/int_1/auth_tokens' => Http::response(['auth_token' => 'auth_tokens/aa']),
            '*/interactions/int_1:webrtc*' => Http::response(['answer_sdp' => "v=0\r\nanswer"]),
        ]);

        $connection = app(GeminiVoice::class)->connect('gemini-live-1', $this->request());

        $this->assertSame(['int_1', "v=0\r\nanswer"], [$connection->sessionId, $connection->answer]);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/interactions')
            && $request->hasHeader('x-goog-api-key', 'g-key') && $request['store'] === false
            && $request['generation_config']['speech_config'] === [['voice' => 'Sulafat', 'language' => 'de-DE']]);
        // Dengan API key di sini, browser bisa menimpa instruksi tutor.
        Http::assertSent(fn (Request $request) => str_contains($request->url(), ':webrtc?auth_token=auth_tokens%2Faa')
            && ! $request->hasHeader('x-goog-api-key') && $request['offer_sdp'] === "v=0\r\noffer");
    }

    public function test_gemini_reports_whether_the_session_was_closed(): void
    {
        Http::fakeSequence()->push(['status' => 'cancelled'])->push(['error' => ['message' => 'gone']], 404)->push([], 500);
        $driver = app(GeminiVoice::class);

        $this->assertTrue($driver->close('int_1')->confirmed);
        $this->assertTrue($driver->close('int_1')->confirmed);
        $this->assertFalse($driver->close('int_1')->confirmed);
    }

    public function test_openai_closing_returns_the_official_duration(): void
    {
        $this->startServer('updates');

        $closing = app(OpenAiVoice::class)->close('live_1');

        $this->assertTrue($closing->confirmed);
        $this->assertSame(62, $closing->seconds);
        $this->assertSame("/v1/live/sessions/live_1/attach Bearer sk-openai\n", fgets($this->pipes[1]));
        $this->assertSame('{"type":"session.close"}'."\n", fgets($this->pipes[1]));
    }

    public function test_openai_closing_survives_an_unreachable_provider(): void
    {
        config(['ai.urls.openai' => 'http://127.0.0.1:'.$this->freePort().'/v1']);

        $this->assertFalse(app(OpenAiVoice::class)->close('live_1')->confirmed);
    }

    public function test_the_admin_choice_decides_the_provider_and_the_cost(): void
    {
        $voice = app(VoiceGateway::class);
        $this->assertSame('openai', $voice->current()?->protocol);

        AiProvider::where('code', 'openai-voice')->update(['is_active' => false]);
        AiProvider::where('code', 'gemini-voice')->update(['is_active' => true]);
        $this->assertSame('gemini', $voice->current()?->protocol);

        config(['ai.keys.gemini' => '']);
        $this->assertNull($voice->current());

        // GPT-Live menagih minimal 15 detik, $0,05 per menit.
        $user = User::factory()->create();
        $openai = AiProvider::where('code', 'openai-voice')->firstOrFail();

        foreach ([5 => 12_500, 60 => 50_000, 61 => 50_834] as $seconds => $micros) {
            app(UsageRecorder::class)->voice($openai, $user->id, $this->sessionFor($user, $openai), $seconds);
            $this->assertSame($micros, AiUsageRecord::latest('id')->firstOrFail()->estimated_cost_micros);
        }
    }

    private function sessionFor(User $user, AiProvider $provider): int
    {
        $this->seed(ConversationSeeder::class);

        return AiSession::create([
            'user_id' => $user->id, 'ai_provider_id' => $provider->id, 'ai_tutor_id' => AiTutor::firstOrFail()->id,
            'cefr_level_id' => CefrLevel::firstOrFail()->id, 'mode' => 'free', 'status' => 'completed',
        ])->id;
    }

    private function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($socket);
        $port = (int) substr((string) strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        return $port;
    }

    private function startServer(string $mode): void
    {
        $port = $this->freePort();
        config(['ai.urls.openai' => "http://127.0.0.1:$port/v1"]);
        $server = proc_open([PHP_BINARY, base_path('tests/Support/live-server.php'), (string) $port, $mode], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $this->pipes);
        $this->assertNotFalse($server);
        $this->server = $server;
        $this->assertSame("ready\n", fgets($this->pipes[1]));
    }
}
