<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gate validasi procurement agent sebelum dokumen vendor
     * lanjut ke approval (tanpa mengubah routing approval existing).
     *
     * Flow baru:
     *  Draft -> NeedProcurementCheck (Pending) -> Waiting (Approved) -> ...
     *                                        -> Draft (Rejected)
     */
    public function up(): void
    {
        Schema::table('ba_apps', function (Blueprint $table) {
            $table->string('procurement_status', 20)->default('Pending')->after('is_fully_approved')
                ->comment('Pending/Approved/Rejected - validasi procurement agent');
            $table->string('procurement_by', 45)->nullable()->after('procurement_status');
            $table->datetime('procurement_at')->nullable()->after('procurement_by');
            $table->text('procurement_note')->nullable()->after('procurement_at');
        });
    }

    public function down(): void
    {
        Schema::table('ba_apps', function (Blueprint $table) {
            $table->dropColumn([
                'procurement_status',
                'procurement_by',
                'procurement_at',
                'procurement_note',
            ]);
        });
    }
};
