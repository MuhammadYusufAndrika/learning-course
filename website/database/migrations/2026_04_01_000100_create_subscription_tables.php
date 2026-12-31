<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            // Urutan tampil dan naik-turun paket mengikuti harga.
            $table->dropColumn('sort_order');
        });

        Schema::create('subscription_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->string('feature_code', 100);
            // Null berarti tanpa batas.
            $table->json('value')->nullable();
            $table->unique(['subscription_plan_id', 'feature_code']);
        });

        Schema::table('user_entitlements', function (Blueprint $table) {
            $table->json('value')->nullable()->change();
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->string('source', 20)->default('web');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
            // Unik hanya selama berjalan, jadi database sendiri menolak dua langganan aktif untuk satu pengguna.
            $table->unsignedBigInteger('running_user_id')->nullable()
                ->virtualAs("IF(status IN ('active', 'past_due', 'suspended'), user_id, NULL)")->unique();
            $table->index(['user_id', 'ends_at']);
            $table->index(['status', 'ends_at']);
        });

        Schema::create('subscription_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->json('data')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subscription_id', 'type']);
        });

        Schema::table('ai_quota_periods', function (Blueprint $table) {
            $table->foreignId('subscription_id')->nullable()->unique()->after('subscription_plan_id')
                ->constrained()->restrictOnDelete();
            // Kuota ganda dicegah oleh `subscription_id` dan kunci ledger. Kuota Free dan paket boleh mulai bersamaan.
            $table->dropUnique(['user_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::table('ai_quota_periods', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_id');
            $table->unique(['user_id', 'starts_at']);
        });
        Schema::dropIfExists('subscription_events');
        Schema::dropIfExists('subscriptions');
        Schema::table('user_entitlements', fn (Blueprint $table) => $table->dropIndex(['source_type', 'source_id']));
        Schema::dropIfExists('subscription_features');
        Schema::table('subscription_plans', fn (Blueprint $table) => $table->unsignedInteger('sort_order')->default(0));
    }
};
