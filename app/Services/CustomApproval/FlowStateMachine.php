<?php

namespace App\Services\CustomApproval;

use App\Models\BaApp;
use App\Models\BaAppCustomFlow;
use App\Models\BaAppCustomStep;
use App\Models\BeritaAcara;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Transisi status alur approval kustom.
 *
 * Semua perpindahan status terjadi di sini supaya tidak ada tempat lain yang
 * menulis ke ba_app_custom_flows / ba_app_custom_steps untuk status utama.
 *
 * PENTING: tabel ba_app_wfs TIDAK pernah disentuh di service ini.
 */
class FlowStateMachine
{
    public function __construct(
        private TokenService $tokens,
        private StepNotifier $notifier,
        private ?CustomApprovalFinalizer $finalizer = null,
    ) {}

    /**
     * Dipanggil saat vendor submit dokumen pada project ber-alur kustom.
     */
    public function initiate(BaApp $baApp, Project $project, ChainBuilder $builder): ?BaAppCustomFlow
    {
        if (! $project->usesCustomApprovalFlow()) {
            return null;
        }

        // Idempoten: dokumen hanya punya satu flow custom.
        if ($existing = BaAppCustomFlow::where('ba_app_id', $baApp->id)->first()) {
            return $existing;
        }

        $flow = $builder->createFlow($baApp, $project, ChainBuilder::flowIdForProject($project));

        $baApp->update([
            'approval_mode' => 'CUSTOM',
            'custom_flow_id' => $flow->id,
            'ApprovalStatus' => BaAppCustomFlow::baAppStatusFor(BaAppCustomFlow::STATUS_PENDING_SETUP),
        ]);

        BeritaAcara::where('id', $baApp->berita_acara_id)
            ->update(['DocStatus' => BaAppCustomFlow::docStatusFor(BaAppCustomFlow::STATUS_PENDING_SETUP)]);

        $this->notifier->notifySetupNeeded($flow);

        Log::info('CustomApproval: flow initiated', [
            'ba_app_id' => $baApp->id,
            'flow_id' => $flow->id,
        ]);

        return $flow;
    }

    /**
     * Aktifkan chain setelah setup selesai: terbitkan token step pertama,
     * kirim email approval, dan selaraskan status legacy (ba_apps/berita_acaras).
     *
     * Tanpa ini, approver pertama tidak pernah menerima link (token null).
     */
    public function start(BaAppCustomFlow $flow): ?BaAppCustomStep
    {
        $flow = $flow->fresh();

        $step = $flow?->activeStep();

        if (! $step) {
            return null;
        }

        if (! $step->token) {
            $step = $this->tokens->issue($step);
        }

        $this->syncLegacyStatuses($flow);
        $this->notifier->notifyApprovalRequest($step);

        return $step;
    }

    /**
     * Approve step aktif. Bila step ini is_final, selesaikan flow.
     */
    public function approve(BaAppCustomStep $step, string $actor, ?string $comment = null): array
    {
        $flow = $step->flow;

        if ($step->is_final) {
            return $this->complete($flow, $step, $actor, $comment);
        }

        return DB::transaction(function () use ($flow, $step, $actor, $comment) {
            $this->markResponded($step, BaAppCustomStep::ACTION_APP, $actor, $comment);
            $this->tokens->revoke($step);

            $next = $flow->nextStep();

            if (! $next) {
                // Tidak ada step tersisa: perlakukan sebagai selesai.
                return $this->complete($flow, $step, $actor, $comment);
            }

            $flow->update([
                'current_sequence' => $next->sequence,
                'UpdatedBy' => $actor,
            ]);

            // Selaraskan ba_apps/berita_acaras tiap perpindahan step supaya
            // chip status vendor tetap 'OnProgress'/'Submit'.
            $this->syncLegacyStatuses($flow);

            $next = $this->tokens->issue($next);
            $this->notifier->notifyApprovalRequest($next);

            return [
                'outcome' => 'advanced',
                'next_step' => $next,
                'message' => "Disetujui. Permintaan approval dikirim ke {$next->approver_email}.",
            ];
        });
    }

