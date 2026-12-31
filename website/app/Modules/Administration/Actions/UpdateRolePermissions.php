<?php

namespace App\Modules\Administration\Actions;

use App\Models\User;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateRolePermissions
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param list<string> $codes */
    public function handle(User $actor, Role $role, array $codes): void
    {
        if ($role->code === RoleCode::SuperAdmin->value) {
            throw ValidationException::withMessages(['permissions' => __('The Super Admin role always has every permission.')]);
        }

        DB::transaction(function () use ($actor, $role, $codes): void {
            $before = $role->permissions()->pluck('code')->sort()->values()->all();
            $role->permissions()->sync(Permission::whereIn('code', $codes)->pluck('id'));
            $after = $role->permissions()->pluck('code')->sort()->values()->all();

            if ($before !== $after) {
                $this->audit->record('role.permissions_changed', $role, ['permissions' => $before], ['permissions' => $after], $actor);
            }
        });
    }
}
