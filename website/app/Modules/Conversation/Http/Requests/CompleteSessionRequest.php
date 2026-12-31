<?php

namespace App\Modules\Conversation\Http\Requests;

class CompleteSessionRequest extends TranscriptRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'messages' => ['sometimes', 'array', 'max:100'],
            /** Kirim true jika suara tidak pernah tersambung. */
            'connection_failed' => ['sometimes', 'boolean'],
        ];
    }

    public function messageList(): array
    {
        return $this->has('messages') ? parent::messageList() : [];
    }
}
