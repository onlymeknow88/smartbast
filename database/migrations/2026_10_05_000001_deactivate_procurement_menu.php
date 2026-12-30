<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menonaktifkan menu & role procurement tanpa menghapus data.
 *
 * Modul Procurement (validasi via link email) sudah dihapus dari codebase.
 * Kolom procurement_* di ba_apps, row menus, dan row roles SENGAJA TIDAK dihapus
 * agar data historis tetap utuh dan fitur bisa diaktifkan kembali nanti.
 *
 * Yang dilakukan hanya: set is_active = false pada menu procurement.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menus')
            ->where('name', 'procurement.validation')
            ->update(['is_active' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('menus')
            ->where('name', 'procurement.validation')
            ->update(['is_active' => true, 'updated_at' => now()]);
    }
};
