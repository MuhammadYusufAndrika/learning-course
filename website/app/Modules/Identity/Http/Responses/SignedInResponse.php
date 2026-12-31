<?php

namespace App\Modules\Identity\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;
use Symfony\Component\HttpFoundation\Response;

/** Setelah masuk, admin langsung ke area admin dan siswa ke berandanya. */
class SignedInResponse implements LoginResponse, PasskeyLoginResponse, TwoFactorLoginResponse
{
    /** @param Request $request */
    public function toResponse($request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $response = redirect()->intended(route($user->can('admin.access') ? 'admin.overview' : 'dashboard', absolute: false));

        // Masuk dengan passkey berjalan lewat fetch, lalu halamannya dibuka oleh browser.
        return $request->wantsJson() ? new JsonResponse(['redirect' => $response->getTargetUrl()]) : $response;
    }
}
