<?php

namespace App\Modules\Assessment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Isi tiap jawaban disaring lagi menurut jenis soalnya di QuestionSnapshot::cleanAnswer. */
class AnswersRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'answers' => ['present', 'array', 'max:200'],
            'answers.*' => ['nullable', 'array'],
            'answers.*.option' => ['sometimes', 'nullable', 'string', 'max:26'],
            'answers.*.value' => ['sometimes', 'nullable', 'boolean'],
            'answers.*.text' => ['sometimes', 'nullable', 'string', 'max:500'],
            'answers.*.pairs' => ['sometimes', 'nullable', 'array', 'max:50'],
            'answers.*.tokens' => ['sometimes', 'nullable', 'array', 'max:100'],
        ];
    }

    /** @return array<array-key, mixed> */
    public function answers(): array
    {
        /** @var array<array-key, mixed> */
        return $this->input('answers', []) ?? [];
    }
}
