<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda alur approval pada project.
 *
 * approval_flow_id  -> template alur (NULL = alur standar Power Automate)
 * project_filter    -> penanda ringkas; 'Other' = alur approval page custom
 *
 * CATATAN: projects.project_filter TIDAK menambah kolom baru bila kolom tsb
 * sudah ada di environment tertentu. Disini diasumsikan belum ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function ($table) {
            if (! Schema::hasColumn('projects', 'approval_flow_id')) {
                $table->unsignedBigInteger('approval_flow_id')->nullable()->after('ProjectType');
            }
            if (! Schema::hasColumn('projects', 'project_filter')) {
                $table->string('project_filter', 100)->nullable()->after('approval_flow_id');
            }
        });

        Schema::table('projects', function ($table) {
            $table->foreign('approval_flow_id')
                ->references('id')->on('master_approval_flows')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function ($table) {
            $table->dropForeign(['approval_flow_id']);
            $table->dropColumn(['approval_flow_id', 'project_filter']);
        });
    }
};
