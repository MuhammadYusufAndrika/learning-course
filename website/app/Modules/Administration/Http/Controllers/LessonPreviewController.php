<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Learning\Http\Resources\LessonResource;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Services\MaterialFinder;
use App\Support\Props;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Tampilan siswa untuk lesson yang belum terbit. Tidak mencatat progress. */
class LessonPreviewController extends Controller
{
    public function __invoke(Request $request, Lesson $lesson, MaterialFinder $materials): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('learn/lesson', [
            'lesson' => Props::of(new LessonResource($materials->loadForDisplay($lesson, $user))),
            'preview' => true,
        ]);
    }
}
