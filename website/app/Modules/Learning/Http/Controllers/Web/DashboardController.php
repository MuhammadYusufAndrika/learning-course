<?php

namespace App\Modules\Learning\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Learning\Http\Controllers\Api\ProgressController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ProgressController $api): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('learning.use')) {
            // Admin tanpa hak belajar langsung ke area kerjanya.
            abort_unless($user->can('admin.access'), 403);

            return redirect()->route('admin.overview');
        }

        return Inertia::render('dashboard', $api->dashboard($request)->getData(true)['data']);
    }
}
