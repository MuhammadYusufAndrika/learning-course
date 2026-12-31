<?php

use App\Modules\Identity\Actions\SyncRolesAndPermissions;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Role adalah syarat registrasi, jadi dibuat bersama skema, bukan lewat seeder.
    public function up(): void
    {
        app(SyncRolesAndPermissions::class)->handle();
    }

    public function down(): void {}
};
