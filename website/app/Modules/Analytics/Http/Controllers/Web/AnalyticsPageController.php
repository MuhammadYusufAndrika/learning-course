<?php

namespace App\Modules\Analytics\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Analytics\Services\StudentAnalytics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsPageController extends Controller
{
    public function __invoke(Request $request, StudentAnalytics $analytics): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('learn/analytics', $analytics->report($user, $request->integer('days')));
    }
}
