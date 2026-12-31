<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\AccountPurged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Menyamarkan akun yang masa tunggunya habis. Baris user tetap ada untuk riwayat transaksi. */
class PurgeDeletedAccounts
{
    public function handle(): int
    {
        $count = 0;

        User::onlyTrashed()
            ->where('deleted_at', '<=', now()->subDays(config()->integer('identity.account_purge_days')))
            ->where('email', 'not like', '%@deleted.invalid')
            ->eachById(function (User $user) use (&$count): void {
                DB::transaction(function () use ($user): void {
                    $user->profile()->delete();
                    $user->mobileSessions()->delete();
                    $user->passkeys()->delete();
                    DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                    DB::table('sessions')->where('user_id', $user->id)->delete();

                    $user->forceFill([
                        'name' => 'Deleted user',
                        'email' => $user->public_id.'@deleted.invalid',
                        'email_verified_at' => null,
                        'password' => Str::random(64),
                        'remember_token' => null,
                        'two_factor_secret' => null,
                        'two_factor_recovery_codes' => null,
                        'two_factor_confirmed_at' => null,
                    ])->save();
                    AccountPurged::dispatch($user->id);
                });
                $count++;
            });

        return $count;
    }
}
