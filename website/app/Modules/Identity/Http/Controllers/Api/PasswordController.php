<?php

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Http\Requests\ForgotPasswordRequest;
use App\Modules\Identity\Http\Requests\ResetPasswordRequest;
use App\Support\Api\ApiException;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    /** Mengirim tautan reset. Jawabannya sama untuk email yang tidak terdaftar. */
    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink(['email' => Str::lower($request->string('email')->toString())]);

        return response()->json(['data' => [
            'message' => __('If the email is registered, a reset link has been sent.'),
        ]]);
    }

    /** Mengganti password dan mengeluarkan semua perangkat. */
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $credentials = $request->safe()->only(['email', 'password', 'token']);
        $credentials['email'] = Str::lower($credentials['email']);

        $status = Password::reset($credentials, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PasswordReset) {
            // Satu pesan untuk semua sebab supaya email terdaftar tidak terungkap.
            throw new ApiException('invalid_reset_token', 422, __('passwords.token'));
        }

        return response()->json(['data' => ['message' => __('passwords.reset')]]);
    }
}
