<?php

namespace App\Modules\Ai\Drivers\Text;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\GeneratedText;
use App\Modules\Ai\Contracts\TextTask;
use App\Modules\Ai\Services\ProviderHttp;

class GeminiText extends TextDriver
{
    public function __construct(private readonly ProviderHttp $http) {}

    public function generate(string $model, TextTask $task): GeneratedText
    {
        $answer = $this->http->gemini('interactions', [
            'model' => $model,
            'store' => false,
            'system_instruction' => $task->instructions,
            'input' => $task->input,
            'response_format' => ['type' => 'text', 'mime_type' => 'application/json', 'schema' => $task->schema],
            'generation_config' => ['max_output_tokens' => self::MAX_TOKENS],
        ], self::TIMEOUT);

        if (($answer['status'] ?? null) !== 'completed') {
            throw new AiFailure('Gemini stopped early: '.($answer['status'] ?? 'unknown'));
        }

        $text = '';

        foreach ($answer['steps'] ?? [] as $step) {
            if (($step['type'] ?? null) === 'model_output') {
                $text = implode('', array_column(array_filter($step['content'] ?? [], fn (array $part) => ($part['type'] ?? null) === 'text'), 'text'));
            }
        }

        // Token berpikir ikut ditagih sebagai keluaran.
        $output = (int) ($answer['usage']['total_output_tokens'] ?? 0) + (int) ($answer['usage']['total_thought_tokens'] ?? 0);

        return new GeneratedText($this->decode($text), $model, (int) ($answer['usage']['total_input_tokens'] ?? 0), $output);
    }
}
