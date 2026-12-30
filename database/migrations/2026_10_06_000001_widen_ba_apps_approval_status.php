<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Widen ba_apps.ApprovalStatus.
 *
 * Alur approval kustom memakai status 'PendingSetup' (12 char) dan
 * 'InProgress' (11 char) yang tidak muat di varchar(10).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ba_apps', 'ApprovalStatus')) {
            DB::statement('ALTER TABLE `ba_apps` MODIFY `ApprovalStatus` VARCHAR(20) NOT NULL');
        }
    }

    public function down(): void
    {
        // Hanya aman bila tidak ada nilai > 10 char tersimpan.
        DB::statement('ALTER TABLE `ba_apps` MODIFY `ApprovalStatus` VARCHAR(10) NOT NULL');
    }
};
