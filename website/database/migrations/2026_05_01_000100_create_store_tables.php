<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_products', function (Blueprint $table) {
            $table->id();
            // Kode paket, bukan id-nya, karena tiap perubahan harga membuat versi paket yang baru.
            $table->string('plan_code', 50)->index();
            $table->string('store', 20);
            $table->string('product_id', 150);
            $table->string('base_plan_id', 100);
            // Produk lama tetap disimpan supaya langganan yang memakainya masih dikenali.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['store', 'product_id', 'base_plan_id']);
        });

        Schema::create('store_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Periode terakhir yang dibuka oleh pembelian ini.
            $table->foreignId('subscription_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('store_product_id')->constrained()->restrictOnDelete();
            $table->string('store', 20);
            $table->char('purchase_token_hash', 64);
            $table->text('purchase_token');
            $table->string('last_order_id', 100)->nullable();
            $table->string('state', 20);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_renewing')->default(false);
            $table->boolean('is_test')->default(false);
            $table->string('problem', 50)->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('checked_at');
            $table->json('raw');
            $table->timestamps();
            $table->unique(['store', 'purchase_token_hash']);
            $table->index(['state', 'expires_at']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            // Hanya untuk langganan store: paket yang dipakai mulai perpanjangan berikutnya.
            $table->string('next_plan_code', 50)->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('next_plan_code'));
        Schema::dropIfExists('store_transactions');
        Schema::dropIfExists('store_products');
    }
};
