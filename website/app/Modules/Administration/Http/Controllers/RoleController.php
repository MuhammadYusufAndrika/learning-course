<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Actions\UpdateRolePermissions;
use App\Modules\Administration\Http\Requests\UpdatePermissionsRequest;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/roles', [
            'roles' => Role::with('permissions')->withCount('users')->orderBy('id')->get()
                ->map(fn (Role $role) => [
                    'code' => $role->code,
                    'name' => $role->name,
                    'users_count' => $role->users_count,
                    'permissions' => $role->permissions->pluck('code'),
                ]),
            'permissions' => Permission::orderBy('id')->get(['code', 'name', 'module']),
        ]);
    }

    public function update(UpdatePermissionsRequest $request, Role $role, UpdateRolePermissions $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var list<string> $permissions */
        $permissions = $request->validated('permissions');
        $action->handle($actor, $role, $permissions);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Permissions updated.')]);

        return back();
    }
}
