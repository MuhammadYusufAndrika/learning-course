<?php

namespace Tests\Feature\Ai;

use App\Models\User;
use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\TextGenerator;
use App\Modules\Ai\Contracts\TextTask;
use App\Modules\Ai\Drivers\Text\ClaudeText;
use App\Modules\Ai\Drivers\Text\GeminiText;
use App\Modules\Ai\Drivers\Text\OpenAiText;
use App\Modules\Ai\Enums\AiPurpose;
use App\Modules\Ai\Models\AiProvider;
use App\Modules\Ai\Models\AiUsageRecord;
use App\Modules\Ai\Notifications\DailyCostReached;
use App\Modules\Identity\Enums\RoleCode;
use App\Support\Settings;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

class TextDriversTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{request: RequestInterface}> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.keys' => ['openai' => 'sk-openai', 'anthropic' => 'sk-ant', 'gemini' => 'g-key']]);
        Http::preventStrayRequests();
    }

    private function task(): TextTask
    {
        return new TextTask(AiPurpose::Grading, 'Grade.', 'Ich bin.', ['type' => 'object', 'properties' => ['ok' => ['type' => 'boolean']], 'required' => ['ok'], 'additionalProperties' => false]);
    }

    private function claude(Response ...$responses): ClaudeText
    {
        $stack = HandlerStack::create(new MockHandler(array_values($responses)));
        $stack->push(Middleware::history($this->sent));

        return new ClaudeText(new Guzzle(['handler' => $stack, 'http_errors' => false]));
    }

    private function message(string $text, string $stop = 'end_turn'): Response
    {
        return new Response(200, ['content-type' => 'application/json'], (string) json_encode([
            'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-6',
            'content' => [['type' => 'thinking', 'thinking' => '', 'signature' => 'x'], ['type' => 'text', 'text' => $text, 'citations' => null]],
            'stop_reason' => $stop, 'stop_sequence' => null, 'usage' => ['input_tokens' => 1000, 'output_tokens' => 200],
        ]));
    }

    public function test_claude_answers_in_the_requested_format(): void
    {
        $answer = $this->claude($this->message('{"ok":true}'))->generate('claude-opus-5-6', $this->task());

        $this->assertSame([['ok' => true], 'claude-opus-5-6', 1000, 200], [$answer->data, $answer->model, $answer->inputTokens, $answer->outputTokens]);
        $request = $this->sent[0]['request'];
        $body = json_decode((string) $request->getBody(), true);
        $this->assertSame('Bearer sk-ant', $request->getHeaderLine('Authorization'));
        $this->assertStringContainsString('server-side-fallback-2026-07-01', $request->getHeaderLine('anthropic-beta'));
        $this->assertSame('default', $body['fallbacks']);
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        $this->assertFalse($body['output_config']['format']['schema']['additionalProperties']);
        $this->assertSame('Grade.', $body['system']);
    }

    public function test_claude_refusals_and_errors_become_one_kind_of_failure(): void
    {
        foreach ([
            [$this->message('', 'refusal')],
            [$this->message('{"ok":', 'schema_enforcement_failed')],
            [$this->message('bukan json')],
            [new Response(401, ['content-type' => 'application/json'], '{"type":"error","error":{"type":"authentication_error","message":"invalid x-api-key"}}')],
        ] as $responses) {
            try {
                $this->claude(...$responses)->generate('claude-opus-5-6', $this->task());
                $this->fail('This answer must not be used.');
            } catch (AiFailure $e) {
                $this->assertStringNotContainsString('sk-ant', $e->getMessage());
            }
        }
    }

    public function test_openai_and_gemini_answer_in_the_requested_format(): void
    {
        Http::fake([
            'api.openai.com/v1/responses' => Http::response(['status' => 'completed', 'output' => [
                ['type' => 'reasoning'], ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"ok":true}']]],
            ], 'usage' => ['input_tokens' => 10, 'output_tokens' => 5]]),
            '*/interactions' => Http::response(['status' => 'completed', 'steps' => [
                ['type' => 'thought'], ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => '{"ok":false}']]],
            ], 'usage' => ['total_input_tokens' => 10, 'total_output_tokens' => 5, 'total_thought_tokens' => 7]]),
        ]);

        $this->assertSame(['ok' => true], app(OpenAiText::class)->generate('gpt-6.2-sol', $this->task())->data);
        $gemini = app(GeminiText::class)->generate('gemini-helium', $this->task());
        $this->assertSame([['ok' => false], 12], [$gemini->data, $gemini->outputTokens]);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'openai')
            ? $request['store'] === false && $request['text']['format']['strict'] === true
            : $request['store'] === false && $request->hasHeader('x-goog-api-key', 'g-key'));
    }

    public function test_the_admin_choice_is_used_and_the_cost_is_recorded_with_one_alert(): void
    {
        Notification::fake();
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();
        app(Settings::class)->put('ai.daily_cost_limit_micros', 100, $admin->id);
        AiProvider::where('kind', 'text')->update(['is_active' => false]);
        AiProvider::where('code', 'openai-text')->update(['is_active' => true]);
        Http::fake(['*' => Http::response(['status' => 'completed', 'output' => [['content' => [['type' => 'output_text', 'text' => '{"ok":true}']]]], 'usage' => ['input_tokens' => 1000, 'output_tokens' => 200]])]);

        $text = app(TextGenerator::class);
        $this->assertTrue($text->isReady());
        $text->generate($this->task());
        $text->generate($this->task());

        // 1.000 token x $2/1 juta + 200 token x $10/1 juta = $0,004
        $this->assertSame(4000, AiUsageRecord::firstOrFail()->estimated_cost_micros);
        Notification::assertSentToTimes($admin, DailyCostReached::class, 1);

        config(['ai.keys.openai' => null]);
        $this->assertFalse($text->isReady());
        $this->expectException(AiFailure::class);
        $text->generate($this->task());
    }
}
