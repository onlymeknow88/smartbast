<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Buat slot Department Head (orchart) pada alur custom menjadi opsional / boleh dilewati (is_skippable = true).
 *
 * Bila orchart department belum mendefinisikan Department Head, alur approval
 * otomatis melompat ke Division Head / Director tanpa error / blokir.
 */
return new class extends Migration
{
    public function up(): void
    {
        $flowId = DB::table('master_approval_flows')->where('flow_code', 'CUSTOM_OTHER')->value('id');

        if (! $flowId) {
            return;
        }

        DB::table('master_approval_flow_levels')
            ->where('flow_id', $flowId)
            ->where('level_code', 'Depthead')
            ->update([
                'is_skippable' => true,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $flowId = DB::table('master_approval_flows')->where('flow_code', 'CUSTOM_OTHER')->value('id');

        if (! $flowId) {
            return;
        }

        DB::table('master_approval_flow_levels')
            ->where('flow_id', $flowId)
            ->where('level_code', 'Depthead')
            ->update([
                'is_skippable' => false,
                'updated_at' => now(),
            ]);
    }
};
