<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tambah slot Checker/Reviewer sebagai urutan pertama alur CUSTOM_OTHER.
 *
 * Posisi mengikuti alur legacy (SP_GetApprovalByDeptLevel: Checker Num=5
 * selalu sebelum Depthead Num=10).
 *
 * - Sumber: orchart (CheckerDept, fallback CheckerDiv), BOLEH kosong.
 * - Satu email = satu step (string "a@x; b@y" dipecah di ChainBuilder).
 * - Dept tanpa checker tetap jalan: slot dilewati seperti slot orchart lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        $flowId = DB::table('master_approval_flows')->where('flow_code', 'CUSTOM_OTHER')->value('id');

        if (! $flowId) {
            return;
        }

        // Sudah ada (idempoten untuk environment yang di-seed manual).
        $exists = DB::table('master_approval_flow_levels')
            ->where('flow_id', $flowId)
            ->where('level_code', 'Checker')
            ->exists();

        if ($exists) {
            return;
        }

        // Geser sequence lama 1..5 -> 2..6 (descending agar tidak tabrakan unique).
        foreach ([5, 4, 3, 2, 1] as $seq) {
            DB::table('master_approval_flow_levels')
                ->where('flow_id', $flowId)
                ->where('sequence', $seq)
                ->update(['sequence' => $seq + 1, 'updated_at' => now()]);
        }

        DB::table('master_approval_flow_levels')->insert([
            'flow_id' => $flowId,
            'sequence' => 1,
            'level_code' => 'Checker',
            'level_label' => 'Reviewer',
            'approver_source' => 'orchart',
            'orchart_role' => 'checker',
            'is_skippable' => true,
            'is_final' => false,
            'CreatedBy' => 'SYS',
            'created_at' => now(),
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
            ->where('level_code', 'Checker')
            ->delete();

        // Kembalikan 2..6 -> 1..5 (ascending).
        foreach ([2, 3, 4, 5, 6] as $seq) {
            DB::table('master_approval_flow_levels')
                ->where('flow_id', $flowId)
                ->where('sequence', $seq)
                ->update(['sequence' => $seq - 1, 'updated_at' => now()]);
        }
    }
};
