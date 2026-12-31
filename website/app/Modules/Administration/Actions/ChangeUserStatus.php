<?php

namespace App\Modules\Administration\Actions;

use App\Models\User;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Identity\Actions\RevokeSessions;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Enums\UserStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeUserStatus
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly RevokeSessions $revokeSessions,
    ) {}

    public function handle(User $actor, User $user, UserStatus $status): void
    {
        DB::transaction(function () use ($actor, $user, $status): void {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($actor->is($user)) {
                throw ValidationException::withMessages(['status' => __('You cannot change your own status.')]);
            }

            if ($user->hasRole(RoleCode::SuperAdmin)) {
                throw ValidationException::withMessages(['status' => __('Remove the Super Admin role first.')]);
            }

            if ($user->status === $status) {
                return;
            }

            $before = $user->status;
            $user->forceFill(['status' => $status])->save();

            if ($status !== UserStatus::Active) {
                $this->revokeSessions->all($user, 'account_suspended');
            }

            $this->audit->record('user.status_changed', $user, ['status' => $before->value], ['status' => $status->value], $actor);
        });
    }
}
