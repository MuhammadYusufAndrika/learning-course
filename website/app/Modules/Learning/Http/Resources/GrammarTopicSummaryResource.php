<?php

namespace App\Modules\Learning\Http\Resources;

use App\Modules\Learning\Models\GrammarTopic;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GrammarTopic */
class GrammarTopicSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'level' => $this->level?->code,
        ];
    }
}
