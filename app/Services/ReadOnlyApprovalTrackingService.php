<?php

namespace App\Services;

use App\Models\BaApp;
use App\Models\BaAppWf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ReadOnlyApprovalTrackingService
{
    /**
     * Get approval summary statistics (READ ONLY - NEVER updates database)
     *
     * @param BaApp $baApp
     * @return array
     */
    public function getApprovalSummary(BaApp $baApp): array
    {
        // STRICTLY READ-ONLY - Never modify database
        return [
            'document_info' => [
                'doc_num' => $baApp->DocNum,
                'approval_name' => $baApp->ApprovalName,
                'status' => $baApp->ApprovalStatus,
                'project_name' => $baApp->project->ProjectName ?? 'N/A'
            ],
            'approval_metrics' => [
                'first_submitted_at' => $baApp->first_submitted_at ?
                    Carbon::parse($baApp->first_submitted_at)->format('Y-m-d H:i:s') : null,
                'final_approved_at' => $baApp->final_approved_at ?
                    Carbon::parse($baApp->final_approved_at)->format('Y-m-d H:i:s') : null,
                'total_approval_days' => $baApp->total_approval_days ?? 0,
                'resubmission_count' => $baApp->resubmission_count ?? 0,
                'is_fully_approved' => (bool) $baApp->is_fully_approved,
                'current_days_pending' => $baApp->first_submitted_at && !$baApp->is_fully_approved
                    ? now()->diffInDays(Carbon::parse($baApp->first_submitted_at))
                    : 0
            ],
            'timeline' => []  // Timeline will be generated dynamically from workflows
        ];
    }

    /**
     * Get project approval tracking data (READ ONLY)
     *
     * @param \App\Models\Project $project
     * @return array
     */
    public function getProjectApprovalTracking($project): array
    {
        $approvalTrackingData = [];
        $totalDocuments = 0;
        $approvedDocuments = 0;
        $pendingApprovals = 0;
        $totalResubmissions = 0;
        $totalApprovalDays = 0;

        foreach ($project->beritaAcara as $beritaAcara) {
            if ($beritaAcara->beritaAcaraApp) {
                $baApp = $beritaAcara->beritaAcaraApp;
                $totalDocuments++;

                // Get approval summary (READ ONLY)
                $approvalSummary = $this->getApprovalSummary($baApp);

                $approvalTrackingData[] = [
                    'berita_acara_id' => $beritaAcara->id,
                    'doc_num' => $beritaAcara->DocNum,
                    'ba_type' => $beritaAcara->BAType,
                    'doc_status' => $beritaAcara->DocStatus,
                    'progress_percent' => $beritaAcara->WorkProgressPercent,
                    'progress_value' => $beritaAcara->ProgressValue,
                    'approval_tracking' => $approvalSummary
                ];

                // Calculate summary stats
                if ($approvalSummary['approval_metrics']['is_fully_approved']) {
                    $approvedDocuments++;
                } else {
                    $pendingApprovals++;
                }

                $totalResubmissions += $approvalSummary['approval_metrics']['resubmission_count'] ?? 0;
                $totalApprovalDays += $approvalSummary['approval_metrics']['total_approval_days'] ?? 0;
            }
        }

        $averageApprovalDays = $totalDocuments > 0 ? ($totalApprovalDays / $totalDocuments) : 0;

        return [
            'project_id' => $project->id,
            'project_name' => $project->ProjectName,
            'documents' => $approvalTrackingData,
            'summary' => [
                'total_documents' => $totalDocuments,
                'approved_documents' => $approvedDocuments,
                'pending_approvals' => $pendingApprovals,
                'total_resubmissions' => $totalResubmissions,
                'average_approval_days' => $averageApprovalDays
            ]
        ];
    }
}
