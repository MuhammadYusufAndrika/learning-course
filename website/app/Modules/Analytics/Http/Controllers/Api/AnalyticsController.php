<?php

namespace App\Modules\Analytics\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Analytics\Services\StudentAnalytics;
use App\Modules\Learning\Contracts\Rewards;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    /** Waktu belajar, kegiatan, dan nilai dalam 7, 30, atau 90 hari terakhir. */
    public function learning(Request $request, StudentAnalytics $analytics): JsonResponse
    {
        $request->validate(['days' => ['integer', 'in:'.implode(',', StudentAnalytics::RANGES)]]);
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => $analytics->report($user, $request->integer('days'))]);
    }

    /** XP, tingkat, dan semua achievement beserta kemajuannya. */
    public function achievements(Request $request, Rewards $rewards): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => [
            'summary' => $rewards->summary($user),
            'achievements' => $rewards->achievements($user),
        ]]);
    }
}
