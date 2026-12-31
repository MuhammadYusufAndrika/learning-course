<?php

namespace App\Modules\Learning\Http\Resources;

use App\Modules\Learning\Models\CefrLevel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CefrLevel */
class CefrLevelResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'focus' => $this->focus,
            'courses' => CourseResource::collection($this->whenLoaded('courses')),
        ];
    }
}
