<?php

namespace App\Modules\Notification\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Notification\Enums\NotificationType;
use App\Modules\Notification\Http\Resources\NotificationResource;
use App\Modules\Notification\Models\UserNotification;
use App\Modules\Notification\Services\Notifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function __construct(private readonly Notifier $notifier) {}

    /** Pemberitahuan milik sendiri, dari yang terbaru. `meta.unread_count` berisi jumlah yang belum dibaca. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->user($request);

        return NotificationResource::collection(UserNotification::query()->inboxOf($user)->cursorPaginate(20))
            ->additional(['meta' => ['unread_count' => $this->notifier->unread($user)]]);
    }

    /** Menandai sudah dibaca. Tanpa `ids`, semuanya ditandai. */
    public function read(Request $request): JsonResponse
    {
        $data = $request->validate(['ids' => ['sometimes', 'array', 'max:100'], 'ids.*' => ['string', 'max:26']]);
        $user = $this->user($request);
        UserNotification::where('user_id', $user->id)->where('channel', 'in_app')->whereNull('read_at')
            ->when(isset($data['ids']), fn ($query) => $query->whereIn('public_id', $data['ids']))
            ->update(['read_at' => now()]);

        return response()->json(['data' => ['unread_count' => $this->notifier->unread($user)]]);
    }

    /** Email dan push yang boleh dimatikan. Yang menyangkut pembayaran selalu dikirim. */
    public function preferences(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->notifier->preferences($this->user($request))]);
    }

    /** Kirim `email`, `push`, atau keduanya untuk satu jenis. */
    public function updatePreferences(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(NotificationType::class)->only(NotificationType::optional())],
            'email' => ['required_without:push', 'boolean'],
            'push' => ['required_without:email', 'boolean'],
        ]);
        $channels = array_map(fn (mixed $value) => (bool) $value, Arr::only($data, ['email', 'push']));
        $this->notifier->setPreference($this->user($request), NotificationType::from($data['type']), $channels);

        return $this->preferences($request);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
