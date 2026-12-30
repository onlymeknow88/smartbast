<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Perbaiki tabel hasil import yang kehilangan AUTO_INCREMENT di kolom id.
        // Error asal: SQLSTATE[HY000]: General error: 1364 Field 'id' doesn't have a default value
        $col = DB::selectOne(
            "SELECT COLUMN_TYPE, EXTRA FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'login_logs'
               AND COLUMN_NAME = 'id' LIMIT 1"
        );
        if ($col === null) {
            return;
        }
        if (str_contains((string) $col->EXTRA, 'auto_increment')) {
            return; // sudah sehat (kemungkinan diperbaiki migrasi self-healing sebelumnya)
        }

        $pkOnId = DB::selectOne(
            "SELECT 1 AS ok FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'login_logs'
               AND INDEX_NAME = 'PRIMARY'
               AND COLUMN_NAME = 'id' LIMIT 1"
        );

        if ($pkOnId !== null) {
            // PRIMARY KEY sudah ada — cukup kembalikan AUTO_INCREMENT (hindari error 1068).
            DB::statement('ALTER TABLE `login_logs` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
            return;
        }

        $pkAny = DB::selectOne(
            "SELECT 1 AS ok FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'login_logs'
               AND INDEX_NAME = 'PRIMARY' LIMIT 1"
        );

        if ($pkAny === null) {
            DB::statement('ALTER TABLE `login_logs` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
        }
    }

    public function down(): void
    {
        // Tidak ada rollback destruktif; biarkan AUTO_INCREMENT tetap.
    }
};
