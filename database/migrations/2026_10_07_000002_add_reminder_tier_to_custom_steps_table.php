<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lacak tier eskalasi reminder per step (0 = belum pernah, 1/2/3 = P1/P2/P3).
     * Mencegah tier yang sama terkirim berulang.
     */
    public function up(): void
    {
        Schema::table('ba_app_custom_steps', function (Blueprint $table) {
            $table->unsignedTinyInteger('reminder_tier')->default(0)->after('reminder_count');
        });
    }

    public function down(): void
    {
        Schema::table('ba_app_custom_steps', function (Blueprint $table) {
            $table->dropColumn('reminder_tier');
        });
    }
};
