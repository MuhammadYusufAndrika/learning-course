<?php

namespace App\Modules\Notification\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Notification\Enums\NotificationType;
use App\Modules\Notification\Http\Controllers\Api\NotificationController;
use App\Modules\Notification\Http\Resources\NotificationResource;
use App\Modules\Notification\Models\UserNotification;
use App\Modules\Notification\Services\Notifier;
use App\Support\Props;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InboxController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('notifications', [
            'notifications' => UserNotification::query()->inboxOf($this->user($request))->paginate(20)
                ->through(fn (UserNotification $row) => Props::of(new NotificationResource($row))),
        ]);
    }

    /** Menandai satu pemberitahuan sudah dibaca, lalu membuka halamannya. */
    public function open(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $this->user($request)->id, 404);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return redirect()->to(url($notification->notification->path()));
    }

    public function read(Request $request, NotificationController $api): RedirectResponse
    {
        $api->read($request);

        return back();
    }

    public function edit(Request $request, Notifier $notifier): Response
    {
        $preferences = $notifier->preferences($this->user($request));

        return Inertia::render('settings/notifications', [
            'preferences' => array_map(fn (NotificationType $type) => [
                'type' => $type->value,
                'label' => $type->label(),
                'email' => $preferences['email'][$type->value] ?? null,
                'push' => $preferences['push'][$type->value] ?? null,
            ], NotificationType::optional()),
        ]);
    }

    public function update(Request $request, NotificationController $api): RedirectResponse
    {
        $api->updatePreferences($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
