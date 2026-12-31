<?php

namespace App\Modules\Administration\Content;

use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Learning\Enums\PublishStatus;
use App\Modules\Learning\Jobs\AnnounceCourse;
use App\Modules\Learning\Models\Course;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Semua perubahan materi lewat sini, supaya aturan terbit dan audit selalu berlaku. */
class ContentWriter
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param array<string, mixed> $data hasil Field::clean */
    public function save(ContentDefinition $definition, Model $record, array $data): void
    {
        DB::transaction(function () use ($definition, $record, $data): void {
            $isNew = ! $record->exists;
            $before = $isNew ? [] : $this->summary($definition->values($record));

            if ($isNew && ($parent = $definition->parent()) !== null) {
                $record->setAttribute('sort_order', 1 + (int) $record->newQuery()
                    ->where($parent['key'], $record->getAttribute($parent['key']))->max('sort_order'));
            }

            $definition->save($record, $data);

            // Perubahan pada isi saja juga dihitung, supaya versi data ikut naik.
            if (! $isNew) {
                $record->touch();
            }

            if ($this->status($record) === PublishStatus::Published) {
                $this->ensureComplete($definition, $record);
            }

            $after = $this->summary($definition->values($record->refresh()));
            $changed = array_filter($after, fn (mixed $value, string $key) => $value !== ($before[$key] ?? null), ARRAY_FILTER_USE_BOTH);
            $this->audit->record($isNew ? 'content.created' : 'content.updated', $record, array_intersect_key($before, $changed), $changed);
        });
    }

    public function changeStatus(ContentDefinition $definition, Model $record, PublishStatus $status, bool $withChildren = false): void
    {
        DB::transaction(function () use ($definition, $record, $status, $withChildren): void {
            if ($withChildren && $status === PublishStatus::Published && ($type = $definition->childType()) !== null) {
                foreach ($this->children($definition, $record) as $child) {
                    if ($this->status($child) === PublishStatus::Draft) {
                        $this->changeStatus(ContentRegistry::get($type), $child, $status, true);
                    }
                }
            }

            $before = $this->status($record);

            if ($before === $status) {
                return;
            }

            if ($status === PublishStatus::Published) {
                $this->ensureComplete($definition, $record);

                if ($record->hasCast('published_at') && $record->getAttribute('published_at') === null) {
                    $record->setAttribute('published_at', now());

                    if ($record instanceof Course) {
                        AnnounceCourse::dispatch($record->id)->delay(now()->addMinutes(AnnounceCourse::DELAY_MINUTES))->afterCommit();
                    }
                }
            }

            $record->setAttribute('status', $status)->save();
            $this->audit->record('content.status_changed', $record, ['status' => $before?->value], ['status' => $status->value]);
        });
    }

    /** @param list<string> $ids urutan baru, harus memuat semua anak */
    public function reorder(ContentDefinition $definition, Model $record, array $ids): void
    {
        DB::transaction(function () use ($definition, $record, $ids): void {
            $children = $this->children($definition, $record);
            $before = $children->map(fn (Model $child) => (string) $child->getRouteKey())->all();

            if (collect($before)->sort()->values()->all() !== collect($ids)->sort()->values()->all()) {
                throw ValidationException::withMessages(['ids' => __('The list has changed. Reload the page and try again.')]);
            }

            foreach ($children as $child) {
                $child->setAttribute('sort_order', (int) array_search($child->getRouteKey(), $ids, true))->save();
            }

            $this->audit->record('content.reordered', $record, ['order' => $before], ['order' => $ids]);
        });
    }

    public function delete(ContentDefinition $definition, Model $record): void
    {
        if ($this->status($record) === PublishStatus::Published) {
            throw ValidationException::withMessages(['delete' => __('Archive this content before deleting it.')]);
        }

        if ($definition->childType() !== null && $this->children($definition, $record)->isNotEmpty()) {
            throw ValidationException::withMessages(['delete' => __('Delete the content inside it first.')]);
        }

        DB::transaction(function () use ($definition, $record): void {
            $this->audit->record('content.deleted', $record, ['title' => $definition->title($record)]);
            $record->delete();
        });
    }

    /** @return Collection<int, Model> */
    public function children(ContentDefinition $definition, Model $record): Collection
    {
        $type = $definition->childType();

        if ($type === null || ! $record->exists) {
            return new Collection;
        }

        $child = ContentRegistry::get($type);
        $key = $child->parent()['key'] ?? '';

        return $child->model()::query()->where($key, $record->getKey())->orderBy('sort_order')->orderBy('id')->get();
    }

    public function status(Model $record): ?PublishStatus
    {
        $status = $record->getAttribute('status');

        return $status instanceof PublishStatus ? $status : null;
    }

    private function ensureComplete(ContentDefinition $definition, Model $record): void
    {
        $missing = $definition->missing($record);

        if ($missing !== null) {
            throw ValidationException::withMessages(['status' => "{$definition->title($record)}: $missing"]);
        }
    }

    /**
     * Isi yang panjang hanya dicatat jumlah dan sidiknya, supaya audit log tetap kecil.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function summary(array $values): array
    {
        return array_map(function (mixed $value): mixed {
            $json = json_encode($value, JSON_THROW_ON_ERROR);

            return match (true) {
                strlen($json) <= 1000 => $value,
                is_array($value) => count($value).' items, '.substr(hash('sha256', $json), 0, 8),
                default => strlen($json).' characters, '.substr(hash('sha256', $json), 0, 8),
            };
        }, $values);
    }
}
