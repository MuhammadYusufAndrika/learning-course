<?php

namespace App\Modules\Learning\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VocabularyStateRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'is_saved' => ['required_without:is_favorite', 'boolean'],
            'is_favorite' => ['required_without:is_saved', 'boolean'],
        ];
    }

    public function flag(string $name): ?bool
    {
        return $this->has($name) ? $this->boolean($name) : null;
    }
}
