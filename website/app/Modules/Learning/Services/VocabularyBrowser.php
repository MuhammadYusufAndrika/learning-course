<?php

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Models\UserVocabulary;
use App\Modules\Learning\Models\Vocabulary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class VocabularyBrowser
{
    /**
     * @param  array{search?: string|null, level?: string|null, category?: string|null, list?: string|null}  $filters
     * @return Builder<Vocabulary>
     */
    public function query(User $user, array $filters): Builder
    {
        $search = trim($filters['search'] ?? '');
        $state = fn (callable $where) => fn (Builder $query) => $query->whereHas(
            'userStates',
            fn (Builder $q) => $where($q->where('user_id', $user->id)),
        );

        return $this->base($user)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                // Kolomnya membedakan schon dan schön, tetapi pencarian harus menemukan keduanya.
                $query->where(fn (Builder $q) => $q->whereRaw('german collate utf8mb4_0900_ai_ci like ?', [$like])
                    ->orWhere('translation_id', 'like', $like)->orWhere('translation_en', 'like', $like));
            })
            ->when($filters['level'] ?? null, fn (Builder $query, string $code) => $query
                ->whereHas('level', fn (Builder $q) => $q->where('code', $code)))
            ->when($filters['category'] ?? null, fn (Builder $query, string $slug) => $query
                ->whereHas('category', fn (Builder $q) => $q->where('slug', $slug)))
            ->when(($filters['list'] ?? null) === 'saved', $state(fn (Builder $q) => $q->whereNotNull('saved_at')))
            ->when(($filters['list'] ?? null) === 'favorite', $state(fn (Builder $q) => $q->where('is_favorite', true)))
            ->when(($filters['list'] ?? null) === 'learned', fn (Builder $query) => $this->learned($query, $user))
            ->orderBy('german')->orderBy('vocabularies.id');
    }

    /** @return Collection<int, Vocabulary> kartu yang jatuh tempo */
    public function due(User $user, int $limit = 20): Collection
    {
        return $this->base($user)
            ->join('user_vocabularies', fn ($join) => $join->on('user_vocabularies.vocabulary_id', '=', 'vocabularies.id')
                ->where('user_vocabularies.user_id', $user->id))
            ->where('user_vocabularies.next_review_at', '<=', now())
            ->orderBy('user_vocabularies.next_review_at')->orderBy('vocabularies.id')
            ->limit($limit)->get('vocabularies.*');
    }

    public function dueCount(User $user): int
    {
        return UserVocabulary::where('user_id', $user->id)->where('next_review_at', '<=', now())
            ->whereHas('vocabulary')->count();
    }

    /** @return Collection<int, Vocabulary> kata acak dari lesson yang sudah selesai */
    public function practice(User $user, int $limit = 10): Collection
    {
        return $this->learned($this->base($user), $user)->inRandomOrder()->limit($limit)->get();
    }

    /** @return array{learned: int, saved: int, due: int, mastered: int} */
    public function stats(User $user): array
    {
        $cards = fn () => UserVocabulary::where('user_id', $user->id)->whereHas('vocabulary');

        return [
            'learned' => $this->learned(Vocabulary::query(), $user)->count(),
            'saved' => $cards()->whereNotNull('saved_at')->count(),
            'due' => $this->dueCount($user),
            'mastered' => $cards()->where('box', max(array_keys(UserVocabulary::INTERVALS)))->count(),
        ];
    }

    /** @return Builder<Vocabulary> */
    private function base(User $user): Builder
    {
        return Vocabulary::query()->with([
            'level', 'category', 'audio',
            'userStates' => fn ($query) => $query->where('user_id', $user->id),
        ]);
    }

    /**
     * @param  Builder<Vocabulary>  $query
     * @return Builder<Vocabulary>
     */
    private function learned(Builder $query, User $user): Builder
    {
        return $query->whereExists(fn ($q) => $q->selectRaw('1')->from('lesson_vocabulary')
            ->join('lesson_progress', 'lesson_progress.lesson_id', '=', 'lesson_vocabulary.lesson_id')
            ->whereColumn('lesson_vocabulary.vocabulary_id', 'vocabularies.id')
            ->where('lesson_progress.user_id', $user->id)
            ->whereNotNull('lesson_progress.first_completed_at'));
    }
}
