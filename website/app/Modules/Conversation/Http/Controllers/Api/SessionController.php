<?php

namespace App\Modules\Conversation\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Conversation\Actions\ConnectConversation;
use App\Modules\Conversation\Actions\CreateConversation;
use App\Modules\Conversation\Actions\DeleteConversation;
use App\Modules\Conversation\Actions\EndConversation;
use App\Modules\Conversation\Actions\RecordTranscript;
use App\Modules\Conversation\Actions\RetryEvaluation;
use App\Modules\Conversation\Enums\EndReason;
use App\Modules\Conversation\Enums\EvaluationStatus;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Modules\Conversation\Http\Requests\CompleteSessionRequest;
use App\Modules\Conversation\Http\Requests\CreateSessionRequest;
use App\Modules\Conversation\Http\Requests\TranscriptRequest;
use App\Modules\Conversation\Http\Resources\EvaluationResource;
use App\Modules\Conversation\Http\Resources\SessionDetailResource;
use App\Modules\Conversation\Http\Resources\SessionResource;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Services\ConversationAccess;
use App\Support\Api\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Dipakai mobile lewat token dan web lewat session. */
class SessionController extends Controller
{
    /** Riwayat percakapan, dari yang terbaru. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return SessionResource::collection(
            AiSession::with(['tutor.avatar', 'scenario', 'evaluation', 'user'])->where('user_id', $request->user()?->getAuthIdentifier())
                ->where('status', SessionStatus::Completed)->latest('id')->cursorPaginate(20),
        );
    }

    /** Menyimpan pilihan. Belum memotong kuota. */
    public function store(CreateSessionRequest $request, CreateConversation $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return (new SessionDetailResource($action->handle(
            $user, $request->tutor(), $request->string('level')->toString(), $request->mode(), $request->scenario(),
        )))->response()->setStatusCode(201);
    }

    /** Pengaturan, transcript, dan evaluasi satu percakapan. */
    public function show(Request $request, AiSession $session): SessionDetailResource
    {
        $this->authorizeOwner($request, $session);

        return new SessionDetailResource($session);
    }

    /**
     * Menahan kuota dan menyambungkan suara. Kirim SDP offer dari WebRTC, lalu pasang `sdp_answer`
     * sebagai remote description. Tidak ada API key atau token yang dikirim ke klien.
     */
    public function initialize(Request $request, AiSession $session, ConnectConversation $action): JsonResponse
    {
        $user = $this->authorizeOwner($request, $session);
        $data = $request->validate(['sdp_offer' => ['required', 'string', 'starts_with:v=0', 'max:60000']]);
        // Laravel memangkas ujung teks, sedangkan SDP tanpa baris baru di akhir ditolak WebRTC.
        $answer = $action->handle($user, $session, rtrim($data['sdp_offer'])."\r\n");

        return response()->json(['data' => [
            'sdp_answer' => $answer,
            'max_seconds' => (int) $session->reserved_seconds,
            /** @var string */
            'deadline_at' => $session->deadline_at?->toIso8601ZuluString(),
        ]]);
    }

    /** Transcript sejauh ini dan tanda hidup. Panggil tiap 10 detik, juga jika `messages` kosong. */
    public function transcript(TranscriptRequest $request, AiSession $session, RecordTranscript $action): JsonResponse
    {
        $this->authorizeOwner($request, $session);
        $session = $action->handle($session, $request->messageList());

        return response()->json(['data' => [
            /** Jika bukan `active`, server sudah mengakhiri percakapan. */
            'status' => $session->status->value,
            'deadline_at' => $session->deadline_at?->toIso8601ZuluString(),
        ]]);
    }

    /** Mengakhiri percakapan. Durasi ditentukan server; durasi dari klien tidak dipakai. */
    public function complete(CompleteSessionRequest $request, AiSession $session, EndConversation $end, RecordTranscript $transcript): SessionResource
    {
        $this->authorizeOwner($request, $session);

        if ($session->status === SessionStatus::Active) {
            $transcript->store($session, $request->messageList());
        }

        return new SessionResource($end->handle($session, $request->boolean('connection_failed') ? EndReason::ConnectionFailed : EndReason::User));
    }

    /** Hasil evaluasi. Status 202 selama masih diproses. */
    public function evaluation(Request $request, AiSession $session, ConversationAccess $access): JsonResponse
    {
        $this->authorizeOwner($request, $session);
        abort_if($session->evaluation === null, 404);

        if ($access->isLocked($session)) {
            throw new ApiException('entitlement_required', 403, __('Your plan only opens your latest conversations.'));
        }

        return (new EvaluationResource($session->evaluation))->response()
            ->setStatusCode($session->evaluation->status === EvaluationStatus::Pending ? 202 : 200);
    }

    /** Mengulang evaluasi yang gagal. */
    public function retryEvaluation(Request $request, AiSession $session, RetryEvaluation $action): JsonResponse
    {
        $this->authorizeOwner($request, $session);

        return (new EvaluationResource($action->handle($session)))->response()->setStatusCode(202);
    }

    /** Menghapus transcript dan evaluasi untuk selamanya. */
    public function destroy(Request $request, AiSession $session, DeleteConversation $action): Response
    {
        $this->authorizeOwner($request, $session);
        $action->handle($session);

        return response()->noContent();
    }

    private function authorizeOwner(Request $request, AiSession $session): User
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($session->user_id === $user->id, 404);

        return $user;
    }
}
