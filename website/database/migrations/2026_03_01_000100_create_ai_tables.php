<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('kind', 20);
            $table->string('name', 100);
            $table->string('driver', 30);
            $table->string('model', 100);
            $table->json('settings')->nullable();
            // Sepersejuta mata uang. Harga token dihitung per satu juta token.
            $table->unsignedBigInteger('cost_per_minute_micros')->nullable();
            $table->unsignedBigInteger('input_cost_micros')->nullable();
            $table->unsignedBigInteger('output_cost_micros')->nullable();
            $table->char('cost_currency', 3)->default('USD');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->index(['kind', 'is_active']);
        });

        Schema::create('ai_prompt_versions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50);
            $table->unsignedInteger('version');
            $table->text('content');
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
            $table->unique(['key', 'version']);
            $table->index(['key', 'status']);
        });

        Schema::create('ai_tutors', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name', 100);
            $table->string('gender', 20);
            $table->text('persona');
            $table->text('description');
            // Nama suara berbeda di tiap penyedia, jadi disimpan menurut driver.
            $table->json('voices');
            $table->foreignId('avatar_media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->json('recommended_levels')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ai_scenarios', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('title');
            $table->string('description', 500)->nullable();
            $table->string('mode', 20);
            $table->foreignId('cefr_min_id')->constrained('cefr_levels')->restrictOnDelete();
            $table->foreignId('cefr_max_id')->constrained('cefr_levels')->restrictOnDelete();
            $table->string('user_role', 500)->nullable();
            $table->string('tutor_role', 500)->nullable();
            $table->json('goals')->nullable();
            $table->string('opening_line', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['mode', 'is_active']);
        });

        Schema::create('ai_sessions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('ai_tutor_id')->constrained()->restrictOnDelete();
            $table->foreignId('ai_scenario_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('ai_provider_id')->constrained()->restrictOnDelete();
            $table->foreignId('cefr_level_id')->constrained()->restrictOnDelete();
            $table->string('mode', 20);
            $table->string('status', 20)->default('created');
            $table->string('provider_session_id')->nullable()->unique();
            $table->json('prompt_snapshot')->nullable();
            $table->unsignedInteger('reserved_seconds')->default(0);
            $table->unsignedInteger('provider_seconds')->nullable();
            $table->unsignedInteger('billed_seconds')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('deadline_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason', 40)->nullable();
            $table->string('error', 500)->nullable();
            $table->boolean('needs_review')->default(false)->index();
            $table->boolean('keep_transcript')->default(false);
            $table->timestamp('transcript_deleted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            // Unik hanya selama berjalan, jadi database sendiri menolak dua percakapan bersamaan.
            $table->unsignedBigInteger('running_user_id')->nullable()
                ->virtualAs("IF(status IN ('initializing', 'active', 'ending'), user_id, NULL)")->unique();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'deadline_at']);
        });

        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_session_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('speaker', 10);
            $table->text('content');
            $table->unsignedInteger('start_ms')->default(0);
            $table->unsignedInteger('end_ms')->default(0);
            $table->timestamps();
            $table->unique(['ai_session_id', 'sequence']);
        });

        Schema::create('ai_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            foreach (['grammar', 'vocabulary', 'fluency', 'comprehension', 'response_quality', 'pronunciation'] as $score) {
                $table->unsignedTinyInteger($score)->nullable();
            }
            $table->boolean('pronunciation_available')->default(false);
            $table->json('details')->nullable();
            $table->foreignId('prompt_version_id')->nullable()->constrained('ai_prompt_versions')->nullOnDelete();
            $table->string('model', 100)->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('ai_usage_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('ai_session_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('ai_provider_id')->constrained()->restrictOnDelete();
            $table->string('purpose', 20);
            $table->string('model', 100);
            $table->unsignedInteger('seconds')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedBigInteger('estimated_cost_micros');
            $table->unsignedBigInteger('actual_cost_micros')->nullable();
            $table->char('currency', 3);
            $table->timestamp('occurred_at');
            $table->index(['user_id', 'occurred_at']);
            $table->index(['occurred_at', 'purpose']);
        });
    }

    public function down(): void
    {
        foreach (['ai_usage_records', 'ai_evaluations', 'ai_messages', 'ai_sessions', 'ai_scenarios', 'ai_tutors', 'ai_prompt_versions', 'ai_providers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
