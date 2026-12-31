<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Models\Role;
use Illuminate\Support\Facades\DB;

/** Satu-satunya jalur pembuatan akun siswa, untuk web dan mobile. */
class RegisterUser
{
    /** @param array{name: string, email: string, password: string, locale?: string, timezone?: string} $data */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create($data);
            $user->profile()->create();
            $user->roles()->attach(Role::where('code', RoleCode::Student->value)->firstOrFail());

            foreach (['terms', 'privacy'] as $type) {
                if ($version = config("identity.{$type}_version")) {
                    $user->consents()->create([
                        'type' => $type,
                        'document_version' => $version,
                        'granted_at' => now(),
                    ]);
                }
            }

            return $user;
        });
    }

    public static function requiresConsent(): bool
    {
        return config('identity.terms_version') || config('identity.privacy_version');
    }
}
