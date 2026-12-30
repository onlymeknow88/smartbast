<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use App\Services\ApprovalTrackingService;

class BaApp extends Model
{
    protected $guarded = [];

    protected $attributes = [
        'resubmission_count' => 0,
    ];

    protected $casts = [
        'first_submitted_at' => 'datetime',
        'final_approved_at' => 'datetime',
        'is_fully_approved' => 'boolean'
    ];

    public function baAppWfs()
    {
        return $this->hasMany(BaAppWf::class)->whereNull('deleted_at');
    }

    public function customFlow()
    {
        return $this->hasOne(BaAppCustomFlow::class, 'ba_app_id');
    }

    public function customSteps()
    {
        return $this->hasMany(BaAppCustomStep::class, 'ba_app_id')->orderBy('sequence');
    }

    /**
     * Format custom steps to match standard baAppWfs schema.
     */
    public function getFormattedCustomSteps()
    {
        return $this->customSteps->map(function ($step) {
            $action = $step->action;
            $approverName = $step->approver_name ?: ($step->action_by ?: null);
            $actionDate = $step->action_at
                ? $step->action_at->format('Y-m-d H:i:s')
                : ($step->responded_at ? $step->responded_at->format('Y-m-d H:i:s') : null);

            return [
                'id' => $step->id,
                'ba_app_id' => $step->ba_app_id,
                'Action' => $action,
                'action' => $action,
                'ApproverName' => $approverName,
                'approver_name' => $approverName,
                'Comment' => $step->comment,
                'comment' => $step->comment,
                'DateSend' => $step->notified_at ? $step->notified_at->format('Y-m-d H:i:s') : null,
                'ActionDate' => $actionDate,
                'action_at' => $actionDate,
                'Approver' => $step->approver_email,
                'approver_email' => $step->approver_email,
                'ApprovalLevel' => $step->level_label ?: $step->level_code,
                'level_code' => $step->level_code,
                'level_label' => $step->level_label,
                'HasNameApp' => $approverName ?: '',
                'individual_approver_status' => match ($action) {
                    'APP' => 'OnTime',
                    'REJ' => 'Delayed',
                    'ONP' => 'Waiting',
                    default => 'Pending',
                },
            ];
        });
    }

    /**
     * Ensure approver workflows are unified for both standard and custom flows.
     */
    public function ensureApproversLoaded(): void
    {
        $hasWfs = $this->relationLoaded('baAppWfs') && $this->baAppWfs && $this->baAppWfs->isNotEmpty();

        if (!$hasWfs) {
            if (!$this->relationLoaded('customSteps')) {
                $this->load('customSteps');
            }
            if ($this->customSteps && $this->customSteps->isNotEmpty()) {
                $this->setRelation('baAppWfs', $this->getFormattedCustomSteps());
                $this->total_approvers = $this->customSteps->count();
                return;
            }

            if ($this->approval_mode === 'CUSTOM') {
                $preview = $this->getFormattedCustomPreview();
                if ($preview->isNotEmpty()) {
                    $this->setRelation('baAppWfs', $preview);
                    $this->total_approvers = $preview->count();
                }
            }
        }
    }

