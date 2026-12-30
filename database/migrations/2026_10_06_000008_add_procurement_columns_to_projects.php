<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Requirement 4 - validasi procurement atas PROJECT yang disubmit role demo.
 *
 * Sengaja TIDAK menghapus kolom procurement_* milik ba_apps (tetap utuh).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function ($table) {
            if (! Schema::hasColumn('projects', 'procurement_status')) {
                $table->string('procurement_status', 20)->default('Pending')->after('project_filter');
            }
            if (! Schema::hasColumn('projects', 'procurement_by')) {
                $table->string('procurement_by', 45)->nullable()->after('procurement_status');
            }
            if (! Schema::hasColumn('projects', 'procurement_at')) {
                $table->dateTime('procurement_at')->nullable()->after('procurement_by');
            }
            if (! Schema::hasColumn('projects', 'procurement_note')) {
                $table->text('procurement_note')->nullable()->after('procurement_at');
            }
            if (! Schema::hasColumn('projects', 'procurement_token')) {
                $table->string('procurement_token', 64)->nullable()->unique('projects_procurement_token_unique')->after('procurement_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('projects', function ($table) {
            $table->dropUnique('projects_procurement_token_unique');
            $table->dropColumn([
                'procurement_status',
                'procurement_by',
                'procurement_at',
                'procurement_note',
                'procurement_token',
            ]);
        });
    }
};
