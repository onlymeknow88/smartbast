<?php

namespace App\Console\Commands;

use App\Models\Office365;
use App\Services\Office365TokenService;
use Illuminate\Console\Command;

class RefreshToken365 extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:refresh-token365';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refresh Office 365 access token (graph + login) agar refresh_token tidak kedaluwarsa';

    /**
     * Execute the console command.
     */
    public function handle(Office365TokenService $tokenService)
    {
        $exit = 0;
        foreach ([Office365::PURPOSE_GRAPH, Office365::PURPOSE_LOGIN] as $purpose) {
            $exit = max($exit, $this->refreshPurpose($tokenService, $purpose));
        }

        return $exit;
    }

    private function refreshPurpose(Office365TokenService $tokenService, string $purpose): int
    {
        $Office365 = Office365::for($purpose);

        if (! $Office365) {
            // Graph boleh belum ada (belum pernah consent) — bukan error fatal.
            $this->warn("No Office 365 ({$purpose}) token found in the database, skipped.");

            return $purpose === Office365::PURPOSE_GRAPH ? 0 : 1;
        }

        // Service hanya benar-benar memanggil Microsoft bila access_token
        // expired / akan expired < 5 menit; selain itu token dianggap sehat.
        // NOTE: getToken(graph) fallback ke baris login bila baris graph tidak
        // ada — tapi di sini baris graph sudah dipastikan ada, jadi aman.
        $token = $tokenService->getToken($purpose);

        if (! $token) {
            $this->error("Failed to obtain Office 365 ({$purpose}) token. Check logs for details.");

            return 1;
        }

        // Verifikasi jam expired beneran — jangan klaim sukses bila token masih expired
        // (mis. refresh gagal invalid_grant tapi access_token lama tetap ter-return).
        $expiresAt = $Office365->fresh()->expires_at
            ? \Carbon\Carbon::parse($Office365->fresh()->expires_at)
            : null;

        if ($expiresAt && now()->gte($expiresAt)) {
            $this->error("Refresh gagal — token ({$purpose}) masih expired pada {$expiresAt}. Cek log invalid_grant, perlu re-auth manual.");

            return 1;
        }

        $this->info("Office 365 ({$purpose}) token is valid/refreshed successfully."
            .($expiresAt ? " Expires: {$expiresAt}" : ''));

        return 0;
    }
}
