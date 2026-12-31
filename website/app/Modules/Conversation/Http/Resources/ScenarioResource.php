<?php

namespace App\Modules\Conversation\Http\Resources;

use App\Modules\Conversation\Models\AiScenario;
use App\Modules\Learning\Contracts\LearningGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AiScenario */
class ScenarioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'description' => $this->description,
            'mode' => $this->mode->value,
            'levels' => $this->levelCodes(app(LearningGateway::class)->levels()),
            'user_role' => $this->user_role,
            'tutor_role' => $this->tutor_role,
            'goals' => $this->goals ?? [],
        ];
    }
}
