<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ba_apps', function (Blueprint $table) {
            $table->datetime('first_submitted_at')->nullable()->after('ApprovalStatus')->comment('Tanggal pertama kali dokumen disubmit');
            $table->datetime('final_approved_at')->nullable()->after('first_submitted_at')->comment('Tanggal final approval diterima');
            $table->integer('total_approval_days')->nullable()->after('final_approved_at')->comment('Total hari approval termasuk re-submission');
            $table->integer('resubmission_count')->default(0)->after('total_approval_days')->comment('Jumlah kali dokumen di-reject dan re-submit');
            $table->json('approval_timeline')->nullable()->after('resubmission_count')->comment('Timeline lengkap proses approval');
            $table->boolean('is_fully_approved')->default(false)->after('approval_timeline')->comment('Status apakah sudah fully approved');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ba_apps', function (Blueprint $table) {
            $table->dropColumn([
                'first_submitted_at',
                'final_approved_at',
                'total_approval_days',
                'resubmission_count',
                'approval_timeline',
                'is_fully_approved'
            ]);
        });
    }
};
