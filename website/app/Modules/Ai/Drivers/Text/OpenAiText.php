<?php

namespace App\Modules\Ai\Drivers\Text;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\GeneratedText;
use App\Modules\Ai\Contracts\TextTask;
use App\Modules\Ai\Services\ProviderHttp;

class OpenAiText extends TextDriver
{
    public function __construct(private readonly ProviderHttp $http) {}

    public function generate(string $model, TextTask $task): GeneratedText
    {
        $answer = $this->http->openai('responses', [
            'model' => $model,
            'instructions' => $task->instructions,
            'input' => [['role' => 'user', 'content' => $task->input]],
            'text' => ['format' => ['type' => 'json_schema', 'name' => $task->purpose->value, 'schema' => $task->schema, 'strict' => true]],
            'max_output_tokens' => self::MAX_TOKENS,
            'store' => false,
        ], self::TIMEOUT);

        if (($answer['status'] ?? null) !== 'completed') {
            throw new AiFailure('OpenAI stopped early: '.($answer['incomplete_details']['reason'] ?? $answer['status'] ?? 'unknown'));
        }

        $text = '';

        foreach ($answer['output'] ?? [] as $item) {
            foreach ($item['content'] ?? [] as $part) {
                if (($part['type'] ?? null) === 'refusal') {
                    throw new AiFailure('OpenAI refused the request.');
                }

                $text .= ($part['type'] ?? null) === 'output_text' ? $part['text'] : '';
            }
        }

        return new GeneratedText($this->decode($text), $model, (int) ($answer['usage']['input_tokens'] ?? 0), (int) ($answer['usage']['output_tokens'] ?? 0));
    }
}
