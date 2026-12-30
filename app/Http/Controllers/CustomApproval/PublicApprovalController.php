<?php

namespace App\Http\Controllers\CustomApproval;

use App\Http\Controllers\Controller;
use App\Services\CustomApproval\FlowStateMachine;
use App\Services\CustomApproval\TokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Approval page PUBLIK (tanpa login).
 *
 * Approver membuka link dari email, melihat ringkasan, lalu Approve /
 * Reject. Token bersifat single-use dan hanya berlaku untuk
 * step yang sedang aktif.
 */
class PublicApprovalController extends Controller
{
    public function __construct(
        private TokenService $tokens,
        private FlowStateMachine $machine,
    ) {}

    /**
     * Halaman approval.
     */
    public function show(string $token)
    {
        $step = $this->tokens->findByToken($token);

        if (! $step) {
            return $this->expiredPage('Link approval tidak valid.');
        }

        $check = $this->tokens->checkUsable($step);

        if (! $check['ok']) {
            return $this->expiredPage($check['reason']);
        }

        $step->loadMissing('flow.baApp', 'flow.project.vendor', 'flow.beritaAcara');
        $flow = $step->flow;
        $project = $flow?->project;
        $beritaAcara = $flow?->beritaAcara;

        return inertia('CustomApproval/Approve/index', [
            'step' => [
                'token' => $token,
                'sequence' => $step->sequence,
                'level_label' => $step->level_label,
                'level_code' => $step->level_code,
                'is_final' => $step->is_final,
                'expires_at' => $step->token_expires_at?->toDateTimeString(),
            ],
            'flow' => [
                'status' => $flow?->status,
                'total_sequences' => $flow?->total_sequences,
                'current_sequence' => $flow?->current_sequence,
            ],
            'document' => [
                'doc_num' => $beritaAcara?->DocNum,
                'ba_type' => $beritaAcara?->BAType,
                'progress_value' => $beritaAcara?->ProgressValue,
                'work_progress' => $beritaAcara?->WorkProgressPercent,
                'project_name' => $project?->ProjectName,
                'dept_id' => $project?->DeptId,
                'vendor_name' => $project?->vendor?->VendorName,
            ],
            'history' => $flow?->steps()
                ->where('sequence', '<', $step->sequence)
                ->orderBy('sequence')
                ->get()
                ->map(fn ($s) => [
                    'level_label' => $s->level_label,
                    'approver' => $s->approver_name ?: $s->approver_email,
                    'action' => $s->action,
                    'action_at' => $s->action_at?->format('d-m-Y H:i'),
                ])->all() ?? [],
            // Rantai penuh agar approver tahu posisi + siapa berikutnya.
            // Email disamarkan kecuali milik sendiri (privasi antar approver).
            'chain' => $flow?->steps()
                ->orderBy('sequence')
                ->get()
                ->map(fn ($s) => [
                    'sequence' => $s->sequence,
                    'level_label' => $s->level_label,
                    'approver' => $s->id === $step->id
                        ? ($s->approver_name ?: $s->approver_email)
                        : ($s->approver_name ?: $this->maskEmail($s->approver_email)),
                    'action' => $s->action,
                    'action_at' => $s->action_at?->format('d-m-Y H:i'),
                    'is_current' => $s->id === $step->id,
                    'is_skipped' => (bool) $s->is_skipped,
                ])->all() ?? [],
        ]);
    }

    /**
     * Aksi approver.
     */
    public function respond(Request $request, string $token)
    {
        $step = $this->tokens->findByToken($token);

        if (! $step) {
            return response()->json(['error' => true, 'message' => 'Link approval tidak valid.'], 404);
        }

        $check = $this->tokens->checkUsable($step);

        if (! $check['ok']) {
            return response()->json(['error' => true, 'message' => $check['reason']], 422);
        }

        $validator = Validator::make($request->all(), [
            'action' => 'required|in:APP,REJ',
            'comment' => 'nullable|string|max:1000',
            'name' => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'message' => $validator->errors()->first(),
                'data' => $validator->errors(),
            ], 422);
        }

        // Reject wajib punya alasan.
        if ($request->action === 'REJ' && blank($request->comment)) {
            return response()->json([
                'error' => true,
                'message' => 'Alasan penolakan wajib diisi.',
            ], 422);
        }

        $actor = trim((string) $request->name) ?: $step->approver_email;
        $action = $request->action;

        try {
            $result = match ($action) {
                'APP' => $this->machine->approve($step, $actor, $request->comment),
                'REJ' => $this->machine->reject($step, $actor, $request->comment),
            };
        } catch (Throwable $e) {
            Log::error('CustomApproval: respond gagal', [
                'step_id' => $step->id,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => true,
                'message' => 'Terjadi kesalahan saat memproses approval. Hubungi admin.',
            ], 500);
        }

        return response()->json([
            'error' => false,
            'meta' => ['code' => 200, 'message' => $result['message']],
            'result' => ['outcome' => $result['outcome']],
        ]);
    }

    private function expiredPage(string $message)
    {
        return inertia('CustomApproval/Approve/Expired', [
            'message' => $message,
        ]);
    }

    /**
     * Samarkan email approver lain: j***@demo.com.
     * Approver hanya perlu tahu NAMA/level step lain, bukan email persisnya.
     */
    private function maskEmail(?string $email): string
    {
        if (! $email || ! str_contains($email, '@')) {
            return $email ?? '-';
        }

        [$local, $domain] = explode('@', $email, 2);

        return substr($local, 0, 1).'***@'.$domain;
    }
}
