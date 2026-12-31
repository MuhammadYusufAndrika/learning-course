<?php

namespace App\Modules\Identity\Http\Requests;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Modules\Identity\Actions\RegisterUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class RegisterRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower($this->string('email')->toString())]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'locale' => ['sometimes', 'string', 'in:id,en'],
            'timezone' => ['sometimes', 'string', 'timezone'],
            'device_name' => ['required', 'string', 'max:100'],
            'platform' => ['required', 'string', 'in:android,ios'],
            ...(RegisterUser::requiresConsent() ? ['accept_terms' => ['required', 'accepted']] : []),
        ];
    }
}
