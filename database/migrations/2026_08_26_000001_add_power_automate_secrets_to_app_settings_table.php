<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Key yang sebelumnya hardcoded di source code dipindahkan ke tabel
     * app_settings agar tidak terekspos ke repository.
     *
     * PENTING: nilai asli TIDAK diisi di sini (tidak boleh masuk git).
     * Isi nilai riil per environment lewat SQL/admin panel, contoh:
     *   UPDATE app_settings SET value = '<url-workflow>' WHERE key = 'power_automate_reminder';
     */
    public function up(): void
    {
        $settings = [
            'power_automate_reminder',
            'power_automate_tes_email',
            'power_automate_notification_key',
        ];

        foreach ($settings as $key) {
            DB::table('app_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => '']
            );
        }
    }

    public function down(): void
    {
        DB::table('app_settings')->whereIn('key', [
            'power_automate_reminder',
            'power_automate_tes_email',
            'power_automate_notification_key',
        ])->delete();
    }
};
