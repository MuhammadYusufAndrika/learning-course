<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/** Alamat push satu perangkat. Ikut terhapus saat perangkatnya keluar atau dicabut. */
#[Unguarded]
#[Hidden(['token'])]
class DeviceToken extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }
}
