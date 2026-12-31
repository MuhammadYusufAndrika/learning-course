<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_xp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // Jumlah dari `xp_transactions`, disimpan supaya tidak dijumlahkan ulang di tiap halaman.
            $table->unsignedInteger('total_xp')->default(0);
            $table->timestamps();
        });

        Schema::create('xp_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('amount');
            $table->string('reason', 30);
            $table->string('source_type', 30);
            $table->unsignedBigInteger('source_id');
            $table->timestamp('created_at');
            // Materi yang sama hanya memberi XP sekali.
            $table->unique(['user_id', 'reason', 'source_type', 'source_id'], 'xp_transactions_once');
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            // Terisi untuk bawaan aplikasi, kosong untuk yang dibuat admin.
            $table->string('code', 50)->nullable()->unique();
            $table->string('name', 100);
            $table->string('description', 300);
            $table->string('icon', 30);
            $table->string('metric', 40);
            $table->unsignedInteger('target')->nullable();
            $table->string('level', 10)->nullable();
            $table->unsignedSmallInteger('xp_reward')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('user_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('achievement_id')->constrained()->restrictOnDelete();
            $table->timestamp('earned_at');
            $table->unique(['user_id', 'achievement_id']);
        });

        Schema::create('learning_streaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('started_on');
            $table->date('last_active_on');
            $table->unsignedInteger('length');
            $table->timestamps();
            $table->unique(['user_id', 'started_on']);
        });

        // Laporan menghitung siswa aktif dari semua pengguna sekaligus.
        Schema::table('learning_activities', fn (Blueprint $table) => $table->index(['occurred_at', 'user_id']));
    }

    public function down(): void
    {
        Schema::table('learning_activities', fn (Blueprint $table) => $table->dropIndex(['occurred_at', 'user_id']));

        foreach (['learning_streaks', 'user_achievements', 'achievements', 'xp_transactions', 'user_xp'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
