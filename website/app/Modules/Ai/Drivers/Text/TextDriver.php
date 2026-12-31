<?php

namespace App\Modules\Ai\Drivers\Text;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\GeneratedText;
use App\Modules\Ai\Contracts\TextTask;
use JsonException;

abstract class TextDriver
{
    protected const int TIMEOUT = 90;

    protected const int MAX_TOKENS = 16000;

    /** @throws AiFailure */
    abstract public function generate(string $model, TextTask $task): GeneratedText;

    /** @return array<string, mixed> */
    protected function decode(string $json): array
    {
        try {
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new AiFailure('The answer is not valid JSON.', previous: $e);
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new AiFailure('The answer is not a JSON object.');
        }

        /** @var array<string, mixed> */
        return $data;
    }
}
