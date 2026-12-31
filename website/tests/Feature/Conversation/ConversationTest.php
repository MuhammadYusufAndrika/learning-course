<?php

namespace Tests\Feature\Conversation;

use App\Models\User;
use App\Modules\Ai\Contracts\TextGenerator;
use App\Modules\Ai\Contracts\VoiceClosing;
use App\Modules\Ai\Contracts\VoiceGateway;
use App\Modules\Conversation\ConversationServiceProvider;
use App\Modules\Conversation\Jobs\EvaluateConversation;
use App\Modules\Conversation\Models\AiMessage;
use App\Modules\Conversation\Models\AiScenario;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Models\AiTutor;
use App\Modules\Conversation\Services\TranscriptEraser;
use App\Modules\Conversation\Services\VoiceConsent;
use App\Modules\Identity\Actions\PurgeDeletedAccounts;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Contracts\PlanPurchases;
use App\Modules\Subscription\Models\AiQuotaLedger;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\QuotaLedger;
use App\Support\Settings;
use Database\Seeders\ConversationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Laravel\Sanctum\Sanctum;
use Tests\Support\BuildsCourses;
use Tests\Support\FakeText;
use Tests\Support\FakeVoice;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use BuildsCourses, RefreshDatabase;

    private FakeVoice $voice;

    private FakeText $text;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ConversationSeeder::class);
        $this->app->instance(VoiceGateway::class, $this->voice = new FakeVoice);
        $this->app->instance(TextGenerator::class, $this->text = new FakeText(self::evaluation()));
        $this->freezeSecond();
        $this->user = $this->student();
        app(VoiceConsent::class)->save($this->user, voice: true, transcript: true);
        Sanctum::actingAs($this->user);
    }

    /** @return array<string, mixed> */
    private static function evaluation(): array
    {
        $score = fn (int $value) => ['score' => $value, 'note' => 'Bagus.'];

        return [
            'summary' => 'Kamu bisa memperkenalkan diri.',
            'scores' => ['grammar' => $score(60), 'vocabulary' => $score(70), 'fluency' => $score(140), 'comprehension' => $score(80), 'response_quality' => $score(-5)],
            'mistakes' => [
                ['quote' => 'Ich habe in Bandung geboren', 'correction' => 'Ich bin in Bandung geboren', 'explanation' => 'Pakai "sein".'],
                ['quote' => 'Ich bin müde gewesen', 'correction' => '-', 'explanation' => 'Tidak pernah diucapkan.'],
            ],
            'vocabulary_items' => [['german' => 'der Beruf', 'meaning' => 'pekerjaan']],
            'grammar_topics' => [['title' => 'Perfekt', 'reason' => 'Pilihan haben atau sein.']],
            'suggestions' => ['Ceritakan harimu dalam bentuk lampau.'],
        ];
    }

    /** @param array<string, mixed> $choice */
    private function create(array $choice = []): TestResponse
    {
        return $this->postJson('/api/v1/ai/sessions', [
            'tutor_id' => AiTutor::firstOrFail()->public_id, 'level' => 'A1', 'mode' => 'free', ...$choice,
        ]);
    }

    private function start(): AiSession
    {
        $id = $this->create()->assertCreated()->json('data.id');
        $this->postJson("/api/v1/ai/sessions/$id/initialize", ['sdp_offer' => "v=0\r\noffer"])->assertOk();

        return AiSession::where('public_id', $id)->firstOrFail();
    }

    /** @return list<array<string, mixed>> */
    private function speech(): array
    {
        return [
            ['sequence' => 1, 'speaker' => 'tutor', 'content' => 'Hallo! Wie heißt du?', 'start_ms' => 0, 'end_ms' => 2000],
            ['sequence' => 2, 'speaker' => 'user', 'content' => str_repeat('Ich heiße Budi und komme aus Indonesien. ', 7), 'start_ms' => 3000, 'end_ms' => 30000],
            ['sequence' => 3, 'speaker' => 'user', 'content' => 'Ich habe in Bandung geboren.', 'start_ms' => 31000, 'end_ms' => 36000],
        ];
    }

    private function used(): int
    {
        $this->assertSame([], app(QuotaLedger::class)->mismatches());

        return app(AiQuota::class)->summary($this->user)->used;
    }

    public function test_the_choices_never_contain_internal_instructions(): void
    {
        $tutors = $this->getJson('/api/v1/ai/tutors')->assertOk()->assertJsonCount(3, 'data')->getContent();
        $this->assertStringNotContainsString('nuri', (string) $tutors);
        $this->assertStringNotContainsString('persona', (string) $tutors);

        $this->getJson('/api/v1/ai/scenarios?mode=roleplay&level=A1')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Memesan kopi');
        $this->getJson('/api/v1/ai/quota')->assertOk()->assertJsonPath('data.available_seconds', 300)
            ->assertJsonPath('data.max_session_seconds', 900)->assertJsonPath('data.availability', 'open');
    }

    public function test_a_whole_conversation(): void
    {
        $scenario = AiScenario::where('title', 'Memesan kopi')->firstOrFail();
        $id = $this->create(['mode' => 'roleplay', 'scenario_id' => $scenario->public_id])->assertCreated()
            ->assertJsonPath('data.status', 'created')->assertJsonPath('data.protocol', 'openai')->json('data.id');
        $this->assertSame(0, app(AiQuota::class)->summary($this->user)->reserved);

        $this->postJson("/api/v1/ai/sessions/$id/initialize", ['sdp_offer' => "v=0\r\noffer\r\n"])->assertOk()
            ->assertJsonPath('data.sdp_answer', "v=0\r\nanswer")->assertJsonPath('data.max_seconds', 300);
        $this->assertSame(300, app(AiQuota::class)->summary($this->user)->reserved);

        // Tutor menyesuaikan level dan memakai peran serta kalimat pembuka skenario.
        $request = $this->voice->request;
        $this->assertNotNull($request);
        $this->assertSame("v=0\r\noffer\r\n", $request->offer);
        $this->assertStringContainsString('A1', $request->instructions);
        $this->assertStringContainsString('Barista yang ramah', $request->instructions);
        $this->assertStringContainsString('Was möchten Sie bestellen?', $request->opening);
        $this->assertStringNotContainsString('{', $request->instructions.$request->opening);
        $this->assertStringNotContainsString($this->user->email, $request->instructions.$request->safetyId);

        $this->travel(40)->seconds();
        $messages = $this->speech();
        $this->putJson("/api/v1/ai/sessions/$id/transcript", ['messages' => [$messages[0], [...$messages[1], 'content' => 'Ich heiße']]])
            ->assertOk()->assertJsonPath('data.status', 'active');
        $this->travel(50)->seconds();
        $this->postJson("/api/v1/ai/sessions/$id/complete", ['messages' => array_slice($messages, 1)])
            ->assertOk()->assertJsonPath('data.status', 'completed')->assertJsonPath('data.billed_seconds', 90);

        $this->assertSame(90, $this->used());
        $this->assertSame([90], $this->voice->usage);
        $this->assertCount(1, $this->voice->closed);
        $this->getJson("/api/v1/ai/sessions/$id")->assertOk()->assertJsonCount(3, 'data.messages')
            ->assertJsonPath('data.messages.1.content', trim($messages[1]['content']));
        $this->getJson("/api/v1/ai/sessions/$id/evaluation")->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.scores.2', ['skill' => 'fluency', 'score' => 100, 'note' => ''])
            ->assertJsonPath('data.is_detailed', false)
            ->assertJsonPath('data.scores.4.score', 0)
            ->assertJsonCount(1, 'data.mistakes')
            ->assertJsonPath('data.pronunciation', null)->assertJsonPath('data.pronunciation_available', false)
            ->assertJsonPath('data.stats.learner_turns', 2);
        $this->getJson('/api/v1/ai/sessions')->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('learning_activities', ['user_id' => $this->user->id, 'type' => 'conversation_completed', 'subject_id' => AiSession::firstOrFail()->id]);
        $this->getJson('/api/v1/learning/progress')->assertOk()->assertJsonPath('data.summary.seconds_today', 90);
    }

    public function test_starting_needs_consent_quota_and_a_working_service(): void
    {
        app(VoiceConsent::class)->save($this->user, voice: false, transcript: false);
        $this->create()->assertConflict()->assertJsonPath('error.code', 'consent_required');
        $this->putJson('/api/v1/ai/consent', ['voice' => true, 'transcript' => false])->assertOk()->assertJsonPath('data', ['voice' => true, 'transcript' => false]);

        app(Settings::class)->put('ai.sessions_enabled', false, $this->user->id);
        $this->create()->assertServiceUnavailable()->assertJsonPath('error.code', 'ai_paused');
        app(Settings::class)->put('ai.sessions_enabled', true, $this->user->id);

        $this->voice->ready = false;
        $this->create()->assertServiceUnavailable()->assertJsonPath('error.code', 'not_configured');
        $this->voice->ready = true;

        app(QuotaLedger::class)->adjust($this->user, -241, 'test', $this->user, 'a');
        $this->create()->assertStatus(402)->assertJsonPath('error.code', 'quota_insufficient')->assertJsonPath('error.details.available_seconds', 59);
        $this->assertDatabaseCount('ai_sessions', 0);
    }

    public function test_free_minutes_are_given_once_and_only_to_verified_accounts(): void
    {
        $new = User::factory()->unverified()->withRole(RoleCode::Student)->create();
        $this->assertSame(0, app(AiQuota::class)->summary($new)->available());
        $new->forceFill(['email_verified_at' => now()])->save();
        $this->assertSame(300, app(AiQuota::class)->summary($new)->available());

        $this->travel(2)->years();
        $this->assertSame(300, app(AiQuota::class)->summary($new)->available());
        $this->assertSame(1, AiQuotaLedger::where('user_id', $new->id)->count());
    }

    public function test_a_choice_must_fit(): void
    {
        $scenario = AiScenario::where('title', 'Rapat proyek yang terlambat')->firstOrFail()->public_id;
        $this->create(['mode' => 'roleplay'])->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed');
        $this->create(['mode' => 'roleplay', 'scenario_id' => $scenario])->assertUnprocessable();
        $this->create(['mode' => 'guided', 'scenario_id' => $scenario, 'level' => 'B2'])->assertUnprocessable();
        $this->create(['level' => 'Z9'])->assertUnprocessable();
        AiTutor::query()->update(['is_active' => false]);
        $this->create()->assertUnprocessable();
    }

    public function test_a_provider_failure_costs_nothing(): void
    {
        $this->voice->refuses = true;
        $id = $this->create()->json('data.id');
        $this->postJson("/api/v1/ai/sessions/$id/initialize", ['sdp_offer' => 'v=0'])->assertServiceUnavailable()
            ->assertJsonPath('error.code', 'provider_unavailable')->assertDontSee('HTTP 500');

        $this->assertSame(0, $this->used());
        $this->assertSame(300, app(AiQuota::class)->summary($this->user)->available());
        $this->assertDatabaseHas('ai_sessions', ['status' => 'failed', 'end_reason' => 'provider_failed', 'error' => 'OpenAI: HTTP 500']);
        $this->postJson("/api/v1/ai/sessions/$id/initialize", ['sdp_offer' => 'v=0'])->assertConflict();

        $this->voice->refuses = false;
        $this->start();
    }

    public function test_only_one_conversation_runs_at_a_time(): void
    {
        $first = $this->create()->json('data.id');
        $second = $this->create()->json('data.id');
        $this->postJson("/api/v1/ai/sessions/$first/initialize", ['sdp_offer' => 'v=0'])->assertConflict()->assertJsonPath('error.code', 'session_not_startable');
        $this->postJson("/api/v1/ai/sessions/$second/initialize", ['sdp_offer' => 'v=0'])->assertOk();
        $this->create()->assertConflict()->assertJsonPath('error.code', 'session_already_active');

        // Dua permintaan bersamaan yang lolos pemeriksaan awal tetap ditolak oleh database.
        AiSession::where('public_id', $first)->update(['status' => 'created']);
        $this->postJson("/api/v1/ai/sessions/$first/initialize", ['sdp_offer' => 'v=0'])->assertConflict()->assertJsonPath('error.code', 'session_already_active');
        $this->assertSame(300, app(AiQuota::class)->summary($this->user)->reserved);
        $this->assertSame(0, $this->used());
    }

    public function test_the_server_ends_the_conversation_when_the_time_is_up(): void
    {
        $session = $this->start();
        $this->travel(310)->seconds();
        ConversationServiceProvider::sweep();
        ConversationServiceProvider::sweep();

        $session->refresh();
        $this->assertSame(['completed', 'time_limit', 300], [$session->status->value, $session->end_reason?->value, $session->billed_seconds]);
        $this->assertSame(300, $this->used());
        $this->assertCount(1, $this->voice->closed);
        $this->create()->assertStatus(402);
    }

    public function test_a_heartbeat_after_the_deadline_ends_it_too(): void
    {
        $session = $this->start();
        $this->travel(301)->seconds();
        $this->putJson("/api/v1/ai/sessions/{$session->public_id}/transcript", ['messages' => []])->assertOk()->assertJsonPath('data.status', 'completed');
        $this->assertSame(300, $this->used());
    }

    public function test_a_lost_connection_is_charged_until_the_last_sign_of_life(): void
    {
        $session = $this->start();
        $this->travel(30)->seconds();
        $this->putJson("/api/v1/ai/sessions/{$session->public_id}/transcript", ['messages' => []])->assertOk();
        $this->travel(44)->seconds();
        ConversationServiceProvider::sweep();
        $this->assertSame('active', $session->refresh()->status->value);
        $this->travel(2)->seconds();
        ConversationServiceProvider::sweep();

        $this->assertSame('connection_lost', $session->refresh()->end_reason?->value);
        $this->assertSame(30, $this->used());
    }

    public function test_the_official_duration_wins_when_it_is_shorter(): void
    {
        $session = $this->start();
        $this->travel(80)->seconds();
        $this->voice->closing = new VoiceClosing(true, 71);
        $this->postJson("/api/v1/ai/sessions/{$session->public_id}/complete")->assertOk()->assertJsonPath('data.billed_seconds', 71);

        $session = $this->start();
        $this->travel(20)->seconds();
        $this->voice->closing = new VoiceClosing(false, 500);
        $this->postJson("/api/v1/ai/sessions/{$session->public_id}/complete")->assertOk()->assertJsonPath('data.billed_seconds', 20);
        $this->assertTrue($session->refresh()->needs_review);
        $this->assertSame(91, $this->used());
    }

    public function test_a_failed_connection_is_free_but_cannot_be_abused(): void
    {
        $fail = function (int $seconds, array $messages = []): AiSession {
            $session = $this->start();
            $this->travel($seconds)->seconds();
            $this->postJson("/api/v1/ai/sessions/{$session->public_id}/complete", ['connection_failed' => true, 'messages' => $messages])->assertOk();
            $this->travel(2)->minutes();

            return $session->refresh();
        };

        $this->assertSame('failed', $fail(20)->status->value);
        $this->assertSame(0, $this->used());
        // Tutor sudah bicara, atau waktunya terlalu lama: ini percakapan sungguhan.
        $fail(20, [$this->speech()[0]]);
        $this->assertSame(20, $this->used());
        $fail(41);
        $this->assertSame(61, $this->used());

        $fail(5);
        $fail(5);
        $this->assertSame(61, $this->used());
        $fail(10);
        $this->assertSame(71, $this->used());
    }

    public function test_completing_twice_is_harmless(): void
    {
        $session = $this->start();
        $this->travel(15)->seconds();
        $url = "/api/v1/ai/sessions/{$session->public_id}/complete";
        $this->postJson($url)->assertOk()->assertJsonPath('data.billed_seconds', 15);
        $this->travel(15)->seconds();
        $this->postJson($url)->assertOk()->assertJsonPath('data.billed_seconds', 15);
        $this->assertSame(15, $this->used());
        $this->assertCount(1, $this->voice->closed);
    }

    public function test_stuck_sessions_are_repaired(): void
    {
        $ending = $this->start();
        AiSession::whereKey($ending->id)->update(['status' => 'ending', 'end_reason' => 'user', 'ended_at' => now()->addSeconds(25)]);
        $this->travel(3)->minutes();
        ConversationServiceProvider::sweep();
        $this->assertSame(['completed', 25], [$ending->refresh()->status->value, $ending->billed_seconds]);

        $connecting = $this->start();
        AiSession::whereKey($connecting->id)->update(['status' => 'initializing']);
        $this->travel(3)->minutes();
        ConversationServiceProvider::sweep();
        $this->assertSame('failed', $connecting->refresh()->status->value);
        $this->assertSame(25, $this->used());
        $this->assertSame(275, app(AiQuota::class)->summary($this->user)->available());

        $this->create()->assertCreated();
        $this->travel(61)->minutes();
        ConversationServiceProvider::sweep();
        $this->assertSame('canceled', AiSession::latest('id')->firstOrFail()->status->value);
    }

    public function test_short_speech_gets_no_score(): void
    {
        $session = $this->start();
        $this->travel(30)->seconds();
        $this->postJson("/api/v1/ai/sessions/{$session->public_id}/complete", ['messages' => [['sequence' => 1, 'speaker' => 'user', 'content' => 'Hallo!']]])->assertOk();

        $this->getJson("/api/v1/ai/sessions/{$session->public_id}/evaluation")->assertOk()
            ->assertJsonPath('data.status', 'not_enough_speech')->assertJsonPath('data.scores.0.score', null);
        $this->assertNull($this->text->task);
        $this->assertDatabaseMissing('learning_activities', ['type' => 'conversation_completed']);
    }

    public function test_a_failed_evaluation_can_be_repeated(): void
    {
        Queue::fake([EvaluateConversation::class]);
        $session = $this->start();
        $this->travel(60)->seconds();
        $this->postJson("/api/v1/ai/sessions/{$session->public_id}/complete", ['messages' => $this->speech()])->assertOk();
        $url = "/api/v1/ai/sessions/{$session->public_id}/evaluation";
        $this->getJson($url)->assertAccepted()->assertJsonPath('data.status', 'pending');
        $this->postJson($url)->assertConflict();

        (new EvaluateConversation($session->id))->failed(new \RuntimeException('HTTP 500'));
        $this->getJson($url)->assertOk()->assertJsonPath('data.status', 'failed')->assertDontSee('HTTP 500');
        $this->postJson($url)->assertAccepted()->assertJsonPath('data.status', 'pending');
        Queue::assertPushedTimes(EvaluateConversation::class, 2);

        $this->app->call([new EvaluateConversation($session->id), 'handle']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.status', 'completed');
        $this->assertStringContainsString('Indonesian', (string) $this->text->task?->instructions);
    }

    public function test_the_transcript_is_only_kept_with_permission(): void
    {
        app(VoiceConsent::class)->save($this->user, voice: true, transcript: false);
        $session = $this->start();
        $this->travel(60)->seconds();
        $this->postJson("/api/v1/ai/sessions/{$session->public_id}/complete", ['messages' => $this->speech()])->assertOk();

        $this->assertDatabaseCount('ai_messages', 0);
        $this->getJson("/api/v1/ai/sessions/{$session->public_id}")->assertOk()
            ->assertJsonPath('data.transcript_deleted', true)->assertJsonPath('data.evaluation.status', 'completed');
    }

    public function test_deleting_and_expiry_remove_the_words_but_keep_the_ledger(): void
    {
        $session = $this->start();
        $this->deleteJson("/api/v1/ai/sessions/{$session->public_id}")->assertConflict();
        $this->travel(60)->seconds();
        $this->postJson("/api/v1/ai/sessions/{$session->public_id}/complete", ['messages' => $this->speech()])->assertOk();
        $this->deleteJson("/api/v1/ai/sessions/{$session->public_id}")->assertNoContent();
        $this->getJson("/api/v1/ai/sessions/{$session->public_id}")->assertNotFound();
        $this->assertDatabaseCount('ai_messages', 0);
        $this->assertDatabaseCount('ai_evaluations', 0);
        $this->assertSame(60, $this->used());

        $old = $this->start();
        $this->travel(60)->seconds();
        $this->postJson("/api/v1/ai/sessions/{$old->public_id}/complete", ['messages' => $this->speech()])->assertOk();
        app(TranscriptEraser::class)->eraseExpired();
        $this->assertSame(3, AiMessage::count());
        $this->travel(13)->months();
        app(TranscriptEraser::class)->eraseExpired();
        $this->assertSame(0, AiMessage::count());
        $this->assertDatabaseCount('ai_evaluations', 0);
    }

    public function test_deleting_the_account_erases_every_conversation(): void
    {
        $session = $this->start();
        $this->travel(60)->seconds();
        $this->postJson("/api/v1/ai/sessions/{$session->public_id}/complete", ['messages' => $this->speech()])->assertOk();
        $this->user->delete();
        $this->travel(31)->days();
        app(PurgeDeletedAccounts::class)->handle();

        $this->assertDatabaseCount('ai_messages', 0);
        $this->assertDatabaseCount('ai_evaluations', 0);
    }

    private function talk(): AiSession
    {
        $session = $this->start();
        $this->travel(40)->seconds();
        $this->postJson("/api/v1/ai/sessions/{$session->public_id}/complete", ['messages' => $this->speech()])->assertOk();
        $this->app->forgetScopedInstances();

        return $session->refresh();
    }

    private function subscribe(string $plan): void
    {
        app(PlanPurchases::class)->start($this->user->id, SubscriptionPlan::current($plan)->id);
        $this->app->forgetScopedInstances();
    }

    public function test_the_free_plan_opens_the_three_latest_conversations(): void
    {
        $sessions = array_map(fn () => $this->talk(), range(1, 4));
        $old = "/api/v1/ai/sessions/{$sessions[0]->public_id}";

        $this->assertSame([false, false, false, true], $this->getJson('/api/v1/ai/sessions')->assertOk()->json('data.*.is_locked'));
        $this->getJson($old)->assertOk()->assertJsonPath('data.is_locked', true)
            ->assertJsonCount(0, 'data.messages')->assertJsonPath('data.evaluation', null);
        $this->getJson("$old/evaluation")->assertForbidden()->assertJsonPath('error.code', 'entitlement_required');
        $this->assertStringNotContainsString('Bandung', (string) $this->getJson($old)->getContent());

        // Isinya disembunyikan, bukan dihapus.
        $this->subscribe('basic');
        $this->getJson($old)->assertOk()->assertJsonPath('data.is_locked', false)->assertJsonCount(3, 'data.messages');
    }

    public function test_a_locked_conversation_can_still_be_deleted(): void
    {
        $sessions = array_map(fn () => $this->talk(), range(1, 4));
        $this->deleteJson("/api/v1/ai/sessions/{$sessions[0]->public_id}")->assertNoContent();
        $this->assertSame([false, false, false], $this->getJson('/api/v1/ai/sessions')->json('data.*.is_locked'));
    }

    public function test_detailed_feedback_follows_the_plan(): void
    {
        $quote = fn (string $text) => ['quote' => $text, 'correction' => '-', 'explanation' => '-'];
        $this->app->instance(TextGenerator::class, new FakeText([
            ...self::evaluation(), 'mistakes' => array_map($quote, ['Ich heiße', 'Budi', 'komme', 'aus Indonesien', 'geboren']),
        ]));
        $feedback = fn (AiSession $session) => $this->getJson("/api/v1/ai/sessions/{$session->public_id}/evaluation")->assertOk();

        $free = $this->talk();
        $feedback($free)->assertJsonPath('data.is_detailed', false)->assertJsonCount(3, 'data.mistakes')->assertJsonPath('data.hidden_mistakes', 2)
            ->assertJsonPath('data.summary', 'Kamu bisa memperkenalkan diri.')->assertJsonPath('data.suggestions', [])
            ->assertJsonPath('data.vocabulary_items', [])->assertJsonPath('data.grammar_topics', []);

        // Basic: dua evaluasi lengkap sebulan. Menghapus percakapan tidak mengembalikan jatahnya.
        $this->subscribe('basic');
        $first = $this->talk();
        $feedback($first)->assertJsonPath('data.is_detailed', true)->assertJsonCount(5, 'data.mistakes')->assertJsonPath('data.scores.0.note', 'Bagus.');
        $this->deleteJson("/api/v1/ai/sessions/{$first->public_id}")->assertNoContent();
        $feedback($this->talk())->assertJsonPath('data.is_detailed', true);
        $feedback($basic = $this->talk())->assertJsonPath('data.is_detailed', false);
        $feedback($free)->assertJsonPath('data.is_detailed', false);

        $this->travel(1)->months();
        $this->subscribe('basic');
        $feedback($this->talk())->assertJsonPath('data.is_detailed', true);

        $this->subscribe('pro');
        $feedback($basic)->assertJsonPath('data.is_detailed', true)->assertJsonCount(5, 'data.mistakes');
    }

    public function test_the_web_pages_follow_the_conversation(): void
    {
        $this->actingAs($this->user, 'web');
        $this->get('/learn/conversation')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('learn/conversation/index')->has('tutors', 3)->where('quota.running_session_id', null)->where('quota.available_seconds', 300));
        $this->post('/learn/conversation', ['tutor_id' => AiTutor::firstOrFail()->public_id, 'level' => 'A1', 'mode' => 'free'])->assertRedirect();
        $id = AiSession::firstOrFail()->public_id;
        $this->get("/learn/conversation/$id")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('learn/conversation/live')->where('session.status', 'created')->where('session.protocol', 'openai')->missing('session.prompt_snapshot'));

        $this->postJson("/learn/conversation/$id/initialize", ['sdp_offer' => "v=0\r\n"])->assertOk();
        $this->get('/learn/conversation')->assertInertia(fn (AssertableInertia $page) => $page->where('quota.running_session_id', $id));
        $this->travel(60)->seconds();
        $this->postJson("/learn/conversation/$id/complete", ['messages' => $this->speech()])->assertOk();
        $this->get("/learn/conversation/$id")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('learn/conversation/result')->where('session.evaluation.status', 'completed')->has('session.messages', 3));
        $this->get('/learn/conversation/history')->assertInertia(fn (AssertableInertia $page) => $page->has('sessions.data', 1));
        $this->delete("/learn/conversation/$id")->assertRedirect('/learn/conversation/history');
        $this->get("/learn/conversation/$id")->assertNotFound();
        $this->post('/learn/conversation', ['tutor_id' => 'x', 'level' => 'A1', 'mode' => 'free'])->assertSessionHasErrors('tutor_id');
    }

    public function test_conversations_are_private(): void
    {
        $session = $this->start();
        Sanctum::actingAs($this->student());
        $url = "/api/v1/ai/sessions/{$session->public_id}";

        foreach ([['getJson', $url], ['deleteJson', $url], ['getJson', "$url/evaluation"], ['postJson', "$url/complete"]] as [$method, $path]) {
            $this->{$method}($path)->assertNotFound();
        }

        $this->putJson("$url/transcript", ['messages' => []])->assertNotFound();
        $this->postJson("$url/initialize", ['sdp_offer' => 'v=0'])->assertNotFound();
        $this->assertSame('active', $session->refresh()->status->value);
    }
}
