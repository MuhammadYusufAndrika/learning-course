<?php

namespace App\Modules\Learning\Http\Resources;

use App\Modules\Learning\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Module */
class ModuleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'description' => $this->description,
            'objectives' => $this->objectives ?? [],
            'estimated_minutes' => $this->estimated_minutes ?? ((int) $this->lessons->sum('estimated_minutes') ?: null),
            'lessons' => LessonSummaryResource::collection($this->lessons),
        ];
    }
}
