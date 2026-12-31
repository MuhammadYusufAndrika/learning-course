<?php

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Actions\AuthenticateUser;
use App\Modules\Identity\Actions\IssueSession;
use App\Modules\Identity\Actions\RefreshSession;
use App\Modules\Identity\Actions\RegisterUser;
use App\Modules\Identity\Actions\RevokeSessions;
use App\Modules\Identity\Actions\TwoFactorChallenge;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Requests\RefreshRequest;
use App\Modules\Identity\Http\Requests\RegisterRequest;
use App\Modules\Identity\Http\Requests\TwoFactorChallengeRequest;
use App\Modules\Identity\Http\Resources\TokenResource;
use App\Modules\Identity\Http\Resources\UserResource;
use App\Modules\Identity\Models\UserSession;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    /** Membuat akun siswa dan langsung masuk. */
    public function register(RegisterRequest $request, RegisterUser $register, IssueSession $issue): JsonResponse
    {
        /** @var array{name: string, email: string, password: string, locale?: string, timezone?: string} $data */
        $data = $request->safe()->only(['name', 'email', 'password', 'locale', 'timezone']);
        $user = $register->handle($data + ['locale' => app()->getLocale()]);

        event(new Registered($user));

        return $this->tokens($issue, $user, $request)->setStatusCode(201);
    }

    /** Masuk dengan email dan password. Akun dengan 2FA mendapat tantangan, bukan token. */
    public function login(
        LoginRequest $request,
        AuthenticateUser $authenticate,
        TwoFactorChallenge $challenge,
        IssueSession $issue,
    ): JsonResponse {
        $user = $authenticate->handle(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
        );

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return response()->json(['data' => [
                'two_factor_required' => true,
                'challenge_token' => $challenge->create($user),
            ]]);
        }

        return $this->tokens($issue, $user, $request);
    }

    /** Menyelesaikan login 2FA dengan kode autentikator atau kode pemulihan. */
    public function twoFactorChallenge(
        TwoFactorChallengeRequest $request,
        TwoFactorChallenge $challenge,
        IssueSession $issue,
    ): JsonResponse {
        $user = $challenge->verify(
            $request->string('challenge_token')->toString(),
            $request->filled('code') ? $request->string('code')->toString() : null,
            $request->filled('recovery_code') ? $request->string('recovery_code')->toString() : null,
        );

        return $this->tokens($issue, $user, $request);
    }

    /** Menukar refresh token. Token lama tidak berlaku lagi. */
    public function refresh(RefreshRequest $request, RefreshSession $refresh): JsonResponse
    {
        return (new TokenResource($refresh->handle($request->string('refresh_token')->toString())))->response();
    }

    /** Mencabut perangkat yang sedang dipakai. */
    public function logout(Request $request, RevokeSessions $revoke): Response
    {
        /** @var User $user */
        $user = $request->user();
        $session = $user->mobileSessions()
            ->where('access_token_id', $user->currentAccessToken()->getKey())
            ->first();

        if ($session instanceof UserSession) {
            $revoke->one($session, 'logout');
        }

        return response()->noContent();
    }

    /** Akun yang sedang masuk. */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    private function tokens(IssueSession $issue, User $user, Request $request): JsonResponse
    {
        return (new TokenResource($issue->handle(
            $user,
            $request->string('device_name')->toString(),
            $request->string('platform')->toString(),
        )))->response();
    }
}
