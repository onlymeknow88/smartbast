<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tambah slot Reviewer 2 (Checker2, input manual) tepat setelah Reviewer.
 *
 * Sejajar dengan DeptHead 2 / DivHead 2: wajib diisi saat setup, satu orang.
 * Urutan akhir: Checker -> Checker2 -> Depthead -> Depthead2 -> Divhead ->
 * Divhead2 -> Director.
 */
return new class extends Migration
{
    public function up(): void
    {
        $flowId = DB::table('master_approval_flows')->where('flow_code', 'CUSTOM_OTHER')->value('id');

        if (! $flowId) {
            return;
        }

        $exists = DB::table('master_approval_flow_levels')
            ->where('flow_id', $flowId)
            ->where('level_code', 'Checker2')
            ->exists();

        if ($exists) {
            return;
        }

        // Geser 2..6 -> 3..7 (descending agar tidak tabrakan unique).
        foreach ([6, 5, 4, 3, 2] as $seq) {
            DB::table('master_approval_flow_levels')
                ->where('flow_id', $flowId)
                ->where('sequence', $seq)
                ->update(['sequence' => $seq + 1, 'updated_at' => now()]);
        }

        DB::table('master_approval_flow_levels')->insert([
            'flow_id' => $flowId,
            'sequence' => 2,
            'level_code' => 'Checker2',
            'level_label' => 'Reviewer 2',
            'approver_source' => 'manual',
            'orchart_role' => null,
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
            ->where('level_code', 'Checker2')
            ->delete();

        foreach ([3, 4, 5, 6, 7] as $seq) {
            DB::table('master_approval_flow_levels')
                ->where('flow_id', $flowId)
                ->where('sequence', $seq)
                ->update(['sequence' => $seq - 1, 'updated_at' => now()]);
        }
    }
};
