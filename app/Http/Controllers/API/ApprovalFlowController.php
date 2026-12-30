<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\MasterApprovalFlow;
use App\Models\Project;
use App\Services\CustomApproval\ChainBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * API untuk dropdown "Alur Approval" di form Project create/edit.
 *
 * Frontend (form Create/Edit) memanggil API ini via axios, bukan lewat
 * Inertia props. Alasannya: props Inertia mudah tidak sampai (sharing,
 * urutan render, bundle stale) sehingga panel konfigurasi tidak pernah
 * muncul. Dengan axios, form selalu mendapat kebenaran langsung dari server.
 */
class ApprovalFlowController extends Controller
{
    /**
     * Daftar flow + flag + id custom. Dipanggil saat modal form dibuka.
     */
    public function index()
    {
        $flows = MasterApprovalFlow::select('id', 'flow_code', 'flow_name', 'is_custom')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $custom = $flows->firstWhere('is_custom', true);

        return response()->json([
            'error' => false,
            'meta' => ['code' => 200, 'status' => 'success'],
            'result' => [
                'enabled' => AppSetting::isCustomApprovalEnabled(),
                'trigger_project_filter' => config('custom_approval.trigger_project_filter', 'Other'),
                'custom_flow_id' => $custom?->id,
                'flows' => $flows,
            ],
        ]);
    }

    /**
     * Preview chain 5 slot untuk (DeptId, flow_id).
     *
     * Slot orchart di-resolve di SERVER (sumber kebenaran vw_orchartapproval),
     * jadi frontend tinggal tampilkan tanpa logika pencocokan sendiri.
     */
    public function preview(Request $request, ChainBuilder $builder)
    {
        $validator = Validator::make($request->all(), [
            'dept_id' => 'required|string|max:20',
            'flow_id' => 'required|integer|exists:master_approval_flows,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'message' => $validator->errors()->first(),
                'data' => $validator->errors(),
            ], 422);
        }

        if (! AppSetting::isCustomApprovalEnabled()) {
            return response()->json([
                'error' => true,
                'message' => 'Alur approval kustom sedang dinonaktifkan.',
                'data' => null,
            ], 403);
        }

        $flow = MasterApprovalFlow::findOrFail($request->flow_id);

        if (! $flow->is_custom) {
            return response()->json([
                'error' => true,
                'message' => 'Flow ini bukan alur kustom.',
            ], 422);
        }

        $project = new Project([
            'DeptId' => $request->dept_id,
            // ChainBuilder::preview memilih template lewat approval_flow_id,
            // jadi set eksplisit agar sesuai flow yang dipilih user.
            'approval_flow_id' => $flow->id,
        ]);

        // Preview tidak melempar untuk slot orchart yang kosong (hanya warning
        // per slot). Yang melempar hanya bila template CUSTOM_OTHER hilang.
        try {
            $rows = $builder->preview($project, (array) $request->input('custom_manual', []));
        } catch (\RuntimeException $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 422);
        }

        // ChainBuilder::preview melempar RuntimeException bila Director hilang.
        return response()->json([
            'error' => false,
            'meta' => ['code' => 200, 'status' => 'success'],
            'result' => [
                'dept_id' => $request->dept_id,
                'flow_id' => $flow->id,
                'flow_name' => $flow->flow_name,
                'slots' => $rows,
            ],
        ]);
    }
}
