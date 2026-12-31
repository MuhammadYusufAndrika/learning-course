<?php

namespace App\Modules\Conversation\Services;

use App\Models\User;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Subscription\Contracts\EntitlementGate;
use App\Modules\Subscription\Enums\Feature;
use Carbon\CarbonImmutable;

/** Batas riwayat dan evaluasi menurut paket (D-08). Isinya tidak dihapus, jadi terbuka lagi setelah upgrade. */
class ConversationAccess
{
    /** @var array<int, int> ID percakapan tertua yang masih terbuka, menurut pengguna */
    private array $oldestOpen = [];

    public function __construct(private readonly EntitlementGate $gate) {}

    public function isLocked(AiSession $session): bool
    {
        return $session->status === SessionStatus::Completed && $session->user !== null
            && $session->id < ($this->oldestOpen[$session->user_id] ??= $this->oldestOpen($session->user));
    }

    /** Dihitung sekali untuk tiap percakapan, saat evaluasinya selesai. */
    public function grantsDetails(AiSession $session): bool
    {
        if ($session->user === null) {
            return false;
        }

        $limit = $this->gate->limit($session->user, Feature::AdvancedEvaluations);

        return $limit === null || AiSession::withTrashed()->where('user_id', $session->user_id)
            ->where('is_evaluation_detailed', true)
            ->where('ended_at', '>=', CarbonImmutable::now($session->user->timezone)->startOfMonth()->utc())
            ->count() < $limit;
    }

    /** Pengguna dengan evaluasi lengkap tanpa batas juga melihat isi lengkap dari percakapan lamanya. */
    public function showsDetails(AiSession $session): bool
    {
        return $session->is_evaluation_detailed !== false
            || ($session->user !== null && $this->gate->limit($session->user, Feature::AdvancedEvaluations) === null);
    }

    private function oldestOpen(User $user): int
    {
        $limit = $this->gate->limit($user, Feature::ConversationHistory);

        return match (true) {
            $limit === null => 0,
            $limit <= 0 => PHP_INT_MAX,
            default => (int) AiSession::where('user_id', $user->id)->where('status', SessionStatus::Completed)
                ->latest('id')->skip($limit - 1)->value('id'),
        };
    }
}
