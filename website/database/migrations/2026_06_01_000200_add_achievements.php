<?php

use App\Modules\Analytics\Actions\AddAchievements;
use App\Modules\Analytics\Actions\SyncRewards;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Kegiatan yang sudah tercatat sejak Fase 2 ikut mendapat XP dan achievement.
    public function up(): void
    {
        app(AddAchievements::class)->handle();
        app(SyncRewards::class)->everyone();
    }

    public function down(): void {}
};
