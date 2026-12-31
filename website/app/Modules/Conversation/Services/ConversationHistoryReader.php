<?php

namespace App\Modules\Conversation\Services;

use App\Models\User;
use App\Modules\Conversation\Contracts\ConversationHistory;
use App\Modules\Conversation\Enums\EvaluationStatus;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Modules\Conversation\Models\AiEvaluation;
use App\Modules\Conversation\Models\AiSession;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class ConversationHistoryReader implements ConversationHistory
{
    public function usage(User $user, CarbonImmutable $since): array
    {
        // Percakapan yang dihapus siswa tetap terjadi, jadi waktunya tetap dihitung.
        $row = AiSession::withTrashed()->where('user_id', $user->id)->where('status', SessionStatus::Completed)
            ->where('created_at', '>=', $since)->toBase()->selectRaw('COUNT(*) AS total, SUM(billed_seconds) AS seconds')->first();

        return ['count' => (int) $row?->total, 'seconds' => (int) $row?->seconds];
    }

    public function skills(User $user, CarbonImmutable $since): array
    {
        $averages = implode(', ', array_map(fn (string $skill) => "ROUND(AVG($skill)) AS $skill", AiEvaluation::SKILLS));
        $row = AiEvaluation::where('status', EvaluationStatus::Completed)
            ->whereHas('session', fn (Builder $query) => $query->where('user_id', $user->id)->where('created_at', '>=', $since))
            ->toBase()->selectRaw($averages)->first();

        return array_map(intval(...), array_filter((array) $row, fn (mixed $value) => $value !== null));
    }
}
