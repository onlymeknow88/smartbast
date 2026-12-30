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
            $table->string('project_filter', 100)->nullable()->after('Approval')
                ->comment('NULL = berlaku untuk semua project. Diisi = hanya untuk project yang ProjectName mengandung string ini (case-insensitive). Contoh: 2nd CHPP');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('master_matrix_approvals', function (Blueprint $table) {
            $table->dropColumn('project_filter');
        });
    }
};
