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
        Schema::create('berita_acara_summaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('berita_acara_id')->unique();
            $table->decimal('total_nilai', 20, 2)->default(0);
            $table->decimal('nilai_retensi', 20, 2)->default(0);
            $table->decimal('total_nilai_pekerjaan', 20, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('berita_acara_summaries');
    }
};