    /**
     * Build read-only preview approvers for CUSTOM flows still in PendingSetup.
     */
    private function getFormattedCustomPreview()
    {
        try {
            if (!$this->relationLoaded('project')) {
                $this->load('project');
            }
            $project = $this->project;
            if (!$project) {
                return collect();
            }

            $manual = is_array($project->custom_manual)
                ? $project->custom_manual
                : (json_decode((string) $project->custom_manual, true) ?: []);

            $rows = app(\App\Services\CustomApproval\ChainBuilder::class)->preview($project, $manual);

            return collect($rows)
                ->filter(fn ($row) => !($row['is_skipped'] ?? false) && !empty($row['approver']['email']))
                ->values()
                ->map(function ($row) {
                    $name = $row['approver']['name'] ?? null;
                    $email = $row['approver']['email'];

                    return [
                        'id' => null,
                        'ba_app_id' => $this->id,
                        'Action' => null,
                        'action' => null,
                        'ApproverName' => $name,
                        'approver_name' => $name,
                        'Comment' => null,
                        'comment' => null,
                        'DateSend' => null,
                        'ActionDate' => null,
                        'action_at' => null,
                        'Approver' => $email,
                        'approver_email' => $email,
                        'ApprovalLevel' => $row['level_label'] ?? ($row['level_code'] ?? null),
                        'level_code' => $row['level_code'] ?? null,
                        'level_label' => $row['level_label'] ?? null,
                        'HasNameApp' => $name ?: '',
                        'individual_approver_status' => 'Pending',
                    ];
                });
        } catch (\Throwable) {
            return collect();
        }
    }

    public function historyBaAppWfs()
    {
        return $this->hasMany(BaAppWf::class)->onlyTrashed();
    }

    public function project()
    {
        return $this->hasOne(Project::class, 'id','project_id');
    }

    public function beritaAcara()
    {
        return $this->belongsTo(BeritaAcara::class, 'berita_acara_id');
    }

    /**
     * Calculate total approval days including re-submissions (READ ONLY)
     *
     * @return int|null
     */
    public function calculateApprovalDaysReadOnly(): ?int
    {
        // READ ONLY - Don't modify database
        if ($this->total_approval_days !== null) {
            return $this->total_approval_days;
        }

        // If not calculated yet, return current pending days
        if ($this->first_submitted_at && !$this->is_fully_approved) {
            return Carbon::parse($this->first_submitted_at)->diffInDays(now());
        }

        return null;
    }

    /**
     * Calculate total approval days including re-submissions (UPDATES DATABASE)
     * WARNING: This method will modify the database
     *
     * @return int|null
     */
    public function calculateApprovalDays(): ?int
    {
        $service = app(ApprovalTrackingService::class);
        $metrics = $service->updateApprovalMetrics($this);

        return $metrics['total_approval_days'];
    }

    /**
     * Get current approval status with days information
     *
     * @return array
     */
    public function getApprovalStatusWithDays(): array
    {
        $currentDays = 0;

        if ($this->first_submitted_at) {
            if ($this->is_fully_approved && $this->final_approved_at) {
                $currentDays = $this->total_approval_days;
            } else {
                $currentDays = Carbon::parse($this->first_submitted_at)->diffInDays(now());
            }
        }

        return [
            'status' => $this->ApprovalStatus,
            'is_fully_approved' => $this->is_fully_approved,
            'current_days' => $currentDays,
            'total_approval_days' => $this->total_approval_days,
            'resubmission_count' => $this->resubmission_count,
            'first_submitted_at' => $this->first_submitted_at,
            'final_approved_at' => $this->final_approved_at
        ];
    }

    /**
     * Calculate resubmission count from historyBaAppWfs (soft deleted records)
     *
     * @return int
     */
    public function calculateResubmissionCount(): int
    {
        // Count the number of times the document was resubmitted
        // This is indicated by soft-deleted BaAppWf records (history)
        $historyCount = $this->historyBaAppWfs()->count();

        // Alternative calculation: Count submission cycles
        // Each resubmission creates a new set of approval workflows
        $activeWorkflowsCount = $this->baAppWfs()->count();

        // If there are historical workflows, it means there were resubmissions
        if ($historyCount > 0) {
            // Calculate how many complete submission cycles occurred
            // Each submission typically creates multiple workflow records (one per approver)
            // We need to identify unique submission cycles
            $uniqueSubmissions = $this->historyBaAppWfs()
                ->select('created_at')
                ->distinct()
                ->get()
                ->groupBy(function($item) {
                    // Group by day to identify submission cycles
                    return Carbon::parse($item->created_at)->format('Y-m-d');
                })
                ->count();

            return max(0, $uniqueSubmissions);
        }

        return 0;
    }

