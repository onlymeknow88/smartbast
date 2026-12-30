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
            // Rename the 'JobGroup' column to 'CostComponent'
            $table->renameColumn('JobGroup', 'CostComponent');

            // Drop the 'JobDescription' column
            $table->dropColumn('JobDescription');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worksheet_projects', function (Blueprint $table) {
            // Revert the 'CostComponent' column back to 'JobGroup'
            $table->renameColumn('CostComponent', 'JobGroup');

            // Recreate the 'JobDescription' column
            $table->string('JobDescription')->nullable(); // Adjust the column type as needed
        });
    }
};
