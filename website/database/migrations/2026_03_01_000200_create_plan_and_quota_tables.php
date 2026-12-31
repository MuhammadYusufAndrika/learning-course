<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 50);
            $table->unsignedInteger('version')->default(1);
            $table->string('name', 100);
            $table->unsignedInteger('price')->default(0);
            $table->char('currency', 3)->default('IDR');
            $table->string('billing_interval', 20)->nullable();
            $table->unsignedInteger('ai_quota_seconds')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['code', 'version']);
        });

        Schema::create('ai_quota_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_plan_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('granted_seconds')->default(0);
            $table->unsignedInteger('reserved_seconds')->default(0);
            $table->unsignedInteger('used_seconds')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['user_id', 'starts_at']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('ai_quota_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_quota_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('ai_session_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->integer('seconds');
            $table->unsignedInteger('balance_after');
            $table->string('idempotency_key', 100)->unique();
            $table->string('reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['ai_quota_ledgers', 'ai_quota_periods', 'subscription_plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
