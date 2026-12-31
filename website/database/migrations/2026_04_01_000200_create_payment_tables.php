<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            // Terisi setelah pembayarannya dipakai untuk satu periode, jadi tidak bisa dipakai dua kali.
            $table->foreignId('subscription_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('plan_code', 50);
            $table->string('plan_name', 100);
            $table->string('provider', 30);
            $table->string('order_id', 50)->unique();
            $table->string('provider_transaction_id', 100)->nullable();
            $table->unsignedInteger('amount');
            $table->unsignedInteger('refunded_amount')->default(0);
            $table->char('currency', 3)->default('IDR');
            $table->string('status', 20);
            $table->string('method', 50)->nullable();
            $table->string('problem', 50)->nullable()->index();
            $table->string('idempotency_key', 100)->nullable();
            $table->string('checkout_url', 500)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'idempotency_key']);
            $table->unique(['provider', 'provider_transaction_id']);
            $table->index(['status', 'created_at']);
            $table->index('paid_at');
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->char('event_key', 64);
            $table->string('order_id', 100)->index();
            $table->string('event', 50);
            $table->json('payload');
            $table->string('status', 20)->default('received');
            $table->unsignedInteger('attempts')->default(0);
            $table->string('error', 500)->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();
            $table->unique(['provider', 'event_key']);
            $table->index(['status', 'received_at']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('payment_transaction_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount');
            $table->string('reason');
            $table->string('status', 20);
            // Dikirim ke gateway, jadi permintaan yang diulang tidak mengembalikan uang dua kali.
            $table->string('refund_key', 100);
            $table->boolean('is_manual')->default(false);
            $table->string('error', 500)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['payment_transaction_id', 'refund_key']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['refunds', 'payment_webhook_events', 'payment_transactions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
