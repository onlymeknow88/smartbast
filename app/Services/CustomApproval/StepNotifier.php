<?php

namespace App\Services\CustomApproval;

use App\Models\BaAppCustomFlow;
use App\Models\BaAppCustomStep;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;

/**
 * Kirim notifikasi email alur approval kustom.
 *
 * Memakai channel email (setting power_automate_email) yang sudah ada di sistem
 * untuk MENGIRIM EMAIL. Yang tidak dipakai adalah flow approval Power Automate
 * / Teams milik alur lama.
 */
class StepNotifier
{
    public function __construct(private Mailer $mailer) {}

    /**
     * Dokumen masuk PendingSetup -> kabari internal.
     */
    public function notifySetupNeeded(BaAppCustomFlow $flow): void
    {
        $flow->loadMissing('baApp', 'project', 'beritaAcara');

        $inbox = config('custom_approval.email.setup_inbox');

        if (empty($inbox)) {
            Log::warning('CustomApproval: setup inbox belum dikonfigurasi', ['flow_id' => $flow->id]);

            return;
        }

        $project = $flow->project;
        $vendor = $project?->vendor;

        $body = View::make('email.custom_approval.setup_requested', [
            'flow' => $flow,
            'project' => $project,
            'beritaAcara' => $flow->beritaAcara,
            'vendor' => $vendor,
            'setupUrl' => rtrim(config('app.url'), '/').'/custom-approval/setup',
        ])->render();

        $this->mailer->send([
            'Title' => 'Setup Reviewer Required - '.$flow->beritaAcara?->DocNum,
            'MsgBody' => $body,
            'SendTo' => $inbox,
            'SendCC' => '',
            'AttchmentPath' => '',
            'AttchmentName' => '',
        ], 'notifySetupNeeded', $flow->id);
    }

    /**
     * Undangan approval ke approver step aktif.
     */
    public function notifyApprovalRequest(BaAppCustomStep $step): void
    {
        $step->loadMissing('flow.baApp', 'flow.project.vendor', 'flow.beritaAcara');

        $flow = $step->flow;
        $project = $flow?->project;

        // Daftar seluruh approver + status tiap step agar penerima tahu
        // posisi dan progres dokumen (bukan hanya step miliknya).
        $chain = $flow
            ? $flow->steps()->orderBy('sequence')->get(['sequence', 'level_label', 'approver_email', 'approver_name', 'action', 'action_at', 'is_skipped'])
            : collect();

        $body = View::make('email.custom_approval.approval_request', [
            'step' => $step,
            'flow' => $flow,
            'project' => $project,
            'beritaAcara' => $flow?->beritaAcara,
            'vendor' => $project?->vendor,
            'url' => $step->approvalUrl(),
            'expiresAt' => $step->token_expires_at,
            'chain' => $chain,
        ])->render();

        $this->mailer->send([
            'Title' => 'Approval Request - '.($flow?->beritaAcara?->DocNum ?? 'BAPP/BAST'),
            'MsgBody' => $body,
            'SendTo' => $step->approver_email,
            'SendCC' => '',
            'AttchmentPath' => '',
            'AttchmentName' => '',
        ], 'notifyApprovalRequest', $step->id);

        $step->update(['notified_at' => now(), 'reminder_count' => $step->reminder_count + 1]);
    }

    /**
     * Reminder On Progress ke approver yang sama.
     */
    public function notifyOnProgress(BaAppCustomStep $step): void
    {
        $step->loadMissing('flow.baApp', 'flow.project.vendor', 'flow.beritaAcara');

        $body = View::make('email.custom_approval.on_progress_reminder', [
            'step' => $step,
            'flow' => $step->flow,
            'project' => $step->flow?->project,
            'beritaAcara' => $step->flow?->beritaAcara,
            'vendor' => $step->flow?->project?->vendor,
            'url' => $step->approvalUrl(),
        ])->render();

        $this->mailer->send([
            'Title' => 'Reminder Approval - '.($step->flow?->beritaAcara?->DocNum ?? 'BAPP/BAST'),
            'MsgBody' => $body,
            'SendTo' => $step->approver_email,
            'SendCC' => '',
            'AttchmentPath' => '',
            'AttchmentName' => '',
        ], 'notifyOnProgress', $step->id);
    }

