<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Administration\Models\AuditLog;
use App\Modules\Ai\Contracts\PromptLibrary;
use App\Modules\Ai\Enums\AiPurpose;
use App\Modules\Ai\Models\AiPromptVersion;
use App\Modules\Ai\Models\AiProvider;
use App\Modules\Ai\Services\UsageRecorder;
use App\Modules\Conversation\Models\AiScenario;
use App\Modules\Conversation\Models\AiTutor;
use App\Modules\Conversation\Services\ConversationAvailability;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Services\QuotaLedger;
use App\Support\Settings;
use Database\Seeders\ConversationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AiAdminTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(RoleCode $role = RoleCode::SuperAdmin): User
    {
        $user = User::factory()->withTwoFactor()->withRole($role)->create();
        $this->actingAs($user);

        return $user;
    }

    /** @return iterable<string, array{RoleCode, int, int}> */
    public static function access(): iterable
    {
        yield 'student' => [RoleCode::Student, 403, 403];
        yield 'content' => [RoleCode::ContentAdmin, 403, 403];
        yield 'finance' => [RoleCode::FinanceAdmin, 200, 403];
        yield 'super' => [RoleCode::SuperAdmin, 200, 200];
    }

    #[DataProvider('access')]
    public function test_pages_need_the_right_permission(RoleCode $role, int $usage, int $manage): void
    {
        $this->seed(ConversationSeeder::class);
        $this->signIn($role);
        $tutor = AiTutor::firstOrFail()->public_id;

        $this->get('/admin/ai/usage')->assertStatus($usage);

        foreach (['/admin/ai/settings', '/admin/ai/prompts', '/admin/ai/prompts/base', '/admin/content/ai-tutors', '/admin/content/ai-scenarios', "/admin/content/ai-tutors/$tutor/edit"] as $page) {
            $this->get($page)->assertStatus($manage);
        }

        if ($manage === 403) {
            $this->put('/admin/ai/providers/gemini-voice/activate')->assertForbidden();
            $this->put("/admin/content/ai-tutors/$tutor", [])->assertForbidden();
            $this->post('/admin/content/ai-tutors', [])->assertForbidden();
        }
    }

    public function test_the_provider_is_switched_without_showing_any_key(): void
    {
        config(['ai.keys' => ['openai' => 'sk-RAHASIA', 'anthropic' => null, 'gemini' => 'g-RAHASIA']]);
        $this->signIn();

        $this->get('/admin/ai/settings')->assertOk()->assertDontSee('RAHASIA')
            ->assertInertia(fn (AssertableInertia $page) => $page->has('providers', 5)->where('providers.0.is_active', true)->where('providers.2.is_configured', false));

        $this->put('/admin/ai/providers/gemini-voice/activate')->assertSessionHasNoErrors();
        $this->assertSame(['gemini-voice', 'claude-text'], AiProvider::where('is_active', true)->orderBy('id')->pluck('code')->all());
        $this->put('/admin/ai/providers/claude-text/activate')->assertSessionHasErrors('claude-text');
        $this->assertDatabaseHas('audit_logs', ['action' => 'ai.provider_activated']);

        $this->put('/admin/ai/providers/gemini-voice', ['model' => 'gemini-live-2', 'per_minute' => 0.03])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('ai_providers', ['code' => 'gemini-voice', 'model' => 'gemini-live-2', 'cost_per_minute_micros' => 30_000]);
        $this->put('/admin/ai/providers/gemini-voice', ['model' => 'a/../b', 'per_minute' => 1])->assertSessionHasErrors('model');
    }

    public function test_a_key_is_checked_without_creating_anything(): void
    {
        config(['ai.keys.openai' => 'sk-test']);
        $this->signIn();
        Http::preventStrayRequests();
        Http::fakeSequence()->push(['id' => 'gpt-live-1.2'])->push(['error' => ['message' => 'Incorrect API key provided']], 401);

        $this->post('/admin/ai/providers/openai-voice/check')->assertSessionHasNoErrors();
        $this->post('/admin/ai/providers/openai-voice/check')->assertSessionHasErrors(['openai-voice' => 'OpenAI: HTTP 401 Incorrect API key provided']);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === 'https://api.openai.com/v1/models/gpt-live-1.2');
    }

    public function test_general_settings_apply_to_new_accounts_only(): void
    {
        $this->signIn();
        $old = User::factory()->withRole(RoleCode::Student)->create();
        $this->assertSame(300, app(AiQuota::class)->summary($old)->available());

        $this->put('/admin/ai/settings', ['sessions_enabled' => false, 'daily_cost_limit' => 2.5, 'free_minutes' => 10])->assertSessionHasNoErrors();

        $new = User::factory()->withRole(RoleCode::Student)->create();
        $this->assertSame(300, app(AiQuota::class)->summary($old)->available());
        $this->assertSame(600, app(AiQuota::class)->summary($new)->available());
        $this->assertSame(2_500_000, app(Settings::class)->get(UsageRecorder::DAILY_LIMIT));
        $this->assertFalse(app(Settings::class)->get(ConversationAvailability::ENABLED));
        $this->get('/admin/ai/settings')->assertInertia(fn (AssertableInertia $page) => $page->where('general.free_minutes', 10)->where('general.sessions_enabled', false));
    }

    public function test_prompts_are_versioned(): void
    {
        $this->signIn();
        $library = app(PromptLibrary::class);
        $original = $library->active('evaluation');

        $this->post('/admin/ai/prompts/evaluation', ['content' => 'Baru {level}', 'activate' => false])->assertSessionHasNoErrors();
        $this->assertSame($original->id, $library->active('evaluation')->id);
        $this->put('/admin/ai/prompts/evaluation/versions/2/activate')->assertSessionHasNoErrors();
        $this->assertSame([2, 'Baru {level}'], [$library->active('evaluation')->version, $library->active('evaluation')->content]);
        $this->put('/admin/ai/prompts/evaluation/versions/1/activate')->assertSessionHasNoErrors();
        $this->assertSame(1, $library->active('evaluation')->version);
        $this->assertSame(1, AiPromptVersion::where('key', 'evaluation')->where('status', 'active')->count());

        $this->post('/admin/ai/prompts/evaluation', ['content' => 'Halo {nama}', 'activate' => true])->assertSessionHasErrors('content');
        $this->get('/admin/ai/prompts/tidak-ada')->assertNotFound();
        $this->put('/admin/ai/prompts/evaluation/versions/9/activate')->assertNotFound();
    }

    public function test_tutors_and_scenarios_are_edited_like_other_content(): void
    {
        $this->seed(ConversationSeeder::class);
        $this->signIn();
        $tutor = ['name' => 'Lena', 'description' => 'Ceria', 'persona' => 'You are Lena.', 'gender' => 'female', 'voice_openai' => 'juni', 'voice_gemini' => 'Leda', 'recommended_levels' => ['A1'], 'is_active' => true, 'sort_order' => 4];

        $this->post('/admin/content/ai-tutors', $tutor)->assertSessionHasNoErrors();
        $this->assertEquals(['openai' => 'juni', 'gemini' => 'Leda'], AiTutor::where('name', 'Lena')->firstOrFail()->voices);
        $this->post('/admin/content/ai-tutors', [...$tutor, 'recommended_levels' => ['A9']])->assertSessionHasErrors('recommended_levels');
        $this->post('/admin/content/ai-tutors', [...$tutor, 'voice_openai' => 'x'])->assertSessionHasErrors('voice_openai');

        $scenario = ['title' => 'Di bank', 'description' => 'Membuka rekening', 'mode' => 'roleplay', 'level_from' => 'A2', 'level_to' => 'B1', 'user_role' => 'Nasabah', 'tutor_role' => 'Petugas', 'goals' => ['Membuka rekening'], 'is_active' => true, 'sort_order' => 1];
        $this->post('/admin/content/ai-scenarios', $scenario)->assertSessionHasNoErrors();
        $this->assertSame(['Membuka rekening'], AiScenario::where('title', 'Di bank')->firstOrFail()->goals);
        $this->post('/admin/content/ai-scenarios', [...$scenario, 'level_to' => 'A1'])->assertSessionHasErrors('level_to');
        $this->post('/admin/content/ai-scenarios', [...$scenario, 'tutor_role' => null])->assertSessionHasErrors('tutor_role');
        $this->get('/admin/content/ai-scenarios?search=bank')->assertInertia(fn (AssertableInertia $page) => $page->has('rows.data', 1));
    }

    public function test_quota_is_corrected_once_with_a_reason(): void
    {
        $user = User::factory()->withRole(RoleCode::Student)->create();
        $this->signIn();
        $data = ['minutes' => 10, 'reason' => 'Gangguan layanan', 'request_id' => (string) Str::uuid()];

        $this->post("/admin/users/{$user->public_id}/quota", $data)->assertSessionHasNoErrors();
        $this->post("/admin/users/{$user->public_id}/quota", $data)->assertSessionHasNoErrors();
        $this->assertSame(900, app(AiQuota::class)->summary($user)->available());
        $this->assertSame(1, AuditLog::where('action', 'quota.adjusted')->count());

        $this->post("/admin/users/{$user->public_id}/quota", [...$data, 'minutes' => -16, 'request_id' => (string) Str::uuid()]);
        $this->assertSame(900, app(AiQuota::class)->summary($user)->available());
        $this->assertSame([], app(QuotaLedger::class)->mismatches());
        $this->get("/admin/users/{$user->public_id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('quota.available_seconds', 900)->has('ledger', 2)->where('ledger.0.reason', 'Gangguan layanan'));

        $this->signIn(RoleCode::ContentAdmin);
        $this->post("/admin/users/{$user->public_id}/quota", $data)->assertForbidden();
    }

    public function test_the_cost_page_groups_by_local_day(): void
    {
        $admin = $this->signIn();
        // 00:30 di Jakarta masih tanggal sebelumnya menurut UTC.
        $this->travelTo('2026-05-09 17:30:00');
        app(UsageRecorder::class)->text(AiProvider::where('code', 'openai-text')->firstOrFail(), AiPurpose::Grading, 'gpt-6.2-sol', $admin->id, null, 1_000_000, 0);
        $this->travelTo('2026-05-10 05:00:00');

        $this->get('/admin/ai/usage?days=7')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('days', 7)->where('days.6', ['date' => '2026-05-10', 'cost' => 2])->where('days.5.cost', 0)
            ->where('totals.cost', 2)->where('today.cost', 2)->where('models.0.requests', 1)->where('users.0.name', $admin->name));
    }
}
