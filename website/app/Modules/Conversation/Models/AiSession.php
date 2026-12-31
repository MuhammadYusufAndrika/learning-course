<?php

namespace App\Modules\Conversation\Models;

use App\Models\User;
use App\Modules\Conversation\Enums\ConversationMode;
use App\Modules\Conversation\Enums\EndReason;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Dihapus pengguna berarti isi percakapannya hilang; baris ini tetap ada untuk buku besar kuota dan biaya.
 *
 * @property ConversationMode $mode
 * @property SessionStatus $status
 * @property EndReason|null $end_reason
 * @property array{instructions: string, opening: string, prompts: list<string>}|null $prompt_snapshot
 * @property bool $needs_review
 * @property bool $keep_transcript
 * @property bool|null $is_evaluation_detailed null jika belum ada evaluasi, atau dibuat sebelum ada batas paket
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $last_seen_at
 * @property CarbonImmutable|null $deadline_at
 * @property CarbonImmutable|null $ended_at
 * @property CarbonImmutable|null $transcript_deleted_at
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
class AiSession extends Model
{
    use HasPublicId, SoftDeletes;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<AiTutor, $this> */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(AiTutor::class, 'ai_tutor_id')->withTrashed();
    }

    /** @return BelongsTo<AiScenario, $this> */
    public function scenario(): BelongsTo
    {
        return $this->belongsTo(AiScenario::class, 'ai_scenario_id')->withTrashed();
    }

    /** @return HasMany<AiMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class)->orderBy('sequence');
    }

    /** @return HasOne<AiEvaluation, $this> */
    public function evaluation(): HasOne
    {
        return $this->hasOne(AiEvaluation::class);
    }

    public function isPastDeadline(): bool
    {
        return $this->deadline_at !== null && $this->deadline_at->isPast();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'mode' => ConversationMode::class,
            'status' => SessionStatus::class,
            'end_reason' => EndReason::class,
            'prompt_snapshot' => 'array',
            'needs_review' => 'boolean',
            'keep_transcript' => 'boolean',
            'is_evaluation_detailed' => 'boolean',
            'started_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'deadline_at' => 'datetime',
            'ended_at' => 'datetime',
            'transcript_deleted_at' => 'datetime',
        ];
    }
}
