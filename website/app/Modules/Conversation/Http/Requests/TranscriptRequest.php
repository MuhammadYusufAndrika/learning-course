<?php

namespace App\Modules\Conversation\Http\Requests;

use App\Modules\Conversation\Actions\RecordTranscript;
use App\Modules\Conversation\Enums\Speaker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** @phpstan-import-type Message from RecordTranscript */
class TranscriptRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'messages' => ['present', 'array', 'max:50'],
            'messages.*.sequence' => ['required', 'integer', 'min:1', 'max:600', 'distinct'],
            'messages.*.speaker' => ['required', Rule::enum(Speaker::class)],
            'messages.*.content' => ['required', 'string', 'max:2000'],
            'messages.*.start_ms' => ['sometimes', 'integer', 'min:0', 'max:3600000'],
            'messages.*.end_ms' => ['sometimes', 'integer', 'min:0', 'max:3600000'],
        ];
    }

    /** @return list<Message> */
    public function messageList(): array
    {
        /** @var array{messages: array<array-key, Message>} $data */
        $data = $this->validated();

        return array_values($data['messages']);
    }
}
