<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Enums\UserStatus;
use Illuminate\Support\Facades\DB;

/** Menutup akun. Data pribadi dihapus oleh PurgeDeletedAccounts setelah masa tunggu. */
class DeleteAccount
{
    public function __construct(private readonly RevokeSessions $revokeSessions) {}

    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->revokeSessions->all($user, 'account_deleted');
            $user->forceFill(['status' => UserStatus::Deleted])->save();
            $user->delete();
        });
    }
}
