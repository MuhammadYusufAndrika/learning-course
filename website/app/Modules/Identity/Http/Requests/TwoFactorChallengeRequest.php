<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TwoFactorChallengeRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'challenge_token' => ['required', 'string'],
            'code' => ['required_without:recovery_code', 'nullable', 'string', 'max:10'],
            'recovery_code' => ['required_without:code', 'nullable', 'string', 'max:50'],
            'device_name' => ['required', 'string', 'max:100'],
            'platform' => ['required', 'string', 'in:android,ios'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required_without' => __('Enter the code.')];
    }
}
