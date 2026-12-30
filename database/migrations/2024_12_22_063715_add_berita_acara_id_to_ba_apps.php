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
        Schema::table('ba_apps', function (Blueprint $table) {
            $table->bigInteger('berita_acara_id')->nullable();


        });

        Schema::table('projects', function (Blueprint $table) {
           $table->dropColumn('PONum');


        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ba_apps', function (Blueprint $table) {
            $table->dropColumn('berita_acara_id');
        });
    }
};
