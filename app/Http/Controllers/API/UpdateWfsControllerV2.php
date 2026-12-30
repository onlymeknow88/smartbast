<?php

namespace App\Http\Controllers\API;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\BeritaAcara;
use App\Models\Project;
use App\Services\ApprovalWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Controller V2 untuk menangani update workflow approval
 * dengan clean code architecture
 */
class UpdateWfsControllerV2 extends Controller
{
    protected $workflowService;

    public function __construct(ApprovalWorkflowService $workflowService)
    {
        $this->workflowService = $workflowService;
    }

    /**
     * Update workflow status berdasarkan approval action
     */
    public function updateWfs(Request $request)
    {
        try {
            // Validasi public key
            if (!$this->validatePublicKey($request->PublicKey)) {
                return ResponseFormatter::error('Unauthorized', 401);
            }

            // Validasi dan ambil data
            $validatedData = $this->validateAndFetchData($request);
            if ($validatedData instanceof \Illuminate\Http\JsonResponse) {
                return $validatedData;
            }

            // Extract validated data
            extract($validatedData);

            // Process action berdasarkan ApproveAction
            return $this->processApprovalAction(
                $request->ApproveAction,
                $baApps,
                $baAppWfs,
                $request,
                $project,
                $beritaAcara
            );

        } catch (\Exception $e) {
            Log::error('UpdateWfs Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return ResponseFormatter::error(
                'An error occurred while processing the approval',
                500
            );
        }
    }

    /**
     * Validasi public key
     */
    private function validatePublicKey(?string $key): bool
    {
        $storedKey = setting('public_key_approval');

        return $storedKey !== '' && $key === $storedKey;
    }

    /**
     * Validasi request dan fetch data yang diperlukan
     */
    private function validateAndFetchData(Request $request)
    {
        // Ambil BaApp
        $baApps = BaApp::find($request->ApprovalId);
        if (!$baApps) {
            return ResponseFormatter::error('Approval application not found', 404);
        }

        // Ambil BeritaAcara dengan relasi
        $beritaAcara = BeritaAcara::with([
            'worksheetBa' => function ($query) {
                $query->select('berita_acara_id', 'PONum', 'Invoice');
            }
        ])->find($baApps->berita_acara_id);

        if (!$beritaAcara) {
            return ResponseFormatter::error('Berita Acara not found', 404);
        }

        // Ambil Project dengan relasi
        $project = Project::with('projectPos')->find($beritaAcara->project_id);
        if (!$project) {
            return ResponseFormatter::error('Project not found', 404);
        }

        // Ambil BaAppWf
        $baAppWfs = BaAppWf::find($request->WfId);
        if (!$baAppWfs) {
            return ResponseFormatter::error('Workflow not found', 404);
        }

        return compact('baApps', 'beritaAcara', 'project', 'baAppWfs');
    }

    /**
     * Process approval action
     */
    private function processApprovalAction(
        string $action,
        $baApps,
        $baAppWfs,
        Request $request,
        $project,
        $beritaAcara
    ) {
        switch ($action) {
            case 'ONP': // On Progress
                return $this->workflowService->handleOnProgress(
                    $baApps,
                    $baAppWfs,
                    $request,
                    $project,
                    $beritaAcara
                );

            case 'APP': // Approve
            case 'REJ': // Reject
                return $this->workflowService->handleApprovalOrRejection(
                    $baApps,
                    $baAppWfs,
                    $request,
                    $project,
                    $beritaAcara
                );

            default:
                return ResponseFormatter::error(
                    'Invalid ApproveAction. Allowed: ONP, APP, REJ',
                    400
                );
        }
    }
}
