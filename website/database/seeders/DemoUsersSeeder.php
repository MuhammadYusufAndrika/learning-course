<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Identity\Actions\RegisterUser;
use App\Modules\Identity\Enums\LearningGoal;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\Role;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\SubscriptionLifecycle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Akun contoh untuk mencoba tiap peran dan paket di komputer sendiri. Akun yang emailnya sudah ada dilewati.
 *
 * Kata sandinya tertulis di sini, jadi seeder ini menolak berjalan di luar lingkungan lokal dan test.
 */
class DemoUsersSeeder extends Seeder
{
    /** Dipakai semua akun contoh. */
    public const string PASSWORD = 'password';

    /** Email, nama, role admin. */
    private const array ADMINS = [
        ['superadmin@example.com', 'Demo Super Admin', RoleCode::SuperAdmin],
        ['konten@example.com', 'Demo Admin Konten', RoleCode::ContentAdmin],
        ['support@example.com', 'Demo Admin Support', RoleCode::SupportAdmin],
        ['finance@example.com', 'Demo Admin Finance', RoleCode::FinanceAdmin],
    ];

    /** Email, nama, paket berbayar, tujuan belajar, target menit per hari, level. */
    private const array STUDENTS = [
        ['free@example.com', 'Demo Siswa Free', null, LearningGoal::Travel, 10, 'A1'],
        ['basic@example.com', 'Demo Siswa Basic', 'basic', LearningGoal::Study, 15, 'A1'],
        ['pro@example.com', 'Demo Siswa Pro', 'pro', LearningGoal::Work, 20, 'A2'],
        ['premium@example.com', 'Demo Siswa Premium', 'premium', LearningGoal::Exam, 30, 'B1'],
    ];

    public function run(RegisterUser $register, SubscriptionLifecycle $subscriptions): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command->error('Akun contoh hanya untuk komputer lokal. Tidak ada yang dibuat.');

            return;
        }

        foreach (self::ADMINS as [$email, $name, $role]) {
            $this->account($register, $email, $name, fn (User $user) => $user->roles()
                ->attach(Role::where('code', $role->value)->firstOrFail()));
        }

        foreach (self::STUDENTS as [$email, $name, $plan, $goal, $minutes, $level]) {
            $user = $this->account($register, $email, $name, fn (User $user) => $user->profile()->update([
                'learning_goal' => $goal->value,
                'daily_goal_minutes' => $minutes,
                'current_cefr_level_id' => CefrLevel::where('code', $level)->valueOrFail('id'),
            ]));

            // Paketnya berlaku satu bulan. Menjalankan seeder lagi setelah itu memulainya kembali.
            if ($plan !== null && ! $user->trashed() && Subscription::where('user_id', $user->id)->covering()->doesntExist()) {
                $subscriptions->start($user->id, SubscriptionPlan::current($plan)->id);
            }
        }

        $this->account($register, 'belum-verifikasi@example.com', 'Demo Belum Verifikasi',
            fn (User $user) => $user->forceFill(['email_verified_at' => null])->save());
        $this->account($register, 'ditangguhkan@example.com', 'Demo Ditangguhkan',
            fn (User $user) => $user->forceFill(['status' => UserStatus::Suspended])->save());
    }

    /** @param callable(User): mixed $prepare hanya dijalankan untuk akun baru */
    private function account(RegisterUser $register, string $email, string $name, callable $prepare): User
    {
        $existing = User::withTrashed()->where('email', $email)->first();

        return $existing ?? DB::transaction(function () use ($register, $email, $name, $prepare): User {
            $user = $register->handle(['name' => $name, 'email' => $email, 'password' => self::PASSWORD]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $prepare($user);

            return $user;
        });
    }
}
