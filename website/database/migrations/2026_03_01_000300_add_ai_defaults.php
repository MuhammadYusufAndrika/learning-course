<?php

use App\Modules\Ai\Actions\SyncAiDefaults;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Penyedia dan prompt awal adalah syarat fitur berjalan, jadi dibuat bersama skema.
    public function up(): void
    {
        app(SyncAiDefaults::class)->handle();
    }

    public function down(): void {}
};
