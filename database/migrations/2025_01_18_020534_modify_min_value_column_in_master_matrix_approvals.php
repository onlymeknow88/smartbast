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
        Schema::table('master_matrix_approvals', function (Blueprint $table) {
            $table->decimal('MinValue', 12, 2)->change();
            $table->decimal('UptoValue', 12, 2)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('master_matrix_approvals', function (Blueprint $table) {
            $table->bigInteger('MinValue')->change();
            $table->bigInteger('UptoValue')->change();
        });
    }
};
