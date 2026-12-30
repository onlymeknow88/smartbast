<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * CATATAN UNTUK DBA / IMPLEMENTOR:
 * ─────────────────────────────────────────────────────────────
 * Migration ini mengupdate data approver departemen Marketing
 * dari Pak Hendri ke Pak Totok di tabel orchart_approvals.
 *
 * SEBELUM menjalankan migration ini, pastikan:
 * 1. Konfirmasi nama lengkap dan email Pak Totok
 * 2. Konfirmasi DeptId departemen Marketing yang benar
 *    dengan menjalankan query berikut di database:
 *    SELECT * FROM orchart_approvals WHERE ApproverName LIKE '%Hendri%';
 * 3. Isi konstanta di bawah dengan nilai yang benar
 * ─────────────────────────────────────────────────────────────
 */
return new class extends Migration
{
    // ── KONFIGURASI: ISI NILAI YANG BENAR SEBELUM MENJALANKAN ──
    private const APPROVER_LAMA_NAME  = 'Hendri';         // Nama (partial) approver lama
    private const APPROVER_BARU_NAME  = 'Totok [NAMA_LENGKAP]'; // Ganti dengan nama lengkap Pak Totok
    private const APPROVER_BARU_EMAIL = 'totok@[DOMAIN]'; // Ganti dengan email Pak Totok
    // ──────────────────────────────────────────────────────────

    public function up(): void
    {
        // Validasi: pastikan konstanta sudah diisi sebelum dijalankan
        if (str_contains(self::APPROVER_BARU_NAME, '[NAMA_LENGKAP]') ||
            str_contains(self::APPROVER_BARU_EMAIL, '[DOMAIN]')) {
            throw new \RuntimeException(
                'Migration belum dikonfigurasi. Harap isi APPROVER_BARU_NAME dan APPROVER_BARU_EMAIL ' .
                'di file migration ini sebelum menjalankannya.'
            );
        }

        // Simpan data lama untuk rollback
        DB::statement("
            CREATE TABLE IF NOT EXISTS _backup_orchart_approvals_marketing_hendri AS
            SELECT * FROM orchart_approvals
            WHERE ApproverName LIKE CONCAT('%', ?, '%')
        ", [self::APPROVER_LAMA_NAME]);

        // Update approver dari Pak Hendri ke Pak Totok
        $affected = DB::table('orchart_approvals')
            ->where('ApproverName', 'like', '%' . self::APPROVER_LAMA_NAME . '%')
            ->update([
                'ApproverName'  => self::APPROVER_BARU_NAME,
                'EmailApproval' => self::APPROVER_BARU_EMAIL,
                'updated_at'    => now(),
            ]);

        \Illuminate\Support\Facades\Log::info(
            "Migration update_marketing_approver: {$affected} record(s) updated dari " .
            self::APPROVER_LAMA_NAME . " ke " . self::APPROVER_BARU_NAME
        );
    }

    public function down(): void
    {
        // Restore dari backup jika tersedia
        $backupExists = DB::select("SHOW TABLES LIKE '_backup_orchart_approvals_marketing_hendri'");
        if (!empty($backupExists)) {
            DB::statement("
                UPDATE orchart_approvals oa
                JOIN _backup_orchart_approvals_marketing_hendri bk ON oa.id = bk.id
                SET oa.ApproverName  = bk.ApproverName,
                    oa.EmailApproval = bk.EmailApproval,
                    oa.updated_at    = bk.updated_at
            ");
            DB::statement("DROP TABLE IF EXISTS _backup_orchart_approvals_marketing_hendri");
        }
    }
};
