<?php

namespace App\Modules\Administration\Content;

use App\Models\MediaFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Isian, penyimpanan, dan syarat terbit satu jenis materi. */
abstract class ContentDefinition
{
    /** @return class-string<Model> */
    abstract public function model(): string;

    /** Nama jenis materi, tunggal dan jamak, sebagai kunci terjemahan. */
    abstract public function singular(): string;

    abstract public function plural(): string;

    /** @return list<Field> */
    abstract public function fields(Model $record): array;

    /** @return array<string, mixed> isi form untuk data yang sudah ada */
    abstract public function values(Model $record): array;

    /** @param array<string, mixed> $data hasil Field::clean */
    abstract public function save(Model $record, array $data): void;

    abstract public function title(Model $record): string;

    /** Keterangan singkat di daftar. */
    public function detail(Model $record): string
    {
        return '';
    }

    public function permission(): string
    {
        return 'content.manage';
    }

    public function viewPermission(): string
    {
        return 'content.view';
    }

    public function hasStatus(): bool
    {
        return true;
    }

    public function canDelete(): bool
    {
        return true;
    }

    /** Dibuat dari daftar utama, bukan hanya dari dalam induknya. */
    public function standsAlone(): bool
    {
        return true;
    }

    /** @return array{type: string, key: string}|null jenis induk dan kolom yang merujuk kepadanya */
    public function parent(): ?array
    {
        return null;
    }

    /** Jenis materi yang disusun di dalamnya. */
    public function childType(): ?string
    {
        return null;
    }

    /** @return Builder<Model> */
    public function query(string $search, ?string $level): Builder
    {
        $query = $this->model()::query();

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function (Builder $q) use ($like): void {
                foreach ($this->searchable() as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            });
        }

        if ($level !== null && $this->hasLevel()) {
            $query->whereRelation('level', 'code', $level);
        }

        return $query->latest('id');
    }

    public function hasLevel(): bool
    {
        return false;
    }

    /** @return list<string> */
    protected function searchable(): array
    {
        return ['title'];
    }

    /**
     * Pemeriksaan yang melihat beberapa isian sekaligus.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string> pesan menurut nama isian
     */
    public function errors(Model $record, array $data): array
    {
        return [];
    }

    /** Alasan belum boleh terbit, atau null jika sudah lengkap. */
    public function missing(Model $record): ?string
    {
        return null;
    }

    protected static function mediaId(mixed $publicId): ?int
    {
        return is_string($publicId) ? MediaFile::where('public_id', $publicId)->value('id') : null;
    }
}
