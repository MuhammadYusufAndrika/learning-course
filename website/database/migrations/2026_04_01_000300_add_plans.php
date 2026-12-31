<?php

use App\Modules\Subscription\Actions\SyncPlans;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Tanpa paket Free beserta fiturnya, hak pengguna tidak bisa ditentukan.
    public function up(): void
    {
        app(SyncPlans::class)->handle();
    }

    public function down(): void {}
};
