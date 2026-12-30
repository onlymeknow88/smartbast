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
            $table->string('PONum', 50)->after('berita_acara_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worksheet_bas', function (Blueprint $table) {
            $table->dropColumn('PONum');
        });
    }
};
