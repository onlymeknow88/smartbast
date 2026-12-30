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
        Schema::table('worksheet_projects', function (Blueprint $table) {
            $table->string('Group',255)->after('project_id')->nullable();

            $table->string('CostComponent',255)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worksheet_projects', function (Blueprint $table) {
            $table->dropColumn('Group');

            $table->string('CostComponent', 255)->nullable(false)->change();
        });
    }
};
