<?php

namespace App\Observers;

use App\Models\BaAppWf;
use App\Services\ApprovalTrackingService;
use Illuminate\Support\Facades\Log;

class BaAppWfObserver
{
    protected $approvalTracker;

    public function __construct(ApprovalTrackingService $approvalTracker)
    {
        $this->approvalTracker = $approvalTracker;
    }

    /**
     * Handle the BaAppWf "created" event.
     */
    public function created(BaAppWf $baAppWf): void
    {
        try {
            // Only update if this is a new action (not just a query/load)
            if ($baAppWf->ActionDate && $baAppWf->baApp && $baAppWf->wasRecentlyCreated) {
                $this->approvalTracker->updateApprovalMetrics($baAppWf->baApp);

                Log::info("Approval metrics updated after BaAppWf created", [
                    'ba_app_wf_id' => $baAppWf->id,
                    'ba_app_id' => $baAppWf->ba_app_id,
                    'action' => $baAppWf->Action
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error in BaAppWf created observer", [
                'ba_app_wf_id' => $baAppWf->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle the BaAppWf "updated" event.
     */
    public function updated(BaAppWf $baAppWf): void
    {
        try {
            // Only update if ActionDate was actually changed (not just loaded)
            if ($baAppWf->wasChanged(['ActionDate', 'Action']) && $baAppWf->ActionDate && $baAppWf->baApp) {
                $this->approvalTracker->updateApprovalMetrics($baAppWf->baApp);

                Log::info("Approval metrics updated after BaAppWf updated", [
                    'ba_app_wf_id' => $baAppWf->id,
                    'ba_app_id' => $baAppWf->ba_app_id,
                    'action' => $baAppWf->Action,
                    'changes' => $baAppWf->getChanges()
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error in BaAppWf updated observer", [
                'ba_app_wf_id' => $baAppWf->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle the BaAppWf "deleted" event.
     */
    public function deleted(BaAppWf $baAppWf): void
    {
        try {
            if ($baAppWf->baApp) {
                $this->approvalTracker->updateApprovalMetrics($baAppWf->baApp);

                Log::info("Approval metrics updated after BaAppWf deleted", [
                    'ba_app_wf_id' => $baAppWf->id,
                    'ba_app_id' => $baAppWf->ba_app_id
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error in BaAppWf deleted observer", [
                'ba_app_wf_id' => $baAppWf->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}
