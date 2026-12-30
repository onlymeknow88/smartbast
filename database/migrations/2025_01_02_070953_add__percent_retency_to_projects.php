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
            $table->string('DeptId',5)->after('ProjectType');
            $table->enum('WithRetency', ['Y', 'N'])->after('DeptId');
            $table->decimal('PercentRetency',5,2)->after('WithRetency')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'DeptId',
                'WithRetency',
                'PercentRetency',
            ]);
        });
    }
};
