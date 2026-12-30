<?php

namespace App\Http\Controllers\CustomApproval;

use App\Http\Controllers\Controller;
use App\Models\BaAppCustomFlow;
use App\Services\CustomApproval\ChainBuilder;
use App\Services\CustomApproval\OrchartResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * Halaman internal (role demo) untuk mengisi reviewer manual & memulai chain.
 *
 * Sengaja TIDAK dipasang di Modules\ProjectVendor dan TIDAK memakai public URL.
 */
class SetupController extends Controller
{
    public function __construct(
        private ChainBuilder $chainBuilder,
        private OrchartResolver $orchart,
        private \App\Services\CustomApproval\FlowStateMachine $machine,
        private \App\Services\CustomApproval\TokenService $tokens,
    ) {}

    /**
     * Daftar dokumen yang menunggu setup reviewer.
     */
    public function index(Request $request)
    {
        abort_unless(config('custom_approval.enabled'), 404);
        // Tanpa abort auth (lihat ProcurementProjectController@index):
        // guard ditegakkan di store/resend/suggestions + ProtectedRoute.

        $flows = BaAppCustomFlow::query()
            ->with(['project', 'baApp', 'beritaAcara', 'steps'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("CASE status WHEN 'PendingSetup' THEN 0 WHEN 'InProgress' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate($request->load ?? 15);

        $pendingCount = BaAppCustomFlow::where('status', BaAppCustomFlow::STATUS_PENDING_SETUP)->count();

        return inertia('CustomApproval/Setup/index', [
            'page_settings' => [
                'title' => 'Setup Approval Custom',
                'subtitle' => 'Dokumen menunggu penentuan reviewer (DeptHead 2 / DivHead 2)',
            ],
            'flows' => $flows,
            'pending_count' => $pendingCount,
            'flag_enabled' => true,
        ]);
    }

    /**
     * Detail satu flow + chain preview.
     */
    public function show(Request $request, $id)
    {
        abort_unless(config('custom_approval.enabled'), 404);
        // Tanpa abort auth (lihat index di atas).

        $flow = BaAppCustomFlow::with(['project', 'baApp', 'beritaAcara', 'steps', 'flow'])
            ->findOrFail($id);

        $preview = [];
        $error = null;

        try {
            $preview = $this->chainBuilder->preview(
                $flow->project,
                $this->manualInput($flow, ['checker2', 'depthead2', 'divhead2'])
            );
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }

        return inertia('CustomApproval/Setup/index', [
            'page_settings' => ['title' => 'Setup Approval Custom'],
            'flows' => BaAppCustomFlow::with(['project', 'baApp', 'beritaAcara', 'steps'])
                ->where('status', BaAppCustomFlow::STATUS_PENDING_SETUP)
                ->orderByDesc('created_at')
                ->paginate(15),
            'pending_count' => BaAppCustomFlow::where('status', BaAppCustomFlow::STATUS_PENDING_SETUP)->count(),
            'flag_enabled' => true,
            'detail' => [
                'flow' => $flow,
                'preview' => $preview,
                'error' => $error,
                'setup_url' => $flow->beritaAcara
                    ? rtrim(config('app.url'), '/').'/detail-bast/'.$flow->berita_acara_id.'/'.$flow->project?->key_protect
                    : null,
            ],
        ]);
    }

    /**
     * Simpan reviewer manual + snapshot chain + kirim email step 1.
     */
    public function store(Request $request, $id)
    {
        abort_unless(config('custom_approval.enabled'), 404);
        $this->assertInternalUser();

        $validator = Validator::make($request->all(), [
            'checker2_email' => 'nullable|email|max:150',
            'depthead2_email' => 'nullable|email|max:150',
            'divhead2_email' => 'nullable|email|max:150',
            'checker2_name' => 'nullable|string|max:255',
            'depthead2_name' => 'nullable|string|max:255',
            'divhead2_name' => 'nullable|string|max:255',
        ], [], [
            'checker2_email' => 'Reviewer 2',
            'depthead2_email' => 'DeptHead 2',
            'divhead2_email' => 'DivHead 2',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'message' => $validator->errors()->first(),
                'data' => $validator->errors(),
            ], 422);
        }

        $flow = BaAppCustomFlow::with(['project.vendor', 'baApp', 'beritaAcara'])->findOrFail($id);

        if ($flow->status !== BaAppCustomFlow::STATUS_PENDING_SETUP) {
            return response()->json([
                'error' => true,
                'message' => 'Dokumen ini sudah disetup sebelumnya.',
            ], 422);
        }

        $manual = [
            'checker2' => [
                'email' => $request->checker2_email,
                'name' => $request->checker2_name,
            ],
            'depthead2' => [
                'email' => $request->depthead2_email,
                'name' => $request->depthead2_name,
            ],
            'divhead2' => [
                'email' => $request->divhead2_email,
                'name' => $request->divhead2_name,
            ],
        ];

        $vendorPic = strtolower(trim((string) ($flow->project?->vendor?->EmailPIC ?? '')));
        foreach ($manual as $slot) {
            if ($vendorPic !== '' && strtolower(trim($slot['email'])) === $vendorPic) {
                return response()->json([
                    'error' => true,
                    'message' => 'PIC vendor tidak boleh menjadi approver di chain ini.',
                ], 422);
            }
        }

        $actor = $this->actorName();

        try {
            $flow = $this->chainBuilder->snapshot($flow, $flow->project, $manual, $actor);
        } catch (RuntimeException $e) {
            return response()->json(['error' => true, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('CustomApproval: snapshot gagal', ['flow_id' => $id, 'error' => $e->getMessage()]);

            return response()->json([
                'error' => true,
                'message' => 'Terjadi kesalahan saat membuat chain approval.',
            ], 500);
        }

        $first = $this->machine->start($flow);

        return response()->json([
            'error' => false,
            'meta' => [
                'code' => 200,
                'message' => $first
                    ? "Chain dibuat ({$flow->total_sequences} level). Email approval telah dikirim ke {$first->approver_email}."
                    : 'Chain dibuat.',
            ],
            'result' => [
                'flow_id' => $flow->id,
                'status' => $flow->status,
                'total_sequences' => $flow->total_sequences,
                'first_approver' => $first?->approver_email,
                'approval_mode' => 'CUSTOM',
            ],
        ]);
    }

    /**
     * Kirim ulang email ke step aktif (mis. link kedaluwarsa).
     */
    public function resend(Request $request, $id)
    {
        abort_unless(config('custom_approval.enabled'), 404);
        $this->assertInternalUser();

        $flow = BaAppCustomFlow::with(['steps', 'project', 'beritaAcara'])->findOrFail($id);
        $step = $flow->activeStep();

        if (! $step) {
            return response()->json([
                'error' => true,
                'message' => 'Tidak ada step aktif yang bisa dikirimi ulang.',
            ], 422);
        }

        // Token baru supaya link lama (expired / sudah pernah dibuka) mati.
        $step = $this->tokens->issue($step);

        app(\App\Services\CustomApproval\StepNotifier::class)->notifyApprovalRequest($step);

        return response()->json([
            'error' => false,
            'meta' => ['code' => 200, 'message' => "Email approval dikirim ulang ke {$step->approver_email}."],
        ]);
    }

    /**
     * Saran email untuk slot manual (dari orchart_approvals).
     */
    public function suggestions(Request $request)
    {
        abort_unless(config('custom_approval.enabled'), 404);
        $this->assertInternalUser();

        return response()->json([
            'error' => false,
            'meta' => ['code' => 200],
            'result' => $this->orchart->suggestEmails((string) $request->term),
        ]);
    }

    private function manualInput(BaAppCustomFlow $flow, array $codes): array
    {
        $out = [];

        foreach ($flow->manualReviewers as $reviewer) {
            if (in_array(strtolower($reviewer->level_code), $codes, true)) {
                $out[strtolower($reviewer->level_code)] = [
                    'email' => $reviewer->approver_email,
                    'name' => $reviewer->approver_name,
                ];
            }
        }

        return $out;
    }

    /**
     * Guard role di BACKEND, bukan hanya hide di frontend.
     */
    private function assertInternalUser(): void
    {
        $user = auth()->user() ?: auth('api')->user();

        abort_if(! $user, 403, 'Unauthorized');

        $type = method_exists($user, 'getLoginType') ? $user->getLoginType() : 'demo';

        abort_unless(in_array($type, ['demo', 'system-admin'], true), 403, 'Hanya role demo yang dapat mengakses.');
    }

    private function actorName(): string
    {
        $user = auth()->user() ?: auth('api')->user();

        return $user?->name ?? 'SYS';
    }
}
