<?php

namespace App\Modules\Conversation\Http\Requests;

use App\Modules\Conversation\Enums\ConversationMode;
use App\Modules\Conversation\Models\AiScenario;
use App\Modules\Conversation\Models\AiTutor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateSessionRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'tutor_id' => ['required', 'string', Rule::exists('ai_tutors', 'public_id')->whereNull('deleted_at')],
            'level' => ['required', 'string', 'max:10'],
            'mode' => ['required', Rule::enum(ConversationMode::class)],
            'scenario_id' => ['nullable', 'string', Rule::exists('ai_scenarios', 'public_id')->whereNull('deleted_at')],
        ];
    }

    public function tutor(): AiTutor
    {
        return AiTutor::where('public_id', $this->string('tutor_id')->toString())->firstOrFail();
    }

    public function mode(): ConversationMode
    {
        return ConversationMode::from($this->string('mode')->toString());
    }

    /** Skenario diabaikan pada percakapan bebas. */
    public function scenario(): ?AiScenario
    {
        return $this->mode()->needsScenario() && $this->filled('scenario_id')
            ? AiScenario::where('public_id', $this->string('scenario_id')->toString())->first() : null;
    }
}
