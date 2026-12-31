<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Support\Api\ApiException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthenticateUser
{
    public function handle(string $email, string $password): User
    {
        $user = User::where('email', Str::lower($email))->first();

        // Hash tetap dihitung untuk email yang tidak ada supaya waktunya mirip.
        $valid = $user !== null
            ? Hash::check($password, $user->password)
            : Hash::make($password) === '';

        if ($user === null || ! $valid) {
            throw new ApiException('invalid_credentials', 422, __('auth.failed'));
        }

        if (! $user->isActive()) {
            throw new ApiException('account_suspended', 403, __('Your account is suspended. Contact support.'));
        }

        return $user;
    }
}
