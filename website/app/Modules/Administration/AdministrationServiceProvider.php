<?php

namespace App\Modules\Administration;

use App\Models\User;
use App\Modules\Administration\Console\CreateAdmin;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Identity\Enums\PermissionCode;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AdministrationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([CreateAdmin::class]);
        }

        Event::listen(function (Login $event): void {
            if ($event->user instanceof User && $event->user->hasPermission(PermissionCode::AdminAccess)) {
                app(AuditLogger::class)->record('admin.login', $event->user, actor: $event->user);
            }
        });
    }
}
