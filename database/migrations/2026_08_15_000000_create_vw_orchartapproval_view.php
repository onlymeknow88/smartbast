<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * View vw_orchartapproval
     *
     * Pivots orchart_approvals rows into one row per DeptId,
     * exposing each approval level as a dedicated email column.
     *
     * Used by:
     *   Modules/ProjectVendor/app/Http/Controllers/ProjectVendorController.php
     *   → detailProjectVendorCheck() to resolve DeptId from an approver email.
     *
     * Columns produced:
     *   DeptId         – from orchart_approvals.DeptId
     *   DeptheadEmail  – Email where Position = 'DeptHead'
     *   DivheadEmail   – Email where Position = 'DivHead'
     *   DirectorEmail  – Email where Position = 'Director'
     *
     * NOTE: If the live view definition differs from the query below,
     * run `SHOW CREATE VIEW vw_orchartapproval;` in your MySQL client
     * and replace the SELECT body accordingly before running this migration.
     */
    public function up(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW vw_orchartapproval AS
            SELECT
                DeptId,
                MAX(CASE WHEN Position = 'DeptHead'  THEN Email END) AS DeptheadEmail,
                MAX(CASE WHEN Position = 'DivHead'   THEN Email END) AS DivheadEmail,
                MAX(CASE WHEN Position = 'Director'  THEN Email END) AS DirectorEmail
            FROM orchart_approvals
            GROUP BY DeptId
        ");
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_orchartapproval');
    }
};
