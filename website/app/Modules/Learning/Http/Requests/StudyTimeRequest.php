<?php

namespace App\Modules\Learning\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StudyTimeRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'lesson_id' => ['required', 'string', 'size:26'],
            'seconds' => ['required', 'integer', 'min:1', 'max:3600'],
        ];
    }
}
