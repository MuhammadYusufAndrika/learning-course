<?php

namespace App\Modules\Learning\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Learning\Http\Resources\GrammarTopicResource;
use App\Modules\Learning\Http\Resources\GrammarTopicSummaryResource;
use App\Modules\Learning\Services\MaterialFinder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GrammarController extends Controller
{
    public function __construct(private readonly MaterialFinder $materials) {}

    /** Topik grammar, bisa disaring menurut level. */
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var array{level?: string|null} $filters */
        $filters = $request->validate(['level' => ['nullable', 'string', 'max:10']]);

        return GrammarTopicSummaryResource::collection($this->materials->grammarTopics($filters['level'] ?? null)->get());
    }

    /** Detail topik grammar. */
    public function show(string $topic): GrammarTopicResource
    {
        return new GrammarTopicResource($this->materials->grammarTopic($topic));
    }
}
