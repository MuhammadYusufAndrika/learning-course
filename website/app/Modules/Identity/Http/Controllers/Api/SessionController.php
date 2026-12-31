<?php

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Actions\RevokeSessions;
use App\Modules\Identity\Http\Resources\SessionResource;
use App\Modules\Identity\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SessionController extends Controller
{
    /** Perangkat mobile yang masih masuk. */
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return SessionResource::collection(
            $user->mobileSessions()->active()->latest('last_used_at')->cursorPaginate(20),
        );
    }

    /** Mencabut satu perangkat. */
    public function destroy(Request $request, UserSession $session, RevokeSessions $revoke): Response
    {
        abort_unless($session->user_id === $request->user()?->getKey() && $session->revoked_at === null, 404);

        $revoke->one($session, 'revoked_by_user');

        return response()->noContent();
    }
}
