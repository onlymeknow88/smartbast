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
            // Cek dulu apakah kolom sudah ada, jika belum baru ditambahkan
            if (!Schema::hasColumn('projects', 'RealisasiSama')) {
                $table->enum('RealisasiSama', ['Y', 'N'])->default('N')->after('PotongProposional')->comment('Y = Skema B (realisasi sama), N = bukan Skema B');
            }

            if (!Schema::hasColumn('projects', 'RealisasiTidakSama')) {
                $table->enum('RealisasiTidakSama', ['Y', 'N'])->default('N')->after('RealisasiSama')->comment('Y = Skema C (realisasi tidak sama, 94.5%), N = bukan Skema C');
            }

            if (!Schema::hasColumn('projects', 'CustomMaxProgress')) {
                $table->decimal('CustomMaxProgress', 5, 2)->nullable()->after('RealisasiTidakSama')->comment('Custom batas progres maksimal (opsional)');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $columns = ['RealisasiSama', 'RealisasiTidakSama', 'CustomMaxProgress'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('projects', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