    /**
     * Reject: flow berhenti di step ini.
     */
    public function reject(BaAppCustomStep $step, string $actor, ?string $comment = null): array
    {
        $flow = $step->flow;

        return DB::transaction(function () use ($flow, $step, $actor, $comment) {
            $this->markResponded($step, BaAppCustomStep::ACTION_REJ, $actor, $comment);
            $this->tokens->revoke($step);

            $flow->update([
                'status' => BaAppCustomFlow::STATUS_REJECTED,
                'rejection_reason' => $comment,
                'completed_at' => now(),
                'UpdatedBy' => $actor,
            ]);

            $this->syncLegacyStatuses($flow);
            $this->notifier->notifyRejected($flow->fresh(), $comment);

            return [
                'outcome' => 'rejected',
                'message' => 'Dokumen ditolak. Vendor dan approver sudah diberi tahu.',
            ];
        });
    }

    /**
     * Batalkan flow (dokumen dihapus vendor).
     */
    public function cancel(BaAppCustomFlow $flow, string $actor): void
    {
        DB::transaction(function () use ($flow, $actor) {
            foreach ($flow->steps()->whereNotNull('token')->get() as $step) {
                $this->tokens->revoke($step);
            }

            $flow->update([
                'status' => BaAppCustomFlow::STATUS_CANCELLED,
                'UpdatedBy' => $actor,
            ]);

            $this->syncLegacyStatuses($flow);
        });
    }

    /**
     * Selesaikan flow: set status, generate PDF, upload SharePoint, email vendor.
     */
    private function complete(BaAppCustomFlow $flow, BaAppCustomStep $step, string $actor, ?string $comment = null): array
    {
        DB::transaction(function () use ($flow, $step, $actor, $comment) {
            $this->markResponded($step, BaAppCustomStep::ACTION_APP, $actor, $comment);
            $this->tokens->revoke($step);

            $flow->update([
                'status' => BaAppCustomFlow::STATUS_APPROVED,
                'completed_at' => now(),
                'UpdatedBy' => $actor,
            ]);

            $this->syncLegacyStatuses($flow);
        });

        $flow = $flow->fresh();

        // Finalisasi di luar transaksi: PDF + SharePoint bisa lama.
        $result = $this->finalizer?->finalize($flow) ?? ['ok' => false, 'message' => 'Finalizer tidak tersedia.'];

        $this->notifier->notifyApproved($flow, $result);

        Log::info('CustomApproval: flow approved', [
            'flow_id' => $flow->id,
            'pdf' => $result['ok'] ?? false,
        ]);

        return [
            'outcome' => 'approved',
            'message' => ($result['ok'] ?? false)
                ? 'Dokumen disetujui. PDF final telah dibuat dan vendor sudah diberi tahu.'
                : 'Dokumen disetujui, tetapi pembuatan PDF final bermasalah: '.($result['message'] ?? 'tidak diketahui'),
        ];
    }

    private function markResponded(BaAppCustomStep $step, string $action, string $actor, ?string $comment): void
    {
        $step->update([
            'action' => $action,
            'action_at' => now(),
            'action_by' => $actor,
            'comment' => $comment ?: $step->comment,
            'responded_at' => now(),
            'UpdatedBy' => $actor,
        ]);
    }

    /**
     * Selaraskan status ke tabel existing supaya dashboard vendor & filter lama
     * tetap bekerja. TIDAK menyentuh ba_app_wfs.
     */
    private function syncLegacyStatuses(BaAppCustomFlow $flow): void
    {
        $flow->loadMissing('baApp');

        if ($flow->baApp) {
            $flow->baApp->update([
                // approval_mode diset di sini juga, bukan hanya di initiate(),
                // supaya konsisten walau flow dibuat lewat jalur lain.
                'approval_mode' => 'CUSTOM',
                'custom_flow_id' => $flow->id,
                'ApprovalStatus' => BaAppCustomFlow::baAppStatusFor($flow->status),
                'is_fully_approved' => $flow->status === BaAppCustomFlow::STATUS_APPROVED,
                'final_approved_at' => $flow->status === BaAppCustomFlow::STATUS_APPROVED ? now() : null,
                'UpdatedBy' => 'SYS',
            ]);
        }

        if ($flow->berita_acara_id) {
            BeritaAcara::where('id', $flow->berita_acara_id)
                ->update(['DocStatus' => BaAppCustomFlow::docStatusFor($flow->status)]);
        }
    }
}
