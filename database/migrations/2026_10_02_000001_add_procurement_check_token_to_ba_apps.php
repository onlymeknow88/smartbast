<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Procurement check via email link (tanpa login) sebelum Submit for Approval.
     *
     * Flow:
     *  vendor Submit for Check -> procurement_email + procurement_token diisi,
     *  procurement_status = 'Sent', email link terkirim
     *  -> agent klik Valid/Confirmed -> procurement_status = 'Confirmed'
     *  -> vendor baru bisa Submit for Approval (gate keras di backend).
     */
    public function up(): void
    {
        Schema::table('ba_apps', function (Blueprint $table) {
            $table->string('procurement_email', 100)->nullable()->after('procurement_note')
                ->comment('Email procurement agent tujuan validasi (diinput vendor/user)');
            $table->string('procurement_token', 64)->nullable()->unique()->after('procurement_email')
                ->comment('Token link Valid/Confirmed satu pakai');
        });
    }

    public function down(): void
    {
        Schema::table('ba_apps', function (Blueprint $table) {
            $table->dropColumn(['procurement_email', 'procurement_token']);
        });
    }
};
