<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Konversi kolom 'id' dari string(36) UUID menjadi auto-increment
     * unsignedBigInteger. Idempoten: dilewati bila tabel sudah memiliki
     * id bigint auto-increment (misal sudah dikonversi manual), karena
     * MySQL menolak DROP PRIMARY KEY saat masih ada kolom AUTO_INCREMENT
     * (error 1075).
     */
    public function up(): void
    {
        // Self-healing: DB hasil import kehilangan AUTO_INCREMENT (error 1364
        // "Field 'id' doesn't have a default value"), termasuk tabel
        // `migrations` itu sendiri sehingga insert batch gagal tepat setelah
        // migrasi ini DONE. Perbaiki dulu sebelum Laravel mencatat migrasi.
        $this->repairAutoIncrement('migrations');
        $this->repairAutoIncrement('login_logs');

        if ($this->idIsAutoIncrement()) {
            return;
        }

        // Kasus import DB kehilangan PRIMARY/AUTO_INCREMENT:
        // kalau id sudah bigint, cukup kembalikan jadi AI primary (pertahankan data).
        if ($this->idIsBigint()) {
            DB::statement('ALTER TABLE `worksheet_projects` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
            return;
        }

        Schema::disableForeignKeyConstraints();

        try {
            // Drop primary key hanya bila masih ada (hindari error 1091).
            if ($this->hasPrimaryKey()) {
                DB::statement('ALTER TABLE `worksheet_projects` DROP PRIMARY KEY');
            }

            if (Schema::hasColumn('worksheet_projects', 'id')) {
                Schema::table('worksheet_projects', function (Blueprint $table) {
                    $table->dropColumn('id'); // Drop the 'id' column
                });
            }

            // Add the new 'id' column using $table->id()
            Schema::table('worksheet_projects', function (Blueprint $table) {
                $table->id()->first(); // Adds an auto-incrementing unsignedBigInteger 'id' column
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! $this->idIsAutoIncrement()) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        try {
            if ($this->hasPrimaryKey()) {
                DB::statement('ALTER TABLE `worksheet_projects` DROP PRIMARY KEY');
            }

            if (Schema::hasColumn('worksheet_projects', 'id')) {
                Schema::table('worksheet_projects', function (Blueprint $table) {
                    $table->dropColumn('id'); // Drop the 'id' column
                });
            }

            Schema::table('worksheet_projects', function (Blueprint $table) {
                // Recreate the old 'id' column
                $table->string('id', 36)->primary(); // Adds a string 'id' column with a length of 36
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function idIsAutoIncrement(): bool
    {
        $column = DB::selectOne(
            "SHOW COLUMNS FROM `worksheet_projects` WHERE Field = 'id'"
        );

        return $column !== null
            && str_contains((string) $column->Type, 'bigint')
            && str_contains((string) $column->Extra, 'auto_increment');
    }

    private function idIsBigint(): bool
    {
        $column = DB::selectOne(
            "SHOW COLUMNS FROM `worksheet_projects` WHERE Field = 'id'"
        );

        return $column !== null
            && str_contains((string) $column->Type, 'bigint');
    }

    private function hasPrimaryKey(): bool
    {
        $key = DB::selectOne(
            "SELECT 1 AS ok FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'worksheet_projects'
               AND INDEX_NAME = 'PRIMARY' LIMIT 1"
        );

        return $key !== null;
    }

    /**
     * Kembalikan AUTO_INCREMENT kolom `id` yang hilang akibat import DB.
     * Aman dipanggil berulang; skip bila kolom bukan INT (mis. UUID string)
     * atau PRIMARY KEY dipakai kolom lain.
     */
    private function repairAutoIncrement(string $table): void
    {
        try {
            $col = DB::selectOne(
                "SELECT COLUMN_TYPE, EXTRA FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME = 'id' LIMIT 1",
                [$table]
            );
            if ($col === null) {
                return;
            }
            if (str_contains((string) $col->EXTRA, 'auto_increment')) {
                return;
            }
            $type = strtolower((string) $col->COLUMN_TYPE);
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
        } catch (\Throwable $e) {
            // Abaikan — biarkan error asli muncul bila repair gagal.
        }
    }
};
