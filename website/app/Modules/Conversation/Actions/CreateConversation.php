<?php

namespace App\Modules\Conversation\Actions;

use App\Models\User;
use App\Modules\Ai\Contracts\VoiceGateway;
use App\Modules\Conversation\Enums\ConversationMode;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Modules\Conversation\Models\AiScenario;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Models\AiTutor;
use App\Modules\Conversation\Services\ConversationAvailability;
use App\Modules\Conversation\Services\PromptBuilder;
use App\Modules\Conversation\Services\VoiceConsent;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Support\Api\ApiException;
use Illuminate\Validation\ValidationException;

class CreateConversation
{
    public function __construct(
        private readonly ConversationAvailability $availability,
        private readonly VoiceGateway $voice,
        private readonly VoiceConsent $consent,
        private readonly AiQuota $quota,
        private readonly LearningGateway $learning,
        private readonly PromptBuilder $prompts,
    ) {}

    /** Menyimpan pilihan siswa. Kuota baru ditahan saat suara disambungkan. */
    public function handle(User $user, AiTutor $tutor, string $level, ConversationMode $mode, ?AiScenario $scenario): AiSession
    {
        $this->availability->ensureOpen();
        $consent = $this->consent->of($user);

        if (! $consent['voice']) {
            throw new ApiException('consent_required', 409, __('Please agree to voice processing first.'));
        }

        $levels = $this->learning->levels();
        $levelId = array_search($level, $levels, true);
        $this->validate($tutor, $levelId, $level, $mode, $scenario, $levels);

        if (AiSession::where('running_user_id', $user->id)->exists()) {
            throw self::alreadyRunning();
        }

        $this->quota->ensure($user, config()->integer('ai.conversation.min_seconds'));
        // Pilihan yang tidak jadi dimulai tidak perlu menumpuk.
        AiSession::where('user_id', $user->id)->where('status', SessionStatus::Created)->update(['status' => SessionStatus::Canceled]);

        return AiSession::create([
            'user_id' => $user->id,
            'ai_tutor_id' => $tutor->id,
            'ai_scenario_id' => $scenario?->id,
            'ai_provider_id' => $this->voice->current()?->providerId,
            'cefr_level_id' => $levelId,
            'mode' => $mode,
            'status' => SessionStatus::Created,
            'prompt_snapshot' => $this->prompts->build($user, $tutor, $level, $mode, $scenario),
            'keep_transcript' => $consent['transcript'],
        ])->refresh();
    }

    public static function alreadyRunning(): ApiException
    {
        return new ApiException('session_already_active', 409, __('You already have a conversation running. End it first.'));
    }

    /** @param array<int, string> $levels */
    private function validate(AiTutor $tutor, int|string|false $levelId, string $level, ConversationMode $mode, ?AiScenario $scenario, array $levels): void
    {
        $errors = [];

        if (! $tutor->is_active) {
            $errors['tutor_id'] = __('This tutor is no longer available.');
        }

        if ($levelId === false) {
            $errors['level'] = __('This level is not available.');
        }

        if ($mode->needsScenario() && $scenario === null) {
            $errors['scenario_id'] = __('Choose a scenario.');
        }

        if ($scenario !== null && (! $scenario->is_active || $scenario->mode !== $mode || ! in_array($level, $scenario->levelCodes($levels), true))) {
            $errors['scenario_id'] = __('This scenario does not fit the chosen mode or level.');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
