<?php

namespace App\Console\Commands;

use App\Models\BaAppCustomFlow;
use App\Services\CustomApproval\StepNotifier;
use Illuminate\Console\Command;

/**
 * Kirim reminder eskalasi P1/P2/P3 ala DayLimit ke approver alur kustom
 * yang belum merespons (Approved/Reject).
 *
 * Tier naik mengikuti umur tunggu sejak notifikasi pertama; penerima melebar
 * ke atas rantai (current -> +atasan -> seluruh sisa). Dijalankan harian
 * via scheduler. Tiap tier terkirim sekali per step (kolom reminder_tier).
 *
 * Config: config('custom_approval.reminder')
 *   enabled   : true/false
 *   max_times : maksimal pengiriman per step
 *   tiers     : [1 => ['days' => 1, ...], 2 => [...], 3 => [...]]
 */
class CustomApprovalReminder extends Command
{
    protected $signature = 'custom-approval:remind {--dry-run : Tampilkan tanpa mengirim}';

    protected $description = 'Kirim reminder approval untuk alur custom approval page';

    public function handle(StepNotifier $notifier): int
    {
        $config = config('custom_approval.reminder', []);

        if (! ($config['enabled'] ?? true)) {
            $this->warn('Reminder dimatikan via config (CUSTOM_APPROVAL_REMINDER_ENABLED=false).');

            return self::SUCCESS;
        }

        if (! config('custom_approval.enabled')) {
            $this->warn('Alur approval kustom dinonaktifkan.');

            return self::SUCCESS;
        }

        $maxTimes = (int) ($config['max_times'] ?? 3);
        $tiers = $config['tiers'] ?? [
            1 => ['days' => 1, 'scope' => 'current'],
            2 => ['days' => 3, 'scope' => 'current_and_next'],
            3 => ['days' => 5, 'scope' => 'all_remaining'],
        ];

        $flows = BaAppCustomFlow::where('status', BaAppCustomFlow::STATUS_IN_PROGRESS)
            ->where('current_sequence', '>', 0)
            ->with(['steps', 'project.vendor', 'beritaAcara'])
            ->get();

        $sent = 0;

        foreach ($flows as $flow) {
            $step = $flow->steps->firstWhere('sequence', $flow->current_sequence);

            if (! $step || ! $step->isPending()) {
                continue;
            }

            if (! $step->hasUsableToken()) {
                continue;
            }

            if ($step->notified_at === null) {
                continue;
            }

            if ($step->reminder_count >= $maxTimes || (int) ($step->reminder_tier ?? 0) >= 3) {
                continue;
            }

            // Tier jatuh tempo = tier tertinggi yang umurnya terpenuhi.
            $ageDays = $step->notified_at->diffInDays(now());
            $dueTier = 0;
            foreach ($tiers as $tier => $rule) {
                if ($ageDays >= (int) ($rule['days'] ?? PHP_INT_MAX)) {
                    $dueTier = max($dueTier, (int) $tier);
                }
            }

            if ($dueTier <= (int) ($step->reminder_tier ?? 0)) {
                continue;
            }

            $recipients = $this->recipientsForTier($flow, $step, $tiers[$dueTier]['scope'] ?? 'current');

            if ($this->option('dry-run')) {
                $this->line(sprintf(
                    '[dry-run] P%d step #%d %s (%s) -> %s',
                    $dueTier,
                    $step->sequence,
                    $flow->berita_acara?->DocNum ?? '-',
                    $step->level_label,
                    implode(';', $recipients)
                ));

                continue;
            }

            $notifier->notifyEscalation($step->fresh(), $recipients, $dueTier);

            $step->update(['reminder_tier' => $dueTier, 'reminder_count' => $step->reminder_count + 1]);
            $sent++;

            $this->line(sprintf(
                'Reminder P%d dikirim: %s -> %s',
                $dueTier,
                $flow->berita_acara?->DocNum ?? '-',
                implode(';', $recipients)
            ));
        }

        $this->info($this->option('dry-run') ? 'Dry run selesai.' : "Total reminder dikirim: {$sent}");

        return self::SUCCESS;
    }

    /**
     * Cakupan penerima ala DayLimit legacy, diambil dari chain itu sendiri:
     * - current: approver step berjalan saja (P1).
     * - current_and_next: + 1 atasan live berikutnya (P2).
     * - all_remaining: + seluruh sisa rantai live ke atas (P3).
     *
     * @return array<int,string>
     */
    private function recipientsForTier($flow, $step, string $scope): array
    {
        $live = $flow->steps
            ->where('is_skipped', false)
            ->whereNull('action')
            ->sortBy('sequence')
            ->values();

        $mails = [$step->approver_email];

        if (in_array($scope, ['current_and_next', 'all_remaining'], true)) {
            $after = $live->filter(fn ($s) => $s->sequence > $step->sequence)->values();
            $mails[] = $after->first()?->approver_email;
        }

        if ($scope === 'all_remaining') {
            $after = $live->filter(fn ($s) => $s->sequence > $step->sequence)->values();
            foreach ($after->slice(1)->values() as $s) {
                $mails[] = $s->approver_email;
            }
        }

        return array_values(array_unique(array_filter(array_map(
            fn ($e) => strtolower(trim((string) $e)),
            $mails
        ))));
    }
}
