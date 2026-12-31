<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/** File unggahan admin. Dipakai lintas modul, seperti User. */
#[Unguarded]
class MediaFile extends Model
{
    use HasPublicId, SoftDeletes;

    /** File disimpan privat, jadi alamatnya hanya berlaku sementara. */
    public function url(): string
    {
        return Storage::disk($this->disk)->temporaryUrl($this->path, now()->addHours(6));
    }

    /** @return array{id: string, url: string, mime: string, alt: string|null} */
    public function toSummary(): array
    {
        return ['id' => $this->public_id, 'url' => $this->url(), 'mime' => $this->mime, 'alt' => $this->alt_text];
    }
}
