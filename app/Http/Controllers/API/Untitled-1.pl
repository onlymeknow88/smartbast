<?php
php artisan tinker --execute="
use App\Models\BaApp;
use Carbon\Carbon;

echo \"=== Updating Approval Tracking Data (Resubmission by unique deleted_at) ===\\n\";

\$baApps = BaApp::with([
    'baAppWfs' => function(\$query) {
        \$query->whereNull('deleted_at')->orderBy('created_at');
    },
    'historyBaAppWfs' => function(\$query) {
        \$query->orderBy('deleted_at');
    }
])->get();

\$updated = 0;
\$processed = 0;

foreach (\$baApps as \$baApp) {
    \$processed++;
    echo \"Processing BaApp ID: {\$baApp->id} - {\$baApp->DocNum}\\n\";

    \$workflows = \$baApp->baAppWfs;
    if (\$workflows->isEmpty()) {
        echo \"  No workflows found, skipping\\n\";
        continue;
    }

    // Calculate first submitted date (earliest workflow)
    \$firstWorkflow = \$workflows->first();
    \$firstSubmitted = \$firstWorkflow->created_at ?: \$firstWorkflow->DateSend;

    // Calculate if fully approved
    \$approvedCount = \$workflows->where('Action', 'APP')->count();
    \$rejectedCount = \$workflows->where('Action', 'REJ')->count();
    \$totalWorkflows = \$workflows->count();
    \$isFullyApproved = (\$approvedCount == \$totalWorkflows && \$rejectedCount == 0) || \$baApp->ApprovalStatus === 'Approved';

    // Calculate final approved date
    \$finalApprovedAt = null;
    if (\$isFullyApproved) {
        \$lastApproved = \$workflows->where('Action', 'APP')->last();
        \$finalApprovedAt = \$lastApproved ? (\$lastApproved->ActionDate ?: \$lastApproved->created_at) : null;
    }

    // Calculate total approval days
    \$totalDays = 0;
    if (\$finalApprovedAt && \$firstSubmitted) {
        \$start = Carbon::parse(\$firstSubmitted);
        \$end = Carbon::parse(\$finalApprovedAt);
        \$totalDays = \$start->diffInDays(\$end);
    }

    // Calculate resubmission count by unique deleted_at
    \$resubmissionCount = \$baApp->historyBaAppWfs
        ->whereNotNull('deleted_at')
        ->pluck('deleted_at')
        ->unique()
        ->count();

    // Build approval timeline
    \$timeline = [];
    foreach (\$workflows as \$index => \$wf) {
        \$wfDate = \$wf->ActionDate ?: \$wf->created_at;
        \$daysTaken = 0;

        if (\$index > 0 && \$wfDate) {
            \$prevDate = \$workflows[\$index - 1]->ActionDate ?: \$workflows[\$index - 1]->created_at;
            if (\$prevDate) {
                \$daysTaken = Carbon::parse(\$prevDate)->diffInDays(Carbon::parse(\$wfDate));
            }
        }

        \$timeline[] = [
            'level' => \$wf->ApprovalLevel,
            'approver' => \$wf->Approver,
            'approver_name' => \$wf->ApproverName,
            'action' => \$wf->Action,
            'date' => \$wfDate,
            'comment' => \$wf->Comment,
            'days_taken' => \$daysTaken
        ];
    }

    // Update the BaApp record
    \$updateData = [
        'first_submitted_at' => \$firstSubmitted,
        'final_approved_at' => \$finalApprovedAt,
        'total_approval_days' => \$totalDays,
        'resubmission_count' => \$resubmissionCount,
        'is_fully_approved' => \$isFullyApproved
    ];

    \$baApp->update(\$updateData);
    \$updated++;

    echo \"  Updated: First: \" . (\$firstSubmitted ?? 'N/A') . \", Days: \$totalDays, Approved: \" . (\$isFullyApproved ? 'Yes' : 'No') . \", Resubmission: {\$resubmissionCount}\\n\";
}

echo \"\\n=== Summary ===\\n\";
echo \"Processed: \$processed BaApps\\n\";
echo \"Updated: \$updated BaApps\\n\";
"
