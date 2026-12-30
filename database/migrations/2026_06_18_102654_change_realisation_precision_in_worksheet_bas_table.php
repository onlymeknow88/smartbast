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
            $table->decimal('Realisation', 16, 8)->change();
        });
    }

    public function down(): void
    {
        Schema::table('worksheet_bas', function (Blueprint $table) {
            $table->decimal('Realisation', 10, 5)->change();
        });
    }
};
