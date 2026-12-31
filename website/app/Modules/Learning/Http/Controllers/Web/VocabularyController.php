<?php

namespace App\Modules\Learning\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Learning\Http\Requests\VocabularyFilterRequest;
use App\Modules\Learning\Http\Resources\VocabularyResource;
use App\Modules\Learning\Models\Vocabulary;
use App\Modules\Learning\Models\VocabularyCategory;
use App\Modules\Learning\Services\LevelCatalog;
use App\Modules\Learning\Services\VocabularyBrowser;
use App\Support\Props;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VocabularyController extends Controller
{
    public function __construct(private readonly VocabularyBrowser $browser) {}

    public function index(VocabularyFilterRequest $request, LevelCatalog $levels): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->filters();

        return Inertia::render('learn/vocabulary/index', [
            'vocabularies' => $this->browser->query($user, $filters)->paginate(24)->withQueryString()
                ->through(fn (Vocabulary $word) => Props::of(new VocabularyResource($word))),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'level' => $filters['level'] ?? '',
                'category' => $filters['category'] ?? '',
                'list' => $filters['list'] ?? '',
            ],
            'levels' => array_values($levels->codes()),
            'categories' => VocabularyCategory::orderBy('sort_order')->orderBy('name')->get(['slug', 'name']),
            'stats' => $this->browser->stats($user),
        ]);
    }

    /** Kartu yang jatuh tempo, atau kata acak dari lesson yang sudah selesai. */
    public function cards(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $mode = $request->string('mode')->toString() === 'practice' ? 'practice' : 'review';

        return Inertia::render('learn/vocabulary/cards', [
            'mode' => $mode,
            'cards' => Props::of(VocabularyResource::collection(
                $mode === 'practice' ? $this->browser->practice($user) : $this->browser->due($user),
            )),
        ]);
    }
}
