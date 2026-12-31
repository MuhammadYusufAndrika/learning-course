<?php

namespace App\Modules\Conversation\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Conversation\Enums\ConversationMode;
use App\Modules\Conversation\Http\Resources\ScenarioResource;
use App\Modules\Conversation\Http\Resources\TutorResource;
use App\Modules\Conversation\Models\AiScenario;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Models\AiTutor;
use App\Modules\Conversation\Services\ConversationAvailability;
use App\Modules\Conversation\Services\VoiceConsent;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Modules\Subscription\Contracts\AiQuota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Pilihan dan syarat sebelum percakapan dimulai. */
class ConversationController extends Controller
{
    public function __construct(
        private readonly AiQuota $quota,
        private readonly VoiceConsent $consent,
        private readonly ConversationAvailability $availability,
    ) {}

    /** Tutor yang bisa dipilih. */
    public function tutors(): AnonymousResourceCollection
    {
        return TutorResource::collection(AiTutor::query()->active()->with('avatar')->get());
    }

    /** Skenario, bisa disaring menurut mode dan level. */
    public function scenarios(Request $request, LearningGateway $learning): AnonymousResourceCollection
    {
        $filter = $request->validate([
            'mode' => ['sometimes', Rule::enum(ConversationMode::class)],
            'level' => ['sometimes', 'string', 'max:10'],
        ]);
        $levels = $learning->levels();

        return ScenarioResource::collection(AiScenario::query()->active()
            ->when($filter['mode'] ?? null, fn ($query, string $mode) => $query->where('mode', $mode))->get()
            ->filter(fn (AiScenario $scenario) => ! isset($filter['level']) || in_array($filter['level'], $scenario->levelCodes($levels), true))
            ->values());
    }

    /** Sisa kuota, aturan durasi, dan apakah percakapan bisa dimulai. */
    public function quota(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => [
            ...$this->quota->summary($user)->toArray(),
            'max_session_seconds' => config()->integer('ai.conversation.max_seconds'),
            'min_session_seconds' => config()->integer('ai.conversation.min_seconds'),
            /** `open`, `paused`, atau `not_configured` */
            'availability' => $this->availability->state(),
            /** Percakapan yang masih terbuka, di perangkat ini atau perangkat lain.
             *
             * @var string|null
             */
            'running_session_id' => AiSession::where('running_user_id', $user->id)->value('public_id'),
        ]]);
    }

    /** Persetujuan suara dan transcript. */
    public function consent(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => $this->consent->of($user)]);
    }

    /** `voice` wajib disetujui sebelum percakapan pertama. `transcript` boleh ditolak. */
    public function saveConsent(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate(['voice' => ['required', 'boolean'], 'transcript' => ['required', 'boolean']]);
        $this->consent->save($user, (bool) $data['voice'], (bool) $data['transcript']);

        return $this->consent($request);
    }
}
