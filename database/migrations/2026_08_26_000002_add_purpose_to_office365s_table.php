<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel office365s menyimpan kredensial DUA aplikasi Azure AD berbeda:
     * - app Graph/admin (email, sharepoint migration) -> sebelumnya baris id=1
     * - app Login SSO internal (azure login/logout)    -> sebelumnya baris id=2,4 dst.
     *
     * Tanpa penanda purpose, kode terpaksa hardcode Office365::find(N) dan setiap
     * OAuth callback menambah baris baru sehingga ID hardcoded basi.
     */
    public function up(): void
    {
        Schema::table('office365s', function (Blueprint $table) {
            $table->string('purpose')->nullable()->index()->after('id');
        });

        // Backfill data existing
        DB::table('office365s')->where('id', 1)->update(['purpose' => 'graph']);
        DB::table('office365s')->where('id', '!=', 1)->update(['purpose' => 'login']);
    }

    public function down(): void
    {
        Schema::table('office365s', function (Blueprint $table) {
            $table->dropIndex(['purpose']);
            $table->dropColumn('purpose');
        });
    }
};