    /**
     * Reminder eskalasi P1/P2/P3 ala DayLimit legacy: semakin tinggi tier,
     * semakin ke atas rantai yang ikut menerima (agar atasan menindaklanjuti
     * bawahan yang belum merespons).
     *
     * @param  array<int,string>  $recipients
     */
    public function notifyEscalation(BaAppCustomStep $step, array $recipients, int $tier): void
    {
        $step->loadMissing('flow.baApp', 'flow.project.vendor', 'flow.beritaAcara');

        $recipients = array_values(array_unique(array_filter(array_map(
            fn ($e) => strtolower(trim((string) $e)),
            $recipients
        ))));

        if (empty($recipients)) {
            Log::warning('CustomApproval: eskalasi tanpa penerima', [
                'step_id' => $step->id,
                'tier' => $tier,
            ]);

            return;
        }

        $body = View::make('email.custom_approval.on_progress_reminder', [
            'step' => $step,
            'flow' => $step->flow,
            'project' => $step->flow?->project,
            'beritaAcara' => $step->flow?->beritaAcara,
            'vendor' => $step->flow?->project?->vendor,
            'url' => $step->approvalUrl(),
            'tier' => $tier,
        ])->render();

        $this->mailer->send([
            'Title' => "Reminder P{$tier} Approval - ".($step->flow?->beritaAcara?->DocNum ?? 'BAPP/BAST'),
            'MsgBody' => $body,
            'SendTo' => implode(';', $recipients),
            'SendCC' => '',
            'AttchmentPath' => '',
            'AttchmentName' => '',
        ], "notifyEscalationP{$tier}", $step->id);
    }

    public function notifyApproved(BaAppCustomFlow $flow, array $finalizeResult): void
    {
        $flow->loadMissing('baApp', 'project.vendor', 'beritaAcara');

        $recipients = $flow->steps()
            ->where('action', BaAppCustomStep::ACTION_APP)
            ->pluck('approver_email')
            ->filter()
            ->unique()
            ->values();

        $vendorEmail = trim((string) ($flow->project?->vendor?->Email ?? ''));
        $sendTo = $vendorEmail ?: ($recipients->first() ?: config('custom_approval.email.setup_inbox'));
        $sendCc = $vendorEmail ? $recipients->implode(';') : $recipients->slice(1)->implode(';');

        $body = View::make('email.custom_approval.flow_approved', [
            'flow' => $flow,
            'project' => $flow->project,
            'beritaAcara' => $flow->beritaAcara,
            'vendor' => $flow->project?->vendor,
            'steps' => $flow->steps()->get(),
            'finalize' => $finalizeResult,
            'documentUrl' => rtrim(config('app.url'), '/').'/custom-approval/monitoring',
        ])->render();

        if (empty($sendTo)) {
            Log::warning('CustomApproval: tidak ada penerima email notifikasi approved', ['flow_id' => $flow->id]);

            return;
        }

        $this->mailer->send([
            'Title' => 'BAPP/BAST Approved - '.($flow->beritaAcara?->DocNum ?? ''),
            'MsgBody' => $body,
            'SendTo' => $sendTo,
            'SendCC' => $sendCc,
            'AttchmentPath' => $finalizeResult['attachment_path'] ?? '',
            'AttchmentName' => $finalizeResult['attachment_name'] ?? '',
        ], 'notifyApproved', $flow->id);
    }

    public function notifyRejected(BaAppCustomFlow $flow, ?string $reason): void
    {
        $flow->loadMissing('baApp', 'project.vendor', 'beritaAcara');

        $recipients = $flow->steps()
            ->where('action', BaAppCustomStep::ACTION_APP)
            ->pluck('approver_email')
            ->filter()->unique()->values();

        $vendorEmail = trim((string) ($flow->project?->vendor?->Email ?? ''));
        $sendTo = $vendorEmail ?: ($recipients->first() ?: config('custom_approval.email.setup_inbox'));
        $sendCc = $vendorEmail ? $recipients->implode(';') : $recipients->slice(1)->implode(';');

        $body = View::make('email.custom_approval.flow_rejected', [
            'flow' => $flow,
            'project' => $flow->project,
            'beritaAcara' => $flow->beritaAcara,
            'vendor' => $flow->project?->vendor,
            'reason' => $reason,
        ])->render();

        if (empty($sendTo)) {
            Log::warning('CustomApproval: tidak ada penerima email notifikasi rejected', ['flow_id' => $flow->id]);

            return;
        }

        $this->mailer->send([
            'Title' => 'BAPP/BAST Rejected - '.($flow->beritaAcara?->DocNum ?? ''),
            'MsgBody' => $body,
            'SendTo' => $sendTo,
            'SendCC' => $sendCc,
            'AttchmentPath' => '',
            'AttchmentName' => '',
        ], 'notifyRejected', $flow->id);
    }
}
