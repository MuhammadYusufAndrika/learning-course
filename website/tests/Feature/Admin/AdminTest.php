<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Administration\Models\AuditLog;
use App\Modules\Identity\Actions\IssueSession;
use App\Modules\Identity\Actions\SyncRolesAndPermissions;
use App\Modules\Identity\Enums\PermissionCode;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(RoleCode $role = RoleCode::SuperAdmin): User
    {
        return User::factory()->withTwoFactor()->withRole($role)->create();
    }

    /** @return iterable<string, array{RoleCode, array<string, int>}> */
    public static function access(): iterable
    {
        $all = fn (int $overview, int $users, int $roles, int $audit) => [
            '/admin' => $overview, '/admin/users' => $users, '/admin/roles' => $roles, '/admin/audit-logs' => $audit,
        ];

        yield 'student' => [RoleCode::Student, $all(403, 403, 403, 403)];
        yield 'content' => [RoleCode::ContentAdmin, $all(200, 403, 403, 403)];
        yield 'support' => [RoleCode::SupportAdmin, $all(200, 200, 403, 403)];
        yield 'finance' => [RoleCode::FinanceAdmin, $all(200, 403, 403, 403)];
        yield 'super' => [RoleCode::SuperAdmin, $all(200, 200, 200, 200)];
    }

    /** @param array<string, int> $expected */
    #[DataProvider('access')]
    public function test_each_role_reaches_only_its_pages(RoleCode $role, array $expected): void
    {
        $this->actingAs($this->admin($role));

        foreach ($expected as $path => $status) {
            $this->assertSame($status, $this->get($path)->status(), $path);
        }
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_two_factor_is_optional_for_admins(): void
    {
        config(['identity.admin_requires_two_factor' => false]);

        $this->actingAs(User::factory()->withRole(RoleCode::SuperAdmin)->create())->get('/admin')->assertOk();
        $this->get('/settings/admin')->assertRedirect('/admin');
    }

    public function test_admins_must_enable_two_factor_when_it_is_required(): void
    {
        config(['identity.admin_requires_two_factor' => true]);
        $user = User::factory()->withRole(RoleCode::SuperAdmin)->create();

        $this->actingAs($user)->get('/admin')->assertRedirect('/settings/admin');
        $this->get('/settings/admin')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('settings/admin-access'));
    }

    public function test_the_two_factor_explanation_is_only_for_admins_who_need_it(): void
    {
        config(['identity.admin_requires_two_factor' => true]);

        $this->actingAs($this->admin())->get('/settings/admin')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->actingAs(User::factory()->withRole(RoleCode::Student)->create())->get('/settings/admin')->assertForbidden();
    }

    public function test_changes_require_a_confirmed_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin())->put("/admin/users/{$user->public_id}/status", ['status' => 'suspended'])
            ->assertRedirect('/user/confirm-password');
        $this->assertTrue($user->refresh()->isActive());
    }

    public function test_suspending_a_user_signs_them_out_and_is_audited(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        app(IssueSession::class)->handle($user, 'Pixel', 'android');

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->put("/admin/users/{$user->public_id}/status", ['status' => 'suspended'])->assertSessionHasNoErrors();

        $this->assertSame(UserStatus::Suspended, $user->refresh()->status);
        $this->assertSame(0, $user->tokens()->count());
        $log = AuditLog::where('action', 'user.status_changed')->firstOrFail();
        $this->assertSame([$admin->id, $user->id], [$log->actor_id, $log->subject_id]);
        $this->assertSame(['status' => 'suspended'], $log->after);
    }

    public function test_support_can_view_but_not_suspend(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->admin(RoleCode::SupportAdmin))->withSession(['auth.password_confirmed_at' => time()]);

        $this->get("/admin/users/{$user->public_id}")->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('history', null)->etc());
        $this->put("/admin/users/{$user->public_id}/status", ['status' => 'suspended'])->assertForbidden();
        $this->put("/admin/users/{$user->public_id}/roles", ['roles' => ['super_admin']])->assertForbidden();
    }

    public function test_the_last_super_admin_cannot_be_removed(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

        $this->put("/admin/users/{$admin->public_id}/roles", ['roles' => ['student']])->assertSessionHasErrors('roles');
        $this->assertTrue($admin->fresh()?->hasRole(RoleCode::SuperAdmin));

        $this->admin();
        $this->put("/admin/users/{$admin->public_id}/roles", ['roles' => ['student']])->assertSessionHasNoErrors();
        $this->assertFalse($admin->fresh()?->hasRole(RoleCode::SuperAdmin));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.roles_changed', 'subject_id' => $admin->id]);
    }

    public function test_role_permissions_can_change_and_survive_a_sync(): void
    {
        $this->actingAs($this->admin())->withSession(['auth.password_confirmed_at' => time()]);

        $this->put('/admin/roles/support_admin', ['permissions' => ['admin.access']])->assertSessionHasNoErrors();
        app(SyncRolesAndPermissions::class)->handle();
        $this->assertSame(['admin.access'], Role::where('code', 'support_admin')->firstOrFail()->permissions->pluck('code')->all());

        $this->put('/admin/roles/super_admin', ['permissions' => []])->assertSessionHasErrors('permissions');
        $this->assertCount(count(PermissionCode::cases()), Role::where('code', 'super_admin')->firstOrFail()->permissions);
    }

    public function test_user_search_treats_wildcards_as_text(): void
    {
        User::factory()->create(['name' => 'Rani 100%', 'email' => 'rani@example.com']);
        User::factory()->create(['name' => 'Budi', 'email' => 'budi@example.com']);

        $this->actingAs($this->admin())->get('/admin/users?search=100%25')
            ->assertInertia(fn (AssertableInertia $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Rani 100%')->etc());
    }

    public function test_admin_logins_are_audited(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();
        $student = User::factory()->create();

        $this->post('/login', ['email' => $student->email, 'password' => 'password']);
        $this->post('/logout');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password']);

        $this->assertSame([$admin->id], AuditLog::where('action', 'admin.login')->pluck('actor_id')->all());
    }

    public function test_audit_logs_cannot_be_changed(): void
    {
        $log = AuditLog::create(['action' => 'test']);

        $this->expectException(LogicException::class);
        $log->update(['action' => 'lain']);
    }

    public function test_the_create_admin_command(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Rani')->expectsQuestion('Email', 'rani@example.com')
            ->expectsQuestion('Password', 'password')->expectsQuestion('Repeat password', 'password')
            ->assertSuccessful();

        $this->assertTrue(User::firstOrFail()->hasRole(RoleCode::SuperAdmin));
    }
}
