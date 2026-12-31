<?php

namespace App\Modules\Learning\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Learning\Actions\UpdateVocabularyState;
use App\Modules\Learning\Http\Requests\VocabularyFilterRequest;
use App\Modules\Learning\Http\Requests\VocabularyReviewRequest;
use App\Modules\Learning\Http\Requests\VocabularyStateRequest;
use App\Modules\Learning\Http\Resources\VocabularyResource;
use App\Modules\Learning\Models\Vocabulary;
use App\Modules\Learning\Services\VocabularyBrowser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VocabularyController extends Controller
{
    public function __construct(private readonly VocabularyBrowser $browser) {}

    /** Daftar kosakata. */
    public function index(VocabularyFilterRequest $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return VocabularyResource::collection($this->browser->query($user, $request->filters())->cursorPaginate(20));
    }

    /** Kartu yang jatuh tempo untuk diulang. */
    public function due(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return VocabularyResource::collection($this->browser->due($user));
    }

    /** Kata acak dari lesson yang sudah selesai. */
    public function practice(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return VocabularyResource::collection($this->browser->practice($user));
    }

    /** Menyimpan kata atau menandainya sebagai favorit. */
    public function saved(VocabularyStateRequest $request, Vocabulary $vocabulary, UpdateVocabularyState $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $card = $action->save($user, $vocabulary, $request->flag('is_saved'), $request->flag('is_favorite'));

        return response()->json(['data' => [
            'is_saved' => $card->saved_at !== null,
            'is_favorite' => $card->is_favorite,
        ]]);
    }

    /** Mencatat hasil review satu kartu. */
    public function review(VocabularyReviewRequest $request, Vocabulary $vocabulary, UpdateVocabularyState $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $card = $action->review($user, $vocabulary, $request->boolean('correct'));

        return response()->json(['data' => [
            'box' => (int) $card->box,
            'next_review_at' => $card->next_review_at?->toIso8601ZuluString(),
        ]]);
    }
}
