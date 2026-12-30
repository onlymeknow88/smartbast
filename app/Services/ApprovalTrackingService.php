<?php

namespace App\Services;

use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\MasterMatrixApproval;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ApprovalTrackingService
{
    /**
     * Track approval when BeritaAcara is submitted
     *
     * @param BaApp $baApp
     * @return array
     */
    public function trackSubmission(BaApp $baApp): array
    {
        try {
            // Set first submission timestamp if not already set
            if (!$baApp->first_submitted_at) {
                $update = ['first_submitted_at' => now()];
                if ($baApp->ApprovalStatus !== 'Waiting') {
                    $update['ApprovalStatus'] = 'PENDING';
                }
                $baApp->update($update);

                Log::info("First submission tracked for BaApp ID: {$baApp->id}");
            }

            return $this->updateApprovalMetrics($baApp);
        } catch (\Exception $e) {
            Log::error("Error tracking submission for BaApp ID: {$baApp->id}. Error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update approval metrics when workflow changes
     *
     * @param BaApp $baApp
     * @return array
     */
    public function updateApprovalMetrics(BaApp $baApp): array
    {
        try {
            $workflows = $baApp->baAppWfs()
                ->whereNotNull('ActionDate')
                ->whereNull('deleted_at')
                ->orderBy('created_at')
                ->get();

            if ($workflows->isEmpty()) {
                return [
                    'total_approval_days' => null,
                    'final_approved_at' => null,
                    'resubmission_count' => 0,
                    'is_fully_approved' => false
                ];
            }

            // Calculate metrics
            $metrics = $this->calculateMetrics($baApp, $workflows);

            // Update BaApp with calculated metrics
            $baApp->update($metrics);

            Log::info("Approval metrics updated for BaApp ID: {$baApp->id}", $metrics);

            return $metrics;
        } catch (\Exception $e) {
            Log::error("Error updating approval metrics for BaApp ID: {$baApp->id}. Error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Calculate approval metrics based on workflows
     *
     * @param BaApp $baApp
     * @param \Illuminate\Database\Eloquent\Collection $workflows
     * @return array
     */
    private function calculateMetrics(BaApp $baApp, $workflows): array
    {
        $firstSubmission = $baApp->first_submitted_at ?: $workflows->first()->created_at;
        $resubmissions = $workflows->where('Action', 'REJECT')->count();

        // Check if fully approved
        $isFullyApproved = $this->isFullyApproved($baApp, $workflows);
        $lastApproval = $workflows->where('Action', 'APPROVE')->last();

        $totalDays = null;
        $finalApprovedAt = null;

        if ($isFullyApproved && $lastApproval) {
            $finalApprovedAt = $lastApproval->ActionDate;
            $totalDays = Carbon::parse($firstSubmission)->diffInDays(Carbon::parse($finalApprovedAt));
        } else if ($baApp->first_submitted_at) {
            // Calculate current pending days
            $totalDays = Carbon::parse($firstSubmission)->diffInDays(now());
        }

        return [
            'total_approval_days' => $totalDays,
            'final_approved_at' => $finalApprovedAt,
            'resubmission_count' => $resubmissions,
            'is_fully_approved' => $isFullyApproved
        ];
    }

    /**
     * Check if document is fully approved
     *
     * @param BaApp $baApp
     * @param \Illuminate\Database\Eloquent\Collection $workflows
     * @return bool
     */
    private function isFullyApproved(BaApp $baApp, $workflows): bool
    {
        try {
            $requiredLevels = $this->getRequiredApprovalLevels($baApp);
            $approvedLevels = $workflows->where('Action', 'APPROVE')
                ->pluck('ApprovalLevel')
                ->unique()
                ->toArray();

            // Check if all required levels have been approved
            $allLevelsApproved = empty(array_diff($requiredLevels, $approvedLevels));

            // Check if there are no pending rejections
            $hasActiveRejection = $workflows->where('Action', 'REJECT')
                ->sortByDesc('created_at')
                ->first();

            if ($hasActiveRejection) {
                // Check if there's an approval after the last rejection
                $lastRejectionDate = Carbon::parse($hasActiveRejection->created_at);
                $approvalAfterRejection = $workflows->where('Action', 'APPROVE')
                    ->filter(function($workflow) use ($lastRejectionDate) {
                        return Carbon::parse($workflow->created_at)->gt($lastRejectionDate);
                    });

                return $allLevelsApproved && $approvalAfterRejection->isNotEmpty();
            }

            return $allLevelsApproved;
        } catch (\Exception $e) {
            Log::error("Error checking if fully approved for BaApp ID: {$baApp->id}. Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get required approval levels based on project value and type
     *
     * @param BaApp $baApp
     * @return array
     */
    private function getRequiredApprovalLevels(BaApp $baApp): array
    {
        try {
            $project = $baApp->project;
            if (!$project) {
                return ['Level1']; // Default minimal approval
            }

            $projectValue = $project->ProjectValue ?? 0;

            // Get approval matrix from database
            $matrixApprovals = MasterMatrixApproval::where('MinValue', '<=', $projectValue)
                ->where('MaxValue', '>=', $projectValue)
                ->orderBy('Level')
                ->pluck('Level')
                ->toArray();

            if (empty($matrixApprovals)) {
                // Fallback logic based on project value ranges
                if ($projectValue <= 100000000) { // 100M
                    return ['Level1'];
                } elseif ($projectValue <= 500000000) { // 500M
                    return ['Level1', 'Level2'];
                } else {
                    return ['Level1', 'Level2', 'Level3'];
                }
            }

            return $matrixApprovals;
        } catch (\Exception $e) {
            Log::error("Error getting required approval levels for BaApp ID: {$baApp->id}. Error: " . $e->getMessage());
            return ['Level1']; // Default fallback
        }
    }

    /**
     * Get approval summary statistics (READ ONLY - does not update)
     *
     * @param BaApp $baApp
     * @return array
     */
    public function getApprovalSummary(BaApp $baApp): array
    {
        // Just read the existing data, don't update it
        return [
            'document_info' => [
                'doc_num' => $baApp->DocNum,
                'approval_name' => $baApp->ApprovalName,
                'status' => $baApp->ApprovalStatus,
                'project_name' => $baApp->project->ProjectName ?? 'N/A'
            ],
            'approval_metrics' => [
                'first_submitted_at' => $baApp->first_submitted_at,
                'final_approved_at' => $baApp->final_approved_at,
                'total_approval_days' => $baApp->total_approval_days,
                'resubmission_count' => $baApp->resubmission_count,
                'is_fully_approved' => $baApp->is_fully_approved,
                'current_days_pending' => $baApp->first_submitted_at && !$baApp->is_fully_approved
                    ? now()->diffInDays($baApp->first_submitted_at)
                    : 0
            ],
            'timeline' => $baApp->getFormattedTimeline()
        ];
    }

    /**
     * Manually recalculate and update approval metrics for a specific BaApp
     *
     * @param BaApp $baApp
     * @return array
     */
    public function recalculateMetrics(BaApp $baApp): array
    {
        return $this->updateApprovalMetrics($baApp);
    }

    /**
     * Get approval summary and force update metrics
     *
     * @param BaApp $baApp
     * @return array
     */
    public function getApprovalSummaryWithUpdate(BaApp $baApp): array
    {
        // Force update the metrics before returning
        $this->updateApprovalMetrics($baApp);

        return $this->getApprovalSummary($baApp);
    }
}
