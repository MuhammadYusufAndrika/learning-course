<?php

namespace App\Modules\Notification\Services;

use App\Models\User;
use App\Modules\Identity\Contracts\Device;
use App\Modules\Identity\Contracts\Devices;
use App\Modules\Notification\Contracts\Inbox;
use App\Modules\Notification\Contracts\PushSender;
use App\Modules\Notification\Enums\NotificationType;
use App\Modules\Notification\Jobs\SendNotificationEmail;
use App\Modules\Notification\Jobs\SendPushNotification;
use App\Modules\Notification\Models\Notification;
use App\Modules\Notification\Models\NotificationPreference;
use App\Modules\Notification\Models\UserNotification;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class Notifier implements Inbox
{
    public function __construct(private readonly Devices $devices, private readonly PushSender $push) {}

    public function unread(User $user): int
    {
        return UserNotification::where('user_id', $user->id)->whereNull('read_at')->where('channel', 'in_app')->count();
    }

    /**
     * Menyimpan pemberitahuan di aplikasi, lalu mengirimnya lewat email dan push jika jenisnya memakainya dan tidak dimatikan.
     *
     * @param  callable(): array{title: string, body: string}  $text  dipanggil dalam bahasa penerima
     * @param  string  $path  halaman yang dibuka, tanpa nama domain
     * @param  bool  $isSeen  penerimanya sedang melihat hal yang sama di layar, jadi cukup dicatat di aplikasi
     */
    public function send(User $user, NotificationType $type, callable $text, string $path, bool $isSeen = false): void
    {
        $wants = $isSeen ? ['email' => false, 'push' => false] : $this->channels($user, $type);
        $devices = $wants['push'] ? $this->devices->of($user->id) : [];

        if (! $type->showsInApp() && ! $wants['email'] && $devices === []) {
            return;
        }

        $locale = App::getLocale();
        App::setLocale($user->preferredLocale());

        try {
            $content = $text();
        } finally {
            App::setLocale($locale);
        }

        [$email, $push] = DB::transaction(function () use ($user, $type, $content, $path, $wants, $devices): array {
            $notification = Notification::create([...$content, 'type' => $type, 'data' => ['path' => $path]]);
            $delivery = ['notification_id' => $notification->id, 'user_id' => $user->id];

            if ($type->showsInApp()) {
                UserNotification::create([...$delivery, 'channel' => 'in_app', 'status' => 'sent', 'sent_at' => now()]);
            }

            return [
                $wants['email'] ? UserNotification::create([...$delivery, 'channel' => 'email', 'status' => 'pending']) : null,
                $devices === [] ? null : UserNotification::create([...$delivery, 'channel' => 'push', 'status' => 'pending']),
            ];
        });

        if ($email !== null) {
            SendNotificationEmail::dispatch($email->id);
        }

        if ($push !== null) {
            array_walk($devices, fn (Device $device) => SendPushNotification::dispatch($push->id, $device->id));
        }
    }

    /**
     * Yang boleh dimatikan pengguna, dan apakah sekarang dikirim.
     *
     * @return array{email: array<string, bool>, push: array<string, bool>}
     */
    public function preferences(User $user): array
    {
        $saved = NotificationPreference::where('user_id', $user->id)->get()->keyBy(fn (NotificationPreference $row) => $row->type->value);
        $result = ['email' => [], 'push' => []];

        foreach (NotificationType::optional() as $type) {
            $row = $saved->get($type->value);

            if ($type->sendsEmail()) {
                $result['email'][$type->value] = $row->email ?? true;
            }

            if ($type->sendsPush()) {
                $result['push'][$type->value] = $row->push ?? true;
            }
        }

        return $result;
    }

    /** @param array{email?: bool, push?: bool} $channels */
    public function setPreference(User $user, NotificationType $type, array $channels): void
    {
        NotificationPreference::updateOrCreate(['user_id' => $user->id, 'type' => $type], $channels);
    }

    public function eraseUser(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            // Tiap pemberitahuan hanya punya satu penerima. Baris pengirimannya ikut terhapus.
            Notification::whereIn('id', UserNotification::where('user_id', $userId)->select('notification_id'))->delete();
            NotificationPreference::where('user_id', $userId)->delete();
        });
    }

    /** @return array{email: bool, push: bool} */
    private function channels(User $user, NotificationType $type): array
    {
        $preferences = $type->isOptional() ? $this->preferences($user) : null;

        return [
            'email' => $type->sendsEmail() && ($preferences['email'][$type->value] ?? true),
            'push' => $type->sendsPush() && $this->push->isConfigured() && ($preferences['push'][$type->value] ?? true),
        ];
    }
}
