<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index untuk lookup mandatory dokumen draft/signed secara cepat.
     * Tidak mengubah kolom existing, hanya index + dokumentasi konvensi NameType.
     *
     * Konvensi NameType baru (module ProjectVendor):
     *  - draft_bapp_bast  : hasil generate otomatis, untuk print + TTD basah
     *  - signed_bapp_bast : scancopy print-out draft yang sudah TTD basah PIC vendor (MANDATORY)
     */
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->index(['berita_acara_id', 'NameType'], 'attachments_ba_nametype_idx');
        });
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->dropIndex('attachments_ba_nametype_idx');
        });
    }
};
