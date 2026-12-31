<?php

namespace App\Support;

use Illuminate\Http\Resources\Json\JsonResource;

/** Membuat API Resource bisa dipakai sebagai props Inertia, supaya web dan mobile menerima bentuk data yang sama. */
class Props
{
    /** @return array<array-key, mixed> */
    public static function of(JsonResource $resource): array
    {
        /** @var array<array-key, mixed> */
        return json_decode($resource->toJson(), true, flags: JSON_THROW_ON_ERROR);
    }
}
