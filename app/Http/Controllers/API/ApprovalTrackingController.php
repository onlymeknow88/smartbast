<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BaApp;
use App\Models\BeritaAcara;
use App\Services\ApprovalTrackingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ApprovalTrackingController extends Controller
{
    protected $approvalTracker;

    public function __construct(ApprovalTrackingService $approvalTracker)
    {
        $this->approvalTracker = $approvalTracker;
    }

    /**
     * Submit BeritaAcara for approval
     *
     * @param Request $request
     * @param BeritaAcara $beritaAcara
     * @return JsonResponse
     */
    public function submitForApproval(Request $request, BeritaAcara $beritaAcara): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'approval_name' => 'nullable|string|max:255'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            DB::beginTransaction();

            // Update BeritaAcara status
            $beritaAcara->update([
                'DocStatus' => 'SUBMITTED'
            ]);

            // Get or create BaApp
            $baApp = $beritaAcara->beritaAcaraApp;
            if (!$baApp) {
                $baApp = BaApp::create([
                    'berita_acara_id' => $beritaAcara->id,
                    'project_id' => $beritaAcara->project_id,
                    'DocNum' => $beritaAcara->DocNum,
                    'ApprovalName' => $request->input('approval_name', 'Document Approval - ' . $beritaAcara->DocNum),
                    'ApprovalStatus' => 'PENDING'
                ]);
            }

            // Track submission and calculate approval days
            $metrics = $this->approvalTracker->trackSubmission($baApp);

            DB::commit();

            Log::info("BeritaAcara submitted for approval", [
                'berita_acara_id' => $beritaAcara->id,
                'ba_app_id' => $baApp->id,
                'doc_num' => $beritaAcara->DocNum
            ]);

            return response()->json([
                'success' => true,
                'message' => 'BeritaAcara submitted successfully for approval',
                'data' => [
                    'berita_acara_id' => $beritaAcara->id,
                    'ba_app_id' => $baApp->id,
                    'doc_num' => $beritaAcara->DocNum,
                    'approval_tracking' => [
                        'first_submitted_at' => $baApp->first_submitted_at,
                        'current_approval_days' => $metrics['total_approval_days'] ?? 0,
                        'resubmission_count' => $metrics['resubmission_count'] ?? 0,
                        'is_fully_approved' => $metrics['is_fully_approved'] ?? false,
                        'timeline' => [] // Timeline will be generated dynamically
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error("Error submitting BeritaAcara for approval", [
                'berita_acara_id' => $beritaAcara->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to submit BeritaAcara for approval',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get approval metrics for specific BaApp
     *
     * @param BaApp $baApp
     * @return JsonResponse
     */
    public function getApprovalMetrics(BaApp $baApp): JsonResponse
    {
        try {
            $summary = $this->approvalTracker->getApprovalSummary($baApp);

            return response()->json([
                'success' => true,
                'data' => $summary
            ]);

        } catch (\Exception $e) {
            Log::error("Error getting approval metrics", [
                'ba_app_id' => $baApp->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get approval metrics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get approval timeline for specific BaApp
     *
     * @param BaApp $baApp
     * @return JsonResponse
     */
    public function getApprovalTimeline(BaApp $baApp): JsonResponse
    {
        try {
            $timeline = $baApp->getFormattedTimeline();

            return response()->json([
                'success' => true,
                'data' => [
                    'ba_app_id' => $baApp->id,
                    'doc_num' => $baApp->DocNum,
                    'timeline' => $timeline,
                    'summary' => [
                        'total_days' => $baApp->total_approval_days,
                        'resubmission_count' => $baApp->resubmission_count,
                        'is_fully_approved' => $baApp->is_fully_approved
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            Log::error("Error getting approval timeline", [
                'ba_app_id' => $baApp->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get approval timeline',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Force recalculate approval metrics
     *
     * @param BaApp $baApp
     * @return JsonResponse
     */
    public function recalculateMetrics(BaApp $baApp): JsonResponse
    {
        try {
            $metrics = $this->approvalTracker->updateApprovalMetrics($baApp);

            Log::info("Approval metrics recalculated", [
                'ba_app_id' => $baApp->id,
                'metrics' => $metrics
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Approval metrics recalculated successfully',
                'data' => $metrics
            ]);

        } catch (\Exception $e) {
            Log::error("Error recalculating approval metrics", [
                'ba_app_id' => $baApp->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to recalculate approval metrics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get approval statistics for dashboard
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getApprovalStatistics(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'date_from' => 'nullable|date',
                'date_to' => 'nullable|date|after_or_equal:date_from',
                'project_id' => 'nullable|exists:projects,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $query = BaApp::whereNotNull('first_submitted_at');

            // Apply filters
            if ($request->filled('date_from')) {
                $query->where('first_submitted_at', '>=', $request->date_from);
            }

            if ($request->filled('date_to')) {
                $query->where('first_submitted_at', '<=', $request->date_to . ' 23:59:59');
            }

            if ($request->filled('project_id')) {
                $query->where('project_id', $request->project_id);
            }

            $baApps = $query->get();

            $statistics = [
                'total_documents' => $baApps->count(),
                'fully_approved' => $baApps->where('is_fully_approved', true)->count(),
                'pending_approval' => $baApps->where('is_fully_approved', false)->count(),
                'with_resubmissions' => $baApps->where('resubmission_count', '>', 0)->count(),
                'average_approval_days' => $baApps->where('is_fully_approved', true)->avg('total_approval_days'),
                'total_resubmissions' => $baApps->sum('resubmission_count'),
                'approval_rate' => $baApps->count() > 0
                    ? round(($baApps->where('is_fully_approved', true)->count() / $baApps->count()) * 100, 2)
                    : 0
            ];

            return response()->json([
                'success' => true,
                'data' => $statistics
            ]);

        } catch (\Exception $e) {
            Log::error("Error getting approval statistics", [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get approval statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
