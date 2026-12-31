<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Enums\PermissionCode;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Models\Subscription;
use Database\Seeders\DemoUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoUsersSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_and_plan_has_an_account(): void
    {
        $this->seed(DemoUsersSeeder::class);

        foreach ([
            'superadmin' => RoleCode::SuperAdmin,
            'konten' => RoleCode::ContentAdmin,
            'support' => RoleCode::SupportAdmin,
            'finance' => RoleCode::FinanceAdmin,
        ] as $name => $role) {
            $this->assertTrue($this->account($name)->hasRole($role), $name);
            $this->assertTrue($this->account($name)->hasPermission(PermissionCode::AdminAccess), $name);
        }

        foreach (['free' => 300, 'basic' => 1800, 'pro' => 4500, 'premium' => 9000] as $name => $seconds) {
            $this->assertFalse($this->account($name)->hasPermission(PermissionCode::AdminAccess), $name);
            $this->assertSame($seconds, app(AiQuota::class)->summary($this->account($name))->available(), $name);
            $this->assertNotNull($this->account($name)->profile?->learning_goal, $name);
        }

        $this->assertNull($this->account('belum-verifikasi')->email_verified_at);
        $this->assertSame(UserStatus::Suspended, $this->account('ditangguhkan')->status);
    }

    public function test_the_written_password_opens_the_account(): void
    {
        $this->seed(DemoUsersSeeder::class);

        $this->post('/login', ['email' => 'pro@example.com', 'password' => DemoUsersSeeder::PASSWORD]);

        $this->assertAuthenticatedAs($this->account('pro'));
    }

    public function test_seeding_again_keeps_changes_and_restarts_an_ended_plan(): void
    {
        $this->seed(DemoUsersSeeder::class);
        $this->account('basic')->update(['name' => 'Nama baru']);

        $this->seed(DemoUsersSeeder::class);

        $this->assertSame(10, User::count());
        $this->assertSame(3, Subscription::count());
        $this->assertSame('Nama baru', $this->account('basic')->name);

        $this->travel(2)->months();
        $this->seed(DemoUsersSeeder::class);

        $this->assertSame(6, Subscription::count());
        $this->assertSame(3, Subscription::query()->covering()->count());
    }

    public function test_nothing_is_created_outside_a_local_environment(): void
    {
        foreach (['production', 'staging'] as $environment) {
            $this->app?->detectEnvironment(fn () => $environment);
            $this->artisan('db:seed', ['--class' => DemoUsersSeeder::class, '--force' => true]);
        }

        $this->assertSame(0, User::count());
    }

    private function account(string $name): User
    {
        return User::where('email', "{$name}@example.com")->firstOrFail();
    }
}
