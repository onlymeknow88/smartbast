<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aktifkan kembali menu procurement (req 4).
 *
 * Menu ini sebelumnya dinonaktifkan oleh migration 2026_10_05_000001 karena
 * modul Procurement dihapus. Sekarang validasi procurement dibangun ulang dengan
 *basis: PROJECT yang disubmit role demo.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menus')
            ->where('name', 'procurement.validation')
            ->update([
                'title' => 'Validasi Procurement Project',
                'url' => '/procurement/project-monitoring',
                'icon' => 'IconClipboardCheck',
                'type' => 'demo',
                'group_label' => 'Demo Group',
                'is_active' => true,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('menus')
            ->where('name', 'procurement.validation')
            ->update(['is_active' => false, 'updated_at' => now()]);
    }
};
