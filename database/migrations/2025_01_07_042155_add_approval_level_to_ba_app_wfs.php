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
        Schema::table('ba_app_wfs', function (Blueprint $table) {
            $table->string('ApprovalLevel',30)->after('Approver')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ba_app_wfs', function (Blueprint $table) {
            $table->dropColumn('ApprovalLevel');
        });
    }
};
