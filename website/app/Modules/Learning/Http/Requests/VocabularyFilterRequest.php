<?php

namespace App\Modules\Learning\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VocabularyFilterRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'string', 'max:10'],
            'category' => ['nullable', 'string', 'max:100'],
            'list' => ['nullable', Rule::in(['saved', 'favorite', 'learned'])],
        ];
    }

    /** @return array{search?: string|null, level?: string|null, category?: string|null, list?: string|null} */
    public function filters(): array
    {
        /** @var array{search?: string|null, level?: string|null, category?: string|null, list?: string|null} */
        return $this->validated();
    }
}
