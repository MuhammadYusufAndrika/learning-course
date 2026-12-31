<?php

namespace App\Modules\Administration\Actions;

use App\Models\User;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateUserRoles
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param list<string> $codes */
    public function handle(User $actor, User $user, array $codes): void
    {
        DB::transaction(function () use ($actor, $user, $codes): void {
            // Mengunci role ini membuat pencabutan Super Admin berjalan bergantian.
            $superAdmin = Role::where('code', RoleCode::SuperAdmin->value)->lockForUpdate()->firstOrFail();
            $before = $user->roles()->pluck('code')->sort()->values()->all();

            $losesSuperAdmin = in_array(RoleCode::SuperAdmin->value, $before, true)
                && ! in_array(RoleCode::SuperAdmin->value, $codes, true);

            if ($losesSuperAdmin && $superAdmin->users()->count() <= 1) {
                throw ValidationException::withMessages(['roles' => __('At least one Super Admin must remain.')]);
            }

            $roles = Role::whereIn('code', $codes)->pluck('id');
            $changes = $user->roles()->sync($roles->mapWithKeys(fn (int $id) => [$id => []])->all());

            foreach ($changes['attached'] as $id) {
                $user->roles()->updateExistingPivot($id, ['assigned_by' => $actor->id]);
            }

            $after = $user->roles()->pluck('code')->sort()->values()->all();

            if ($before !== $after) {
                $this->audit->record('user.roles_changed', $user, ['roles' => $before], ['roles' => $after], $actor);
            }
        });
    }
}
