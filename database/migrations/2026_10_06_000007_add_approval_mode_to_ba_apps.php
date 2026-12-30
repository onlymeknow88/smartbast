<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda mode approval pada ba_apps.
 *
 * PA     -> alur Power Automate (default; semua dokumen existing)
 * CUSTOM -> alur approval page public + email
 *
 * Kolom approval_mode TIDAK mengubah query existing: filter lama yang memakai
 * ApprovalStatus tetap jalan karena nilai status custom ('PendingSetup',
 * 'InProgress', 'Approved', 'Reject') sengaja memakai kosakata yang sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ba_apps', function ($table) {
            if (! Schema::hasColumn('ba_apps', 'approval_mode')) {
                $table->string('approval_mode', 10)->default('PA')->after('ApprovalStatus');
            }
            if (! Schema::hasColumn('ba_apps', 'custom_flow_id')) {
                $table->unsignedBigInteger('custom_flow_id')->nullable()->after('approval_mode');
            }
        });

        DB::table('ba_apps')->whereNull('approval_mode')->update(['approval_mode' => 'PA']);
    }

    public function down(): void
    {
        Schema::table('ba_apps', function ($table) {
            $table->dropColumn(['approval_mode', 'custom_flow_id']);
        });
    }
};
