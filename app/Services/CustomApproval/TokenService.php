<?php

namespace App\Services\CustomApproval;

use App\Models\BaAppCustomStep;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Issue / consume token approval page.
 *
 * Token hanya diterbitkan ke step yang SEDANG AKTIF (current_sequence).
 * Setelah dipakai, token langsung di-NULL dan flow.advance() menerbitkan
 * token baru untuk step berikutnya. Jadi dari luar hanya ada satu link hidup.
 */
class TokenService
{
    /**
     * Terbitkan token untuk step dan kembalikan step yang sudah ter-refresh.
     */
    public function issue(BaAppCustomStep $step): BaAppCustomStep
    {
        $token = Str::random((int) config('custom_approval.token_length', 48));

        $step->update([
            'token' => $token,
            'token_expires_at' => now()->addDays((int) config('custom_approval.token_ttl_days', 14)),
        ]);

        Log::info('CustomApproval: token issued', [
            'step_id' => $step->id,
            'sequence' => $step->sequence,
        ]);

        return $step->fresh();
    }

    /**
     * Cabut token (setelah dipakai atau flow dibatalkan).
     */
    public function revoke(BaAppCustomStep $step): void
    {
        $step->update([
            'token' => null,
            'token_expires_at' => null,
        ]);
    }

    /**
     * Cari step berdasarkan token. Return null bila tidak ada.
     */
    public function findByToken(string $token): ?BaAppCustomStep
    {
        if ($token === '') {
            return null;
        }

        return BaAppCustomStep::where('token', $token)->first();
    }

    /**
     * Pastikan token masih boleh dipakai.
     *
     * @return array{ok: bool, reason: ?string}
     */
    public function checkUsable(BaAppCustomStep $step): array
    {
        if ($step->responded_at !== null || $step->action !== null) {
            return ['ok' => false, 'reason' => 'Link sudah digunakan.'];
        }

        if ($step->token_expires_at !== null && $step->token_expires_at->isPast()) {
            return ['ok' => false, 'reason' => 'Link sudah kedaluwarsa. Minta link baru ke admin.'];
        }

        $flow = $step->flow;

        if (! $flow) {
            return ['ok' => false, 'reason' => 'Alur approval tidak ditemukan.'];
        }

        if ($flow->isFinished()) {
            return ['ok' => false, 'reason' => 'Alur approval ini sudah selesai.'];
        }

        if ((int) $flow->current_sequence !== (int) $step->sequence) {
            return ['ok' => false, 'reason' => 'Link ini sudah tidak berlaku untuk tahap Anda.'];
        }

        return ['ok' => true, 'reason' => null];
    }
}
