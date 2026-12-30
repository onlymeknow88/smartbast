<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Template alur approval.
 *
 * STANDARD_PA  -> alur existing (Power Automate + Teams). Tidak dipakai engine
 *                 baru; hanya supaya dropdown punya satu opsi eksplisit.
 * CUSTOM_OTHER -> alur approval page public + email, dipicu project_filter='Other'.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('master_approval_flows')) {
            return;
        }

        Schema::create('master_approval_flows', function ($table) {
            $table->id();
            $table->string('flow_code', 45)->unique();
            $table->string('flow_name', 100);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_custom')->default(false);
            $table->string('project_filter_value', 100)->nullable();
            $table->string('CreatedBy', 45)->default('SYS');
            $table->string('UpdatedBy', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('master_approval_flow_levels', function ($table) {
            $table->id();
            $table->unsignedBigInteger('flow_id');
            $table->smallInteger('sequence');
            $table->string('level_code', 30);
            $table->string('level_label', 60);
            $table->enum('approver_source', ['orchart', 'manual']);
            $table->string('orchart_role', 30)->nullable();
            $table->boolean('is_skippable')->default(false);
            $table->boolean('is_final')->default(false);
            $table->string('CreatedBy', 45)->default('SYS');
            $table->string('UpdatedBy', 45)->nullable();
            $table->timestamps();

            $table->foreign('flow_id')->references('id')->on('master_approval_flows')->cascadeOnDelete();
            $table->unique(['flow_id', 'sequence'], 'mafl_flow_sequence_unique');
        });

        $now = now();

        $standard = DB::table('master_approval_flows')->insertGetId([
            'flow_code' => 'STANDARD_PA',
            'flow_name' => 'Routing Standar',
            'is_active' => true,
            'is_custom' => false,
            'project_filter_value' => null,
            'CreatedBy' => 'SYS',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $custom = DB::table('master_approval_flows')->insertGetId([
            'flow_code' => 'CUSTOM_OTHER',
            'flow_name' => 'Routing Approval Custom',
            'is_active' => true,
            'is_custom' => true,
            'project_filter_value' => 'Other',
            'CreatedBy' => 'SYS',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $levels = [
            [1, 'Depthead',  'Department Head',    'orchart', 'depthead',  false, false],
            [2, 'Depthead2', 'Department Head 2',  'manual',  null,       true,  false],
            [3, 'Divhead',   'Division Head',      'orchart', 'divhead',   true,  false],
            [4, 'Divhead2',  'Division Head 2',    'manual',  null,       true,  false],
            [5, 'Director',  'Director',           'orchart', 'director',  false, true],
        ];

        foreach ($levels as [$seq, $code, $label, $source, $role, $skippable, $isFinal]) {
            DB::table('master_approval_flow_levels')->insert([
                'flow_id' => $custom,
                'sequence' => $seq,
                'level_code' => $code,
                'level_label' => $label,
                'approver_source' => $source,
                'orchart_role' => $role,
                'is_skippable' => $skippable,
                'is_final' => $isFinal,
                'CreatedBy' => 'SYS',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Alur standar tidak punya slot engine kustom, tapi tetap dicatat agar
        // dropdown menampilkan urutan default bila dibutuhkan.
        DB::table('master_approval_flow_levels')->insert([
            'flow_id' => $standard,
            'sequence' => 1,
            'level_code' => 'Depthead',
            'level_label' => 'Department Head',
            'approver_source' => 'orchart',
            'orchart_role' => 'depthead',
            'is_skippable' => false,
            'is_final' => true,
            'CreatedBy' => 'SYS',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('master_approval_flow_levels');
        Schema::dropIfExists('master_approval_flows');
    }
};
