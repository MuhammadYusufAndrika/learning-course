<?php

namespace App\Modules\Notification;

use App\Modules\Identity\Events\AccountPurged;
use App\Modules\Notification\Contracts\Inbox;
use App\Modules\Notification\Contracts\PushSender;
use App\Modules\Notification\Listeners\SendNotifications;
use App\Modules\Notification\Services\FcmSender;
use App\Modules\Notification\Services\Notifier;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class NotificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Inbox::class, Notifier::class);
        $this->app->bind(PushSender::class, FcmSender::class);
    }

    public function boot(): void
    {
        Event::subscribe(SendNotifications::class);
        Event::listen(fn (AccountPurged $event) => app(Notifier::class)->eraseUser($event->userId));
    }
}
