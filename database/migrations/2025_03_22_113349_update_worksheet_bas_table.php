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
            // First, drop the existing Realisation column
            $table->dropColumn('Realisation');
        });

        Schema::table('worksheet_bas', function (Blueprint $table) {
            // Add the Realisation column back with the new length
            $table->decimal('Realisation',10,5)->after('worksheet_project_id');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worksheet_bas', function (Blueprint $table) {
            // Drop the updated Realisation column
            $table->dropColumn('Realisation');
        });

        Schema::table('worksheet_bas', function (Blueprint $table) {
            // Revert the DocNum column back to its original length
            $table->decimal('Realisation',10,2)->after('worksheet_project_id');
        });
    }
};
