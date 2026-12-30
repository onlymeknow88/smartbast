<?php

namespace App\Http\Controllers\CustomApproval;

use App\Http\Controllers\Controller;
use App\Models\BaAppCustomFlow;
use Illuminate\Http\Request;

/**
 * Monitoring semua flow alur approval kustom (role internal).
 */
class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(config('custom_approval.enabled'), 404);
        // Tanpa abort auth: halaman read-only, guard di ProtectedRoute.

        $flows = BaAppCustomFlow::query()
            ->with(['project', 'baApp', 'beritaAcara', 'steps'])
            ->when($request->search, function ($q, $term) {
                $q->whereHas('beritaAcara', fn ($b) => $b->where('DocNum', 'like', "%{$term}%"))
                    ->orWhereHas('project', fn ($p) => $p->where('ProjectName', 'like', "%{$term}%"));
            })
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('created_at')
            ->paginate($request->load ?? 15);

        return inertia('CustomApproval/Monitoring/index', [
            'page_settings' => [
                'title' => 'Monitoring Approval Custom',
                'subtitle' => 'Progress approval page (tanpa Power Automate)',
            ],
            'flows' => $flows,
            'statuses' => [
                BaAppCustomFlow::STATUS_PENDING_SETUP,
                BaAppCustomFlow::STATUS_IN_PROGRESS,
                BaAppCustomFlow::STATUS_APPROVED,
                BaAppCustomFlow::STATUS_REJECTED,
                BaAppCustomFlow::STATUS_CANCELLED,
            ],
            'statistics' => [
                'pending_setup' => BaAppCustomFlow::where('status', BaAppCustomFlow::STATUS_PENDING_SETUP)->count(),
                'in_progress' => BaAppCustomFlow::where('status', BaAppCustomFlow::STATUS_IN_PROGRESS)->count(),
                'approved' => BaAppCustomFlow::where('status', BaAppCustomFlow::STATUS_APPROVED)->count(),
                'rejected' => BaAppCustomFlow::where('status', BaAppCustomFlow::STATUS_REJECTED)->count(),
            ],
        ]);
    }

    public function show($id)
    {
        abort_unless(config('custom_approval.enabled'), 404);
        // Tanpa abort auth: halaman read-only, guard di ProtectedRoute.
        $flow = BaAppCustomFlow::with(['project.vendor', 'baApp', 'beritaAcara', 'steps', 'flow'])
            ->findOrFail($id);

        return inertia('CustomApproval/Monitoring/show', [
            'page_settings' => ['title' => 'Detail Approval Custom'],
            'flow' => $flow,
        ]);
    }

    private function assertInternalUser(): void
    {
        $user = auth()->user() ?: auth('api')->user();

        abort_if(! $user, 403, 'Unauthorized');

        $type = method_exists($user, 'getLoginType') ? $user->getLoginType() : 'demo';

        abort_unless(in_array($type, ['demo', 'system-admin'], true), 403, 'Hanya role demo yang dapat mengakses.');
    }
}
