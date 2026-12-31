<?php

namespace App\Modules\Conversation\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Conversation\Actions\CreateConversation;
use App\Modules\Conversation\Actions\DeleteConversation;
use App\Modules\Conversation\Actions\RetryEvaluation;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Modules\Conversation\Http\Controllers\Api\ConversationController as ConversationApi;
use App\Modules\Conversation\Http\Requests\CreateSessionRequest;
use App\Modules\Conversation\Http\Resources\ScenarioResource;
use App\Modules\Conversation\Http\Resources\SessionDetailResource;
use App\Modules\Conversation\Http\Resources\SessionResource;
use App\Modules\Conversation\Http\Resources\TutorResource;
use App\Modules\Conversation\Models\AiScenario;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Models\AiTutor;
use App\Modules\Conversation\Services\VoiceConsent;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Support\Props;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConversationPageController extends Controller
{
    public function index(Request $request, ConversationApi $api, VoiceConsent $consent, LearningGateway $learning): Response
    {
        $user = $this->user($request);

        return Inertia::render('learn/conversation/index', [
            'tutors' => Props::of(TutorResource::collection(AiTutor::query()->active()->with('avatar')->get())),
            'scenarios' => Props::of(ScenarioResource::collection(AiScenario::query()->active()->get())),
            'levels' => array_values($learning->levels()),
            'currentLevel' => $learning->currentLevel($user),
            'quota' => $api->quota($request)->getData(true)['data'],
            'consent' => $consent->of($user),
            'recent' => Props::of(SessionResource::collection($this->finished($user)->limit(3)->get())),
        ]);
    }

    public function store(CreateSessionRequest $request, CreateConversation $action): RedirectResponse
    {
        return redirect()->route('learn.conversation.show', $action->handle(
            $this->user($request), $request->tutor(), $request->string('level')->toString(), $request->mode(), $request->scenario(),
        ));
    }

    public function show(Request $request, AiSession $session, ConversationApi $api): Response|RedirectResponse
    {
        $this->authorizeOwner($request, $session);

        if (in_array($session->status, [SessionStatus::Canceled, SessionStatus::Failed], true)) {
            return redirect()->route('learn.conversation.index');
        }

        return Inertia::render($session->status === SessionStatus::Completed ? 'learn/conversation/result' : 'learn/conversation/live', [
            'session' => Props::of(new SessionDetailResource($session)),
            'quota' => $api->quota($request)->getData(true)['data'],
        ]);
    }

    public function history(Request $request): Response
    {
        $page = $this->finished($this->user($request))->paginate(20);

        return Inertia::render('learn/conversation/history', [
            'sessions' => $page->through(fn (AiSession $session) => Props::of(new SessionResource($session))),
            'retentionMonths' => config()->integer('ai.conversation.transcript_months'),
        ]);
    }

    public function destroy(Request $request, AiSession $session, DeleteConversation $action): RedirectResponse
    {
        $this->authorizeOwner($request, $session);
        $action->handle($session);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('The conversation was deleted.')]);

        return redirect()->route('learn.conversation.history');
    }

    public function retryEvaluation(Request $request, AiSession $session, RetryEvaluation $action): RedirectResponse
    {
        $this->authorizeOwner($request, $session);
        $action->handle($session);

        return back();
    }

    /** @return Builder<AiSession> */
    private function finished(User $user): Builder
    {
        return AiSession::with(['tutor.avatar', 'scenario', 'evaluation', 'user'])
            ->where('user_id', $user->id)->where('status', SessionStatus::Completed)->latest('id');
    }

    private function authorizeOwner(Request $request, AiSession $session): void
    {
        abort_unless($session->user_id === $this->user($request)->id, 404);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
