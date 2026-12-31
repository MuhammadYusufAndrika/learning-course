<?php

namespace App\Modules\Ai\Drivers\Text;

use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Client;
use Anthropic\Core\Exceptions\APIException;
use Anthropic\Core\Exceptions\APIStatusException;
use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\GeneratedText;
use App\Modules\Ai\Contracts\TextTask;
use Closure;
use GuzzleHttp\Client as Guzzle;
use Psr\Http\Client\ClientInterface;

class ClaudeText extends TextDriver
{
    /** @param ClientInterface|null $http pengganti jaringan di test */
    public function __construct(private readonly ?ClientInterface $http = null) {}

    /** Memeriksa API key dan nama model tanpa biaya. */
    public function hasModel(string $model): void
    {
        $this->call(fn (Client $client) => $client->models->retrieve($model));
    }

    public function generate(string $model, TextTask $task): GeneratedText
    {
        $message = $this->call(fn (Client $client) => $client->beta->messages->create(
            maxTokens: self::MAX_TOKENS,
            messages: [['role' => 'user', 'content' => $task->input]],
            model: $model,
            // Permintaan yang ditolak pengaman diulang oleh Anthropic di model lain. Haiku tidak mendukungnya.
            fallbacks: str_contains($model, 'haiku') ? null : 'default',
            outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => $task->schema]],
            system: $task->instructions,
            betas: ['server-side-fallback-2026-07-01'],
        ));

        if ($message->stopReason !== 'end_turn') {
            throw new AiFailure("Claude stopped early: {$message->stopReason}");
        }

        $text = '';

        foreach ($message->content as $block) {
            // Jawaban terstruktur ada di blok teks terakhir.
            $text = $block instanceof BetaTextBlock ? $block->text : $text;
        }

        return new GeneratedText($this->decode($text), (string) $message->model, $message->usage->inputTokens, $message->usage->outputTokens);
    }

    /**
     * @template T
     *
     * @param  Closure(Client): T  $request
     * @return T
     */
    private function call(Closure $request): mixed
    {
        $client = new Client(
            apiKey: config()->string('ai.keys.anthropic'),
            baseUrl: config()->string('ai.urls.anthropic'),
            requestOptions: [
                'transporter' => $this->http ?? new Guzzle(['timeout' => self::TIMEOUT]),
                'maxRetries' => 1,
            ],
        );

        try {
            return $request($client);
        } catch (APIStatusException $e) {
            throw new AiFailure("Claude: HTTP {$e->status} {$e->getType()}", previous: $e);
        } catch (APIException $e) {
            throw new AiFailure('Claude: no connection.', previous: $e);
        }
    }
}
