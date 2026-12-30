<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Perbaikan massal: DB hasil import kehilangan AUTO_INCREMENT di banyak tabel
 * (gejala: SQLSTATE[HY000] 1364 "Field 'id' doesn't have a default value"
 *  di login_logs, migrations, worksheet_projects, logs, ...).
 *
 * Migrasi ini memindai semua tabel database aktif dan mengembalikan
 * AUTO_INCREMENT pada kolom `id` bertipe INT. Idempoten & aman diulang:
 *  - kolom `id` string/UUID dilewati (tidak diubah jadi INT),
 *  - tabel yang PRIMARY KEY-nya di kolom lain dilewati,
 *  - tiap tabel dibungkus try/catch agar satu gagal tidak menggagalkan lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        $broken = DB::select(
            "SELECT TABLE_NAME, COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND COLUMN_NAME = 'id'
               AND EXTRA NOT LIKE '%auto_increment%'"
        );

        foreach ($broken as $row) {
            $this->repairTable($row->TABLE_NAME, (string) $row->COLUMN_TYPE);
        }
    }

    public function down(): void
    {
        // Tidak ada rollback destruktif.
    }

    private function repairTable(string $table, string $columnType): void
    {
        try {
            $type = strtolower($columnType);
            if (! str_contains($type, 'int')) {
                return; // id string/UUID — jangan diubah jadi INT
            }
            $intType = str_contains($type, 'bigint') ? 'BIGINT UNSIGNED' : 'INT UNSIGNED';

            $pkOnId = DB::selectOne(
                "SELECT 1 AS ok FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND INDEX_NAME = 'PRIMARY'
                   AND COLUMN_NAME = 'id' LIMIT 1",
                [$table]
            );
            if ($pkOnId !== null) {
                // PRIMARY KEY sudah ada — cukup kembalikan AUTO_INCREMENT (hindari 1068).
                DB::statement("ALTER TABLE `{$table}` MODIFY `id` {$intType} NOT NULL AUTO_INCREMENT");
                return;
            }

            $pkAny = DB::selectOne(
                "SELECT 1 AS ok FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND INDEX_NAME = 'PRIMARY' LIMIT 1",
                [$table]
            );
            if ($pkAny === null) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `id` {$intType} NOT NULL AUTO_INCREMENT PRIMARY KEY");
            }
            // PRIMARY KEY di kolom lain → lewati, butuh penanganan manual.
        } catch (\Throwable $e) {
            Log::warning("Repair AUTO_INCREMENT dilewati untuk tabel {$table}: " . $e->getMessage());
        }
    }
};
