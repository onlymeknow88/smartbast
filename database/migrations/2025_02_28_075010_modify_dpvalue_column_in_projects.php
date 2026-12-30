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
        Schema::table('projects', function (Blueprint $table) {
            $table->decimal('DpValue', 14, 2)->change();
            $table->decimal('ProjectValue', 14, 2)->change();
        });

        Schema::table('project_pos', function (Blueprint $table) {
            $table->decimal('TotalValue', 14, 2)->change();
        });
        Schema::table('worksheet_projects', function (Blueprint $table) {
            $table->decimal('UnitPriceRP', 18, 2)->change();
        });
        Schema::table('worksheet_bas', function (Blueprint $table) {
            $table->decimal('Invoice', 14, 2)->change();
        });
        Schema::table('berita_acaras', function (Blueprint $table) {
            $table->decimal('ProgressValue', 14, 2)->change();
        });
    }
    
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->decimal('DpValue', 12, 2)->change();
            $table->decimal('ProjectValue', 12, 2)->change();
        });

        Schema::table('project_pos', function (Blueprint $table) {
            $table->decimal('TotalValue', 12, 2)->change();
        });

        Schema::table('worksheet_projects', function (Blueprint $table) {
            $table->decimal('UnitPriceRP', 18, 2)->change();
        });
        Schema::table('worksheet_bas', function (Blueprint $table) {
            $table->decimal('Invoice', 12, 2)->change();
        });
        Schema::table('berita_acaras', function (Blueprint $table) {
            $table->decimal('ProgressValue', 12, 2)->change();
        });
    }
};
