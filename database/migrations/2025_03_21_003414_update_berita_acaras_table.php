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
            // First, drop the existing DocNum column
            $table->dropColumn('DocNum');
        });

        Schema::table('berita_acaras', function (Blueprint $table) {
            // Add the DocNum column back with the new length
            $table->string('DocNum', 100)->after('WorkProgressPercent')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('berita_acaras', function (Blueprint $table) {
            // Drop the updated DocNum column
            $table->dropColumn('DocNum');
        });

        Schema::table('berita_acaras', function (Blueprint $table) {
            // Revert the DocNum column back to its original length
            $table->string('DocNum', 30)->after('WorkProgressPercent')->nullable();
        });
    }
};
