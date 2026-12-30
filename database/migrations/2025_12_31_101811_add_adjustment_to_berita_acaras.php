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
            $table->decimal('adjusment', 15, 2)->default(0)->after('NilaiTagihan');
            $table->enum('adjusmentMode', ['plus', 'minus'])->default('plus')->after('adjusment');
            $table->boolean('isAdjusmentActive')->default(false)->after('adjusmentMode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('berita_acaras', function (Blueprint $table) {
            $table->dropColumn('adjusment');
            $table->dropColumn('adjusmentMode');
            $table->dropColumn('isAdjusmentActive');
        });
    }
};
