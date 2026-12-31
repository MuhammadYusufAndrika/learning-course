<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Enums\PermissionCode;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use Illuminate\Support\Facades\DB;

/**
 * Menyamakan tabel role dan permission dengan enum. Aman dijalankan ulang:
 * hanya permission baru yang diberi role awal, sehingga pengaturan admin
 * yang sudah ada tidak tertimpa.
 */
class SyncRolesAndPermissions
{
    public function handle(): void
    {
        DB::transaction(function (): void {
            $roles = [];

            foreach (RoleCode::cases() as $code) {
                $roles[$code->value] = Role::firstOrCreate(['code' => $code->value], ['name' => $code->label()]);
            }

            foreach (PermissionCode::cases() as $code) {
                $permission = Permission::firstOrCreate(
                    ['code' => $code->value],
                    ['name' => $code->label(), 'module' => $code->module()],
                );

                if (! $permission->wasRecentlyCreated) {
                    continue;
                }

                foreach (RoleCode::cases() as $role) {
                    if (in_array($code, $role->defaultPermissions(), true)) {
                        $roles[$role->value]->permissions()->attach($permission);
                    }
                }
            }
        });
    }
}
