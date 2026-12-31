<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Pengaturan yang boleh diubah admin tanpa deploy, di tabel `system_settings`. */
class Settings
{
    public function get(string $key, mixed $default = null): mixed
    {
        $value = DB::table('system_settings')->where('key', $key)->value('value');

        return $value === null ? $default : json_decode((string) $value, true, flags: JSON_THROW_ON_ERROR);
    }

    public function put(string $key, mixed $value, ?int $userId = null): void
    {
        DB::table('system_settings')->upsert(
            [['key' => $key, 'value' => json_encode($value, JSON_THROW_ON_ERROR), 'updated_by' => $userId, 'created_at' => now(), 'updated_at' => now()]],
            ['key'],
            ['value', 'updated_by', 'updated_at'],
        );
    }
}
