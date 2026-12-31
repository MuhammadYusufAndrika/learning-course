<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_sessions', function (Blueprint $table) {
            // Disimpan di sini, bukan di evaluasinya, supaya jatah bulanan tidak kembali saat percakapannya dihapus.
            $table->boolean('is_evaluation_detailed')->nullable()->after('keep_transcript');
        });
    }

    public function down(): void
    {
        Schema::table('ai_sessions', function (Blueprint $table) {
            $table->dropColumn('is_evaluation_detailed');
        });
    }
};
