<?php

namespace App\Modules\Conversation\Http\Resources;

use App\Modules\Conversation\Models\AiTutor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Persona dan nama suara adalah konfigurasi internal, jadi tidak dikirim.
 *
 * @mixin AiTutor
 */
class TutorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'description' => $this->description,
            'recommended_levels' => $this->recommended_levels ?? [],
            'avatar_url' => $this->avatar?->url(),
        ];
    }
}