    /**
     * Update resubmission count based on history
     *
     * @return int
     */
    public function updateResubmissionCount(): int
    {
        $count = $this->calculateResubmissionCount();

        $this->update([
            'resubmission_count' => $count
        ]);

        return $count;
    }

    /**
     * Get total submission count (initial + resubmissions)
     *
     * @return int
     */
    public function getTotalSubmissionCount(): int
    {
        return 1 + ($this->resubmission_count ?? 0);
    }

    /**
     * Handle document resubmission (call when document is resubmitted after rejection)
     *
     * @return void
     */
    public function handleResubmission(): void
    {
        // Update resubmission count
        $this->updateResubmissionCount();

        // Reset approval status for new submission
        $this->update([
            'ApprovalStatus' => 'OnProgress',
            'is_fully_approved' => false,
            'final_approved_at' => null,
            // Keep first_submitted_at unchanged to track original submission date
            // Keep total_approval_days as null until final approval
        ]);
    }

    /**
     * Get resubmission statistics
     *
     * @return array
     */
    public function getResubmissionStats(): array
    {
        return [
            'total_submissions' => $this->getTotalSubmissionCount(),
            'resubmission_count' => $this->resubmission_count ?? 0,
            'has_resubmissions' => ($this->resubmission_count ?? 0) > 0,
            'history_workflows_count' => $this->historyBaAppWfs()->count(),
            'active_workflows_count' => $this->baAppWfs()->count(),
            'first_submitted_at' => $this->first_submitted_at,
            'is_approved' => $this->is_fully_approved ?? false,
            'current_status' => $this->ApprovalStatus
        ];
    }

    /**
     * Check if document needs resubmission
     *
     * @return bool
     */
    public function needsResubmission(): bool
    {
        $lastWorkflow = $this->baAppWfs()
            ->whereNotNull('ActionDate')
            ->orderBy('created_at', 'desc')
            ->first();

        return $lastWorkflow && $lastWorkflow->Action === 'REJ';
    }

    /**
     * Get simple timeline from workflows (dynamic generation)
     *
     * @return array
     */
    public function getFormattedTimeline(): array
    {
        $timeline = [];

        // Get all workflows (current and history) and sort by date
        $allWorkflows = collect();

        // Add current workflows
        $currentWorkflows = $this->baAppWfs()
            ->whereNotNull('ActionDate')
            ->orderBy('ActionDate', 'asc')
            ->get();

        $allWorkflows = $allWorkflows->merge($currentWorkflows);

        // Add historical workflows if any
        $historyWorkflows = $this->historyBaAppWfs()
            ->whereNotNull('ActionDate')
            ->orderBy('ActionDate', 'asc')
            ->get();

        $allWorkflows = $allWorkflows->merge($historyWorkflows);

        // Sort all workflows by ActionDate
        $allWorkflows = $allWorkflows->sortBy('ActionDate');

        foreach ($allWorkflows as $workflow) {
            $timeline[] = [
                'event' => $workflow->Action === 'APP' ? 'APPROVE' : 'REJECT',
                'level' => $workflow->ApprovalLevel,
                'approver' => $workflow->ApproverName ?? $workflow->Approver,
                'date' => Carbon::parse($workflow->ActionDate)->format('d/m/Y H:i'),
                'comment' => $workflow->ApproveComment ?? '',
                'status_class' => $this->getStatusClass($workflow->Action)
            ];
        }

        return $timeline;
    }

    /**
     * Get CSS class for timeline status
     *
     * @param string $action
     * @return string
     */
    private function getStatusClass(string $action): string
    {
        return match($action) {
            'APP' => 'bg-green-100 text-green-800',
            'REJ' => 'bg-red-100 text-red-800',
            default => 'bg-gray-100 text-gray-800'
        };
    }

}
