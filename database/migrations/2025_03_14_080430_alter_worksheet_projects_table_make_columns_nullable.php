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
            // Make the 'Unit' column nullable
            $table->string('Unit', 255)->nullable()->change();

            // Make the 'UnitPriceRP' column nullable
            $table->decimal('UnitPriceRP', 18, 2)->nullable()->change();
            // Make the 'Target' column nullable
            $table->decimal('Target', 10, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worksheet_projects', function (Blueprint $table) {
            // Revert the 'Unit' column back to non-nullable
            $table->string('Unit', 255)->nullable(false)->change();

            // Revert the 'UnitPriceRP' column back to non-nullable
            $table->decimal('UnitPriceRP', 18, 2)->nullable(false)->change();
            // Revert the 'Target' column back to non-nullable
            $table->decimal('Target', 10, 2)->nullable(false)->change();
        });
    }
};
