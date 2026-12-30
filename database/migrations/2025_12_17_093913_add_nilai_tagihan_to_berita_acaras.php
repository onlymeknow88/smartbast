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
        Schema::table('berita_acaras', function (Blueprint $table) {
            $table->decimal('NilaiTagihan', 14, 2)->nullable();
            $table->decimal('PotonganUangMuka', 14, 2)->nullable();
            $table->decimal('PotonganRetensi', 5, 2)->nullable();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('berita_acaras', function (Blueprint $table) {
            $table->dropColumn('NilaiTagihan');
            $table->dropColumn('PotonganUangMuka');
            $table->dropColumn('PotonganRetensi');
        });
    }
};
