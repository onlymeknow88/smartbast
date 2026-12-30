<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('worksheet_bas', function (Blueprint $table) {
            // Flag teknis — untuk identifikasi record carry-over adjusment
            // Tidak ditampilkan di UI
            $table->boolean('is_adjusment')->default(false)->after('Realisation');
            $table->unsignedBigInteger('source_ba_id')->nullable()->after('is_adjusment');
        });
    }

    public function down(): void
    {
        Schema::table('worksheet_bas', function (Blueprint $table) {
            $table->dropColumn(['is_adjusment', 'source_ba_id']);
        });
    }
};
