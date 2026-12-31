<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Concerns\HasUlids;

/** Mengisi `public_id` dan memakainya di URL, sementara `id` tetap internal. */
trait HasPublicId
{
    use HasUlids;

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
