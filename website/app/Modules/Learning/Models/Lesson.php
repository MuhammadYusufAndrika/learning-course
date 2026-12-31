<?php

namespace App\Modules\Learning\Models;

use App\Modules\Learning\Enums\AccessTier;
use App\Modules\Learning\Enums\CompletionType;
use App\Modules\Learning\Enums\LessonKind;
use App\Modules\Learning\Enums\PublishStatus;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property list<string>|null $objectives
 * @property LessonKind $content_type
 * @property AccessTier $access_tier
 * @property array{type: string, min_percent?: int} $completion_rule
 * @property PublishStatus $status
 */
#[Unguarded]
class Lesson extends Model
{
    use HasPublicId, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'draft',
        'access_tier' => 'free',
        'content_type' => 'mixed',
        'completion_rule' => '{"type":"viewed"}',
    ];

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** @return HasMany<LessonContent, $this> */
    public function contents(): HasMany
    {
        return $this->hasMany(LessonContent::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsToMany<Vocabulary, $this> */
    public function vocabularies(): BelongsToMany
    {
        return $this->belongsToMany(Vocabulary::class, 'lesson_vocabulary')
            ->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return BelongsToMany<GrammarTopic, $this> */
    public function grammarTopics(): BelongsToMany
    {
        return $this->belongsToMany(GrammarTopic::class, 'lesson_grammar');
    }

    public function completionType(): CompletionType
    {
        return CompletionType::from($this->completion_rule['type']);
    }

    public function minimumPercent(): int
    {
        return $this->completion_rule['min_percent'] ?? 60;
    }

    /** @param Builder<$this> $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), PublishStatus::Published)
            ->whereHas('module', fn (Builder $q) => $q->visible());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'objectives' => 'array',
            'content_type' => LessonKind::class,
            'access_tier' => AccessTier::class,
            'completion_rule' => 'array',
            'status' => PublishStatus::class,
        ];
    }
}
