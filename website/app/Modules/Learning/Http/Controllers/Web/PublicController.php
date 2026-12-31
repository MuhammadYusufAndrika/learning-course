<?php

namespace App\Modules\Learning\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Learning\Http\Resources\CefrLevelResource;
use App\Modules\Learning\Http\Resources\CourseResource;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Learning\Services\MaterialFinder;
use App\Support\Props;
use Inertia\Inertia;
use Inertia\Response;

/** Halaman yang bisa dibuka tanpa akun. Hanya informasi course, bukan isi lesson. */
class PublicController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('welcome', [
            'levels' => $this->levels(),
            // Kelas grup A1, level termurah di BPI.
            'lowestPrice' => config()->integer('institute.classes.0.offers.0.price'),
        ]);
    }

    public function levelsPage(): Response
    {
        return Inertia::render('levels', ['levels' => $this->levels()]);
    }

    public function course(string $course, MaterialFinder $materials): Response
    {
        return Inertia::render('course', ['course' => Props::of(new CourseResource($materials->course($course)))]);
    }

    /** @return array<array-key, mixed> */
    private function levels(): array
    {
        return Props::of(CefrLevelResource::collection(
            CefrLevel::query()->active()
                ->with(['courses' => fn ($query) => $query->visible(), 'courses.level', 'courses.thumbnail'])->get(),
        ));
    }
}
