<?php

namespace App\Services\CustomApproval;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Wrapper pengiriman email memakai channel yang sudah ada di sistem
 * (setting 'power_automate_email' = relay email, BUKAN flow approval Teams).
 *
 * Kegagalan tidak boleh menggagalkan transisi approval, jadi semua exception
 * ditangkap dan hanya di-log.
 */
class Mailer
{
    /**
     * @return array{ok: bool, status: int|null, message: string|null}
     */
    public function send(array $payload, string $context, $refId = null): array
    {
        if (! app()->environment('production')) {
            Log::info('CustomApproval: skip kirim email (non-production)', [
                'env' => app()->environment(),
                'context' => $context,
                'ref_id' => $refId,
                'to' => $payload['SendTo'] ?? null,
                'cc' => $payload['SendCC'] ?? null,
                'title' => $payload['Title'] ?? null,
            ]);

            return ['ok' => true, 'status' => 200, 'message' => 'Skipped in non-production environment.'];
        }

        $url = setting('power_automate_email');

        if (empty($url)) {
            Log::warning('CustomApproval: power_automate_email belum diset', ['context' => $context]);

            return ['ok' => false, 'status' => null, 'message' => 'Email relay belum dikonfigurasi.'];
        }

        // Jejak attempt: penting saat reviewer melapor tidak menerima email.
        Log::info('CustomApproval: mengirim email', [
            'context' => $context,
            'ref_id' => $refId,
            'to' => $payload['SendTo'] ?? null,
            'cc' => $payload['SendCC'] ?? null,
            'title' => $payload['Title'] ?? null,
        ]);

        try {
            $response = Http::timeout(30)->post($url, array_merge($payload, [
                'Key' => setting('power_automate_notification_key'),
            ]));
        } catch (Throwable $e) {
            Log::error('CustomApproval: gagal kirim email', [
                'context' => $context,
                'ref_id' => $refId,
                'to' => $payload['SendTo'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'status' => null, 'message' => $e->getMessage()];
        }

        if (! $response->successful()) {
            Log::error('CustomApproval: email relay menolak', [
                'context' => $context,
                'ref_id' => $refId,
                'to' => $payload['SendTo'] ?? null,
                'status' => $response->status(),
                'body' => substr($response->body(), 0, 500),
            ]);

            return ['ok' => false, 'status' => $response->status(), 'message' => 'Relay email menolak request.'];
        }

        Log::info('CustomApproval: email terkirim', [
            'context' => $context,
            'ref_id' => $refId,
            'to' => $payload['SendTo'] ?? null,
            'status' => $response->status(),
            'body' => substr($response->body(), 0, 200),
        ]);

        return ['ok' => true, 'status' => $response->status(), 'message' => null];
    }
}
