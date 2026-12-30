<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan approver manual alur kustom per project (checker2 / depthead2 /
     * divhead2 + nama). Sebelumnya nilai dari form project hanya divalidasi
     * lalu dibuang, sehingga harus diisi ulang setiap pengajuan.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->json('custom_manual')->nullable()->after('project_filter');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('custom_manual');
        });
    }
};
