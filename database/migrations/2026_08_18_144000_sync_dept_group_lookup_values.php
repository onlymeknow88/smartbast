<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Update Metallurgy dari MCPL ke MTLGY
        DB::table('master_lookup_values')
            ->where('Group', 'DeptGroup')
            ->where('Value', 'MCPL')
            ->update(['Value' => 'MTLGY', 'Text' => 'METALLURGY']);

        // 2. Update Fixed Plant Planned Maintenance dari FPM ke FXDPLNMTC
        DB::table('master_lookup_values')
            ->where('Group', 'DeptGroup')
            ->where('Value', 'FPM')
            ->update(['Value' => 'FXDPLNMTC']);

        // 3. Tambahkan Marketing Department (MKT) jika belum ada
        $existsMkt = DB::table('master_lookup_values')
            ->where('Group', 'DeptGroup')
            ->where('Value', 'MKT')
            ->exists();
        if (!$existsMkt) {
            DB::table('master_lookup_values')->insert([
                'Group' => 'DeptGroup',
                'Text' => 'MARKETING DEPARTMENT',
                'Value' => 'MKT',
                'IsActive' => 1,
                'CreatedBy' => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 4. Tambahkan JC - EXP / Export (EXP) jika belum ada
        $existsExp = DB::table('master_lookup_values')
            ->where('Group', 'DeptGroup')
            ->where('Value', 'EXP')
            ->exists();
        if (!$existsExp) {
            DB::table('master_lookup_values')->insert([
                'Group' => 'DeptGroup',
                'Text' => 'JC - EXP / EXPORT',
                'Value' => 'EXP',
                'IsActive' => 1,
                'CreatedBy' => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan ke MCPL
        DB::table('master_lookup_values')
            ->where('Group', 'DeptGroup')
            ->where('Value', 'MTLGY')
            ->update(['Value' => 'MCPL', 'Text' => 'METALLLURGY']);

        // Kembalikan ke FPM
        DB::table('master_lookup_values')
            ->where('Group', 'DeptGroup')
            ->where('Value', 'FXDPLNMTC')
            ->update(['Value' => 'FPM']);

        // Hapus MKT dan EXP
        DB::table('master_lookup_values')
            ->where('Group', 'DeptGroup')
            ->whereIn('Value', ['MKT', 'EXP'])
            ->delete();
    }
};
