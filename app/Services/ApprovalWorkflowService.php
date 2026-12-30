<?php

namespace App\Services;

use App\Helpers\ResponseFormatter;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\BeritaAcara;
use App\Models\MasterMatrixApproval;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Attachment;

/**
 * Service untuk menangani business logic approval workflow
 */
class ApprovalWorkflowService
{
    protected $notificationService;
    protected $pdfService;
    protected $fileUploadService;

    public function __construct(
        NotificationService $notificationService,
        PdfGeneratorService $pdfService,
        FileUploadService $fileUploadService
    ) {
        $this->notificationService = $notificationService;
        $this->pdfService = $pdfService;
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * Handle approval status "On Progress"
     */
    public function handleOnProgress(
        BaApp $baApps,
        BaAppWf $baAppWfs,
        Request $request,
        Project $project,
        BeritaAcara $beritaAcara
    ) {
        $formattedDate = Carbon::parse($request->ActionDate)->format('Y-m-d H:i:s');

        // Check approval list dengan value progress static
        $checkApprovalList = MasterMatrixApproval::getByProgressValue(100000)->first();

        if (!$checkApprovalList) {
            return ResponseFormatter::error('Approval matrix not found', 404);
        }

        // Get approval list dari stored procedure
        $approvalList = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalList->Approval);

        // Get total workflows untuk ba_app_id ini
       $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)->where('Action', null)->orderBy('id', 'asc')->get();

        // Update DayLimit notifications berdasarkan approval level
        $dayLimitNotifs = $this->calculateDayLimitNotifs(
            $CheckBaAppWfs,
            $baAppWfs,
            $approvalList
        );

        // Update workflow status dengan DayLimit notifications
        $this->updateWorkflowStatus(
            $baAppWfs,
            $request->ApproveAction,
            $formattedDate,
            $request->ApproveComment,
            $dayLimitNotifs
        );

        // Update BaApps status to OnProgress
        $baApps->update(['ApprovalStatus' => 'OnProgress']);

        return ResponseFormatter::success(
            ['message' => 'Workflow updated successfully'],
            'Approval marked as On Progress'
        );
    }

    /**
     * Handle approval atau rejection
     */
    public function handleApprovalOrRejection(
        BaApp $baApps,
        BaAppWf $baAppWfs,
        Request $request,
        Project $project,
        BeritaAcara $beritaAcara
    ) {
        $formattedDate = Carbon::parse($request->ActionDate)->format('Y-m-d H:i:s');

        if ($request->ApproveAction === 'REJ') {
            return $this->handleRejection(
                $baApps,
                $baAppWfs,
                $formattedDate,
                $request,
                $project,
                $beritaAcara
            );
        }

        return $this->handleApproval(
            $baApps,
            $baAppWfs,
            $formattedDate,
            $request,
            $project,
            $beritaAcara
        );
    }

    /**
     * Handle rejection
     */
    private function handleRejection(
        BaApp $baApps,
        BaAppWf $baAppWfs,
        string $formattedDate,
        Request $request,
        Project $project,
        BeritaAcara $beritaAcara
    ) {
        DB::beginTransaction();

        try {
            // Update workflow
            $baAppWfs->update([
                'Action' => 'REJ',
                'ActionDate' => $formattedDate,
                'ApproveComment' => $request->ApproveComment,
            ]);

            // Update status approval application
            $baApps->update([
                'Status' => 'Rejected',
                'StatusCode' => 2,
            ]);

            // Update berita acara status
            $beritaAcara->update(['Status' => 'Rejected']);

            // Send rejection notification
            $this->notificationService->sendRejectionNotification(
                $beritaAcara,
                $project,
                $request->ApproveComment,
                $request->NameApproval
            );

            DB::commit();

            return ResponseFormatter::success(
                ['message' => 'Workflow rejected successfully'],
                'Approval rejected'
            );

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Rejection Error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle approval
     */
    private function handleApproval(
        BaApp $baApps,
        BaAppWf $baAppWfs,
        string $formattedDate,
        Request $request,
        Project $project,
        BeritaAcara $beritaAcara
    ) {
        DB::beginTransaction();

        try {
            // Get currency dan calculate progress value
            $curs = \App\Models\Currency::where('CursExchange', $project->Currency)->first();
            $progressValue = $beritaAcara->ProgressValue / $curs->Value;

            // Get approval matrix berdasarkan progress value
            $checkApprovalList = MasterMatrixApproval::getByProgressValue($progressValue)->first();

            // Get approval list dari stored procedure
            $approvalList = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalList->Approval);

            // Update workflow current
            $baAppWfs->update([
                'Action' => 'APP',
                'ActionDate' => $formattedDate,
                'Comment' => $request->ApproveComment,
                'ApproverName' => $request->NameApproval,
            ]);

            // Process berdasarkan approval matrix dan level
            $result = $this->processApprovalByMatrix(
                $baApps,
                $baAppWfs,
                $beritaAcara,
                $project,
                $approvalList,
                $checkApprovalList
            );

            DB::commit();

            return $result;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Approval Error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Complete final approval
     */
    private function completeFinalApproval(
        BaApp $baApps,
        BeritaAcara $beritaAcara,
        Project $project,
        ?BaAppWf $baAppWfs
    ) {
        // Update status ke Approved
        $baApps->update([
            'ApprovalStatus' => 'Approved',
        ]);

        $beritaAcara->update([
            'DocStatus' => 'Completed',
        ]);

        // Check if file already uploaded to prevent duplicate uploads
        $alreadyUploaded = Attachment::where('berita_acara_id', $beritaAcara->id)
            ->where('NameType', 'FullApprove')
            ->exists();

        if (!$alreadyUploaded) {
            // Prepare project data dengan perhitungan nilai
            $this->prepareProjectDataForPdf($beritaAcara, $project);

            // Generate PDF menggunakan service
            $pdfResult = $this->pdfService->generateBeritaAcaraPdf($beritaAcara, $project);
            $filePath = $pdfResult['filePath'];
            $baAppWfs = $pdfResult['baAppWfs'];

            // Upload ke SharePoint menggunakan service
            $uploadResult = $this->fileUploadService->uploadBeritaAcaraFile($beritaAcara, $filePath);

            if ($uploadResult['success']) {
                // Send notification to vendor
                $folderPath = $uploadResult['folderPath'] ?? '';
                $this->notificationService->sendFinalApprovalNotification(
                    $beritaAcara,
                    $project,
                    $folderPath,
                    $baAppWfs
                );

                // Cleanup local file
                $this->fileUploadService->cleanupLocalFile($filePath);
            } else {
                Log::error('Upload to SharePoint failed', [
                    'berita_acara_id' => $beritaAcara->id,
                    'error' => $uploadResult['error'] ?? 'Unknown error'
                ]);
            }
        }

        return ResponseFormatter::success(
            $baApps,
            'Final approval status updated.'
        );
    }

    /**
     * Prepare project data dengan perhitungan nilai untuk PDF
     */
    private function prepareProjectDataForPdf(BeritaAcara $beritaAcara, Project $project)
    {
        $matchedProjectPOs = collect();
        $totalMatchedValue = 0;

        if ($beritaAcara->worksheetBa->isNotEmpty()) {
            // Get individual PONums from worksheetBa
            $worksheetPONums = $beritaAcara->worksheetBa->pluck('PONum')->toArray();

            // Get matching ProjectPOs with TotalValue
            $matchedProjectPOs = \App\Models\ProjectPO::where('project_id', $beritaAcara->project_id)
                ->whereIn('PONum', $worksheetPONums)
                ->select('PONum', 'TotalValue')
                ->get();

            // Calculate total value from matched ProjectPOs
            $totalMatchedValue = $matchedProjectPOs->sum('TotalValue');
        }

        $currency = $project->Currency ?? 'IDR';

        // Format nilai tagihan
        $rawProgressValue = (float) $beritaAcara->ProgressValue;
        $nilaiTagihan = number_format($rawProgressValue, 0, ',', '.');
        $terbilangNilaiTagihan = convertCurrencyToWords($rawProgressValue, $currency);

        // Format nilai pekerjaan
        $nilaiPekerjaan = number_format((float) ($totalMatchedValue ?? 0), 0, ',', '.');
        $terbilangNilaPekerjaan = convertCurrencyToWords((float) ($totalMatchedValue ?? 0), $currency);

        // Add formatted values to project and beritaAcara
        $project['nilaiPekerjaan'] = $nilaiPekerjaan;
        $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

        $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
        $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

        // Calculate percentage from nilaiTagihan / nilaiPekerjaan * 100
        $persentaseNilaiPeriodik = $totalMatchedValue > 0
            ? ($beritaAcara->ProgressValue / $totalMatchedValue) * 100
            : 0;

        // Format percentage with 2 decimal places
        $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentaseNilaiPeriodik, 2, '.', '.');

        // Calculate total value of projectPos
        if (!$project->relationLoaded('projectPos')) {
            $project->load(['projectPos' => function ($query) {
                $query->select(
                    'project_id',
                    DB::raw('GROUP_CONCAT(PONum SEPARATOR ", ") as concatenated_PONum'),
                    DB::raw('SUM(TotalValue) as totalValue')
                )
                    ->groupBy('project_id');
            }]);
        }

        $rawTotalValuePO = (float) ($project->projectPos->isNotEmpty() ? $project->projectPos->first()->totalValue : 0);
        $project['TotalValuePO'] = number_format($rawTotalValuePO, 0, ',', '.');
        $project['terbilangTotalValuePO'] = convertCurrencyToWords($rawTotalValuePO, $currency);
    }

    /**
     * Process next approval step
     */
    private function processNextApprovalStep(
        BaApp $baApps,
        Project $project,
        BeritaAcara $beritaAcara,
        BaAppWf $baAppWfs
    ) {
        $nextApproval = BaAppWf::where('ba_app_id', $baApps->id)
            ->whereNull('Action')
            ->orderBy('id', 'asc')
            ->first();

        if ($nextApproval) {
            // Get approval list for calculating day limit notifications
            $checkApprovalList = MasterMatrixApproval::getByProgressValue(100000)->first();
            $approvalList = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalList->Approval);

            // Get remaining workflows for next approval
            $CheckBaAppWfs = BaAppWf::where('ba_app_id', $baApps->id)
                ->whereNull('Action')
                ->orderBy('id', 'asc')
                ->get();

            // Calculate day limit notifications for next approval
            $dayLimitNotifs = $this->calculateDayLimitNotifs(
                $CheckBaAppWfs,
                $nextApproval,
                $approvalList
            );

            // Construct message body
            $messageBody = $this->notificationService->constructApprovalMessage(
                $nextApproval,
                $beritaAcara,
                $project
            );

            $messageBodyEmail = $this->notificationService->constructApprovalMessageHtml(
                $nextApproval,
                $beritaAcara,
                $project
            );

            // Update next approval with all necessary fields
            $nextApproval->update([
                'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
                'MsgBody' => $messageBody,
                'MsgBodyEmail' => $messageBodyEmail,
                'DayLimit' => 3,
                'DayLimitP1Notif' => $dayLimitNotifs['dayLimitP1Notif'],
                'DayLimitP2Notif' => $dayLimitNotifs['dayLimitP2Notif'],
                'DayLimitP3Notif' => $dayLimitNotifs['dayLimitP3Notif'],
                'UpdatedBy' => 'SYS',
            ]);

            $this->notificationService->sendNextApprovalNotification(
                $nextApproval,
                $project,
                $beritaAcara,
                $baAppWfs
            );
        }
    }

    /**
     * Calculate DayLimit Notifications berdasarkan count workflow dan approval level
     */
    private function calculateDayLimitNotifs($CheckBaAppWfs, $baAppWfs, $approvalList)
    {
        $dayLimitP1Notif = '';
        $dayLimitP2Notif = '';
        $dayLimitP3Notif = '';

        $workflowCount = count($CheckBaAppWfs);
        $approvalLevel = $baAppWfs->ApprovalLevel;
        $approvalType = $baAppWfs->ApprovalType;

        // Logic untuk 2 workflows
        if ($workflowCount == 2) {
            if ($approvalLevel == 'Depthead' && $approvalType == 'FIRST RESPONSE') {
                $dayLimitP1Notif = $approvalList[1]->EmailApproval ?? '';

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
            } elseif ($approvalLevel == 'Divhead' && $approvalType == 'FIRST RESPONSE') {
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP1Notif = $approvalList[2]->EmailApproval;
                }

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            } elseif ($approvalLevel == 'Director' && $approvalType == 'FIRST RESPONSE') {
                $dayLimitP1Notif = $approvalList[2]->EmailApproval ?? '';

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            }
        }
        // Logic untuk 3 workflows
        elseif ($workflowCount == 3) {
            if ($approvalLevel == 'Depthead' && $approvalType == 'FIRST RESPONSE') {
                $dayLimitP1Notif = $approvalList[1]->EmailApproval ?? '';

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            } elseif ($approvalLevel == 'Divhead' && $approvalType == 'FIRST RESPONSE') {
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP1Notif = $approvalList[2]->EmailApproval;
                }

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            } elseif ($approvalLevel == 'Director' && $approvalType == 'FIRST RESPONSE') {
                $dayLimitP1Notif = $approvalList[2]->EmailApproval ?? '';

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
            }
        }
        // Logic untuk 4 workflows
        elseif ($workflowCount == 4) {
            if ($approvalLevel == 'Checker' && $approvalType == 'CHECK') {
                $dayLimitP1Notif = $approvalList[1]->EmailApproval ?? '';

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
                if (isset($approvalList[3]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                }
            } elseif ($approvalLevel == 'Depthead' && $approvalType == 'FIRST RESPONSE') {
                $dayLimitP1Notif = $approvalList[2]->EmailApproval ?? '';

                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
                if (isset($approvalList[3]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                }

                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
                if (isset($approvalList[3]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                }
            } elseif ($approvalLevel == 'Divhead' && $approvalType == 'FIRST RESPONSE') {
                if (isset($approvalList[3]->EmailApproval)) {
                    $dayLimitP1Notif = $approvalList[3]->EmailApproval;
                }

                if (isset($approvalList[3]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                }

                if (isset($approvalList[3]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                }
            } elseif ($approvalLevel == 'Director' && $approvalType == 'FIRST RESPONSE') {
                if (isset($approvalList[3]->EmailApproval)) {
                    $dayLimitP1Notif = $approvalList[3]->EmailApproval;
                }

                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
                if (isset($approvalList[3]->EmailApproval)) {
                    $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                }

                if (isset($approvalList[1]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval) . '; ';
                }
                if (isset($approvalList[2]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval) . '; ';
                }
                if (isset($approvalList[3]->EmailApproval)) {
                    $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval) . '; ';
                }
            }
        }

        return [
            'dayLimitP1Notif' => $dayLimitP1Notif,
            'dayLimitP2Notif' => $dayLimitP2Notif,
            'dayLimitP3Notif' => $dayLimitP3Notif,
        ];
    }

    /**
     * Update workflow status dengan DayLimit notifications
     */
    private function updateWorkflowStatus(
        BaAppWf $baAppWfs,
        string $approveAction,
        string $formattedDate,
        ?string $approveComment,
        array $dayLimitNotifs
    ) {

        if($approveAction == 'ONP')
        {
            $updateData = [
                'Action' => $approveAction,
            ];

        } else {

            $updateData = [
                'Action' => $approveAction,
                'ActionDate' => $formattedDate,
                'Comment' => $approveComment,
            ];
        }


        $approvalLevel = $baAppWfs->ApprovalLevel;
        $approvalType = $baAppWfs->ApprovalType;

        // Update berdasarkan approval level dan type
        if ($approvalLevel == 'Checker' && $approvalType == 'CHECK') {
            $updateData['DateSend'] = $formattedDate;
            $updateData['DayLimit'] = 3;
        } elseif (
            ($approvalLevel == 'Depthead' && $approvalType == 'FIRST RESPONSE') ||
            ($approvalLevel == 'Divhead' && $approvalType == 'FIRST RESPONSE') ||
            ($approvalLevel == 'Director' && $approvalType == 'FIRST RESPONSE') ||
            ($approvalLevel == 'FinanceDivhead' && $approvalType == 'FIRST RESPONSE')
        ) {
            $updateData['DateSend'] = $formattedDate;
            $updateData['DayLimit'] = 3;
            $updateData['DayLimitP1Notif'] = $dayLimitNotifs['dayLimitP1Notif'];
            $updateData['DayLimitP2Notif'] = $dayLimitNotifs['dayLimitP2Notif'];
            $updateData['DayLimitP3Notif'] = $dayLimitNotifs['dayLimitP3Notif'];
        }

        $baAppWfs->update($updateData);
    }

    /**
     * Process approval berdasarkan matrix dan level
     */
    private function processApprovalByMatrix(
        BaApp $baApps,
        BaAppWf $baAppWfs,
        BeritaAcara $beritaAcara,
        Project $project,
        array $approvalList,
        $checkApprovalList
    ) {
        $approvalLevel = $baAppWfs->ApprovalLevel;
        $approvalType = $baAppWfs->ApprovalType;
        $approvalCount = count($approvalList);

        // Check if this is Checker approval - process next
        if ($approvalLevel == 'Checker' && $approvalType == 'CHECK') {
            return $this->processNextApprovalAfterChecker($baApps, $project, $beritaAcara, $baAppWfs);
        }

        // Check if this is intermediate approval (Depthead) - check if need next
        if ($approvalLevel == 'Depthead' && $approvalType == 'FIRST RESPONSE') {
            return $this->processDeptHeadApproval($baApps, $baAppWfs, $beritaAcara, $project, $checkApprovalList);
        }

        // Check if this is Divhead approval
        if ($approvalLevel == 'Divhead' && $approvalType == 'FIRST RESPONSE') {
            return $this->processDivHeadApproval($baApps, $baAppWfs, $beritaAcara, $project, $checkApprovalList);
        }

        // Check if this is FinanceDivhead approval
        if ($approvalLevel == 'FinanceDivhead' && $approvalType == 'FIRST RESPONSE') {
            return $this->processFinanceDivHeadApproval($baApps, $baAppWfs, $beritaAcara, $project);
        }

        // Check if this is Director approval (usually final)
        if ($approvalLevel == 'Director' && $approvalType == 'FIRST RESPONSE') {
            return $this->processDirectorApproval($baApps, $beritaAcara, $project);
        }

        // Default: check if there's next approval
        return $this->checkAndProcessNextOrFinal($baApps, $beritaAcara, $project, $baAppWfs);
    }

    /**
     * Process after Checker approval
     */
    private function processNextApprovalAfterChecker(
        BaApp $baApps,
        Project $project,
        BeritaAcara $beritaAcara,
        BaAppWf $baAppWfs
    ) {
        $nextApprovals = BaAppWf::where('ba_app_id', $baApps->id)
            ->whereNull('Action')
            ->orderBy('id', 'asc')
            ->get();

        if ($nextApprovals->isNotEmpty()) {
            $nextApproval = $nextApprovals->first();

            // Get approval list for calculating day limit notifications
            $checkApprovalList = MasterMatrixApproval::getByProgressValue(100000)->first();
            $approvalList = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalList->Approval);

            // Calculate day limit notifications for next approval
            $dayLimitNotifs = $this->calculateDayLimitNotifs(
                $nextApprovals,
                $nextApproval,
                $approvalList
            );

            // Construct message body
            $messageBody = $this->notificationService->constructApprovalMessage(
                $nextApproval,
                $beritaAcara,
                $project
            );

            $messageBodyEmail = $this->notificationService->constructApprovalMessageHtml(
                $nextApproval,
                $beritaAcara,
                $project
            );

            // Update next approval with all necessary fields
            $nextApproval->update([
                'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
                'MsgBody' => $messageBody,
                'MsgBodyEmail' => $messageBodyEmail,
                'DayLimit' => 3,
                'DayLimitP1Notif' => $dayLimitNotifs['dayLimitP1Notif'],
                'DayLimitP2Notif' => $dayLimitNotifs['dayLimitP2Notif'],
                'DayLimitP3Notif' => $dayLimitNotifs['dayLimitP3Notif'],
                'UpdatedBy' => 'SYS',
            ]);

            $this->notificationService->sendNextApprovalNotification(
                $nextApproval,
                $project,
                $beritaAcara,
                $baAppWfs
            );

            return ResponseFormatter::success(
                ['message' => 'Checker approval processed, moving to next approver'],
                'Approval processed'
            );
        }

        return ResponseFormatter::success(
            ['message' => 'Approval processed'],
            'Workflow updated'
        );
    }

    /**
     * Process DeptHead approval
     */
    private function processDeptHeadApproval(
        BaApp $baApps,
        BaAppWf $baAppWfs,
        BeritaAcara $beritaAcara,
        Project $project,
        $checkApprovalList
    ) {
        // Check if Depthead is final approver or if there's next
        $nextApprovals = BaAppWf::where('ba_app_id', $baApps->id)
            ->whereNull('Action')
            ->orderBy('id', 'asc')
            ->get();

        // Check next approval level
        if ($nextApprovals->isEmpty()) {
            // No more approvals - Depthead is final approver
            // Check if ProjectType is "Project" - only then create Finance Div Head
            if ($project->ProjectType === 'Project') {
                // Create Finance Div Head approval before completing
                $financeApproval = $this->createFinanceDivHeadApproval($baApps, $project);

                if ($financeApproval) {
                    $checkApprovalListForNext = MasterMatrixApproval::getByProgressValue(100000)->first();
                    $approvalListForNext = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalListForNext->Approval);

                    // Get remaining workflows including finance
                    $remainingWorkflows = BaAppWf::where('ba_app_id', $baApps->id)
                        ->whereNull('Action')
                        ->orderBy('id', 'asc')
                        ->get();

                    // Calculate day limit notifications for finance approval
                    $dayLimitNotifsForFinance = $this->calculateDayLimitNotifs(
                        $remainingWorkflows,
                        $financeApproval,
                        $approvalListForNext
                    );

                    // Construct message body
                    $messageBody = $this->notificationService->constructApprovalMessage(
                        $financeApproval,
                        $beritaAcara,
                        $project
                    );

                    $messageBodyEmail = $this->notificationService->constructApprovalMessageHtml(
                        $financeApproval,
                        $beritaAcara,
                        $project
                    );

                    // Update finance approval with all necessary fields
                    $financeApproval->update([
                        'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
                        'MsgBody' => $messageBody,
                        'MsgBodyEmail' => $messageBodyEmail,
                        'DayLimit' => 3,
                        'DayLimitP1Notif' => $dayLimitNotifsForFinance['dayLimitP1Notif'],
                        'DayLimitP2Notif' => $dayLimitNotifsForFinance['dayLimitP2Notif'],
                        'DayLimitP3Notif' => $dayLimitNotifsForFinance['dayLimitP3Notif'],
                        'UpdatedBy' => 'SYS',
                    ]);

                    // Send notification to Finance Div Head
                    $this->notificationService->sendNextApprovalNotification(
                        $financeApproval,
                        $project,
                        $beritaAcara,
                        $baAppWfs
                    );

                    return ResponseFormatter::success(
                        ['message' => 'DeptHead approval processed, moving to Finance Div Head'],
                        'Approval processed'
                    );
                }
            }

            // If ProjectType is "Non Project" or Finance creation failed, complete final approval
            return $this->completeFinalApproval($baApps, $beritaAcara, $project, $baAppWfs);
        }

        // There are remaining approvals (Divhead or Director)
        $nextApproval = $nextApprovals->first();

        \Log::info('DeptHead Approval: Next approval detected', [
            'project_id' => $project->id,
            'project_type' => $project->ProjectType,
            'next_approval_level' => $nextApproval->ApprovalLevel,
            'next_approval_id' => $nextApproval->id
        ]);

        // Check what is next approval and handle accordingly
        if ($nextApproval->ApprovalLevel === 'Director' && $project->ProjectType === 'Project') {
            // Next is Director AND ProjectType = Project → Create Finance FIRST
            \Log::info('DeptHead Approval: Creating Finance before Director', [
                'project_id' => $project->id,
                'project_type' => $project->ProjectType,
                'next_approval_level' => $nextApproval->ApprovalLevel
            ]);

            // Create Finance Div Head BEFORE Director
            $financeApproval = $this->createFinanceDivHeadApproval($baApps, $project);

            if ($financeApproval) {
                $checkApprovalListForNext = MasterMatrixApproval::getByProgressValue(100000)->first();
                $approvalListForNext = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalListForNext->Approval);

                // Get remaining workflows including finance
                $remainingWorkflows = BaAppWf::where('ba_app_id', $baApps->id)
                    ->whereNull('Action')
                    ->orderBy('id', 'asc')
                    ->get();

                // Calculate day limit notifications for finance approval
                $dayLimitNotifsForFinance = $this->calculateDayLimitNotifs(
                    $remainingWorkflows,
                    $financeApproval,
                    $approvalListForNext
                );

                // Construct message body
                $messageBody = $this->notificationService->constructApprovalMessage(
                    $financeApproval,
                    $beritaAcara,
                    $project
                );

                $messageBodyEmail = $this->notificationService->constructApprovalMessageHtml(
                    $financeApproval,
                    $beritaAcara,
                    $project
                );

                // Update finance approval with all necessary fields
                $financeApproval->update([
                    'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
                    'MsgBody' => $messageBody,
                    'MsgBodyEmail' => $messageBodyEmail,
                    'DayLimit' => 3,
                    'DayLimitP1Notif' => $dayLimitNotifsForFinance['dayLimitP1Notif'],
                    'DayLimitP2Notif' => $dayLimitNotifsForFinance['dayLimitP2Notif'],
                    'DayLimitP3Notif' => $dayLimitNotifsForFinance['dayLimitP3Notif'],
                    'UpdatedBy' => 'SYS',
                ]);

                // Send notification to Finance Div Head (NOT Director)
                $this->notificationService->sendNextApprovalNotification(
                    $financeApproval,
                    $project,
                    $beritaAcara,
                    $baAppWfs
                );

                return ResponseFormatter::success(
                    ['message' => 'DeptHead approval processed, moving to Finance Div Head (Director will follow)'],
                    'Approval processed'
                );
            }
        }

        // For all other cases (Divhead next, or Director + Non Project):
        // Continue to normal flow to update next approval directly

        // Log for debugging normal flow
        \Log::info('DeptHead Approval: Continue to normal flow', [
            'project_id' => $project->id,
            'project_type' => $project->ProjectType,
            'next_approval_level' => $nextApproval->ApprovalLevel
        ]);

        // Continue with normal next approval (Divhead or Director)
        $nextApproval = $nextApprovals->first();

        $checkApprovalListForNext = MasterMatrixApproval::getByProgressValue(100000)->first();
        $approvalListForNext = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalListForNext->Approval);

        // Get remaining workflows for next approval
        $remainingWorkflows = BaAppWf::where('ba_app_id', $baApps->id)
            ->whereNull('Action')
            ->orderBy('id', 'asc')
            ->get();

        // Calculate day limit notifications for next approval
        $dayLimitNotifsForNext = $this->calculateDayLimitNotifs(
            $remainingWorkflows,
            $nextApproval,
            $approvalListForNext
        );

        // Construct message body for next approval
        $messageBody = $this->notificationService->constructApprovalMessage(
            $nextApproval,
            $beritaAcara,
            $project
        );

        $messageBodyEmail = $this->notificationService->constructApprovalMessageHtml(
            $nextApproval,
            $beritaAcara,
            $project
        );

        // Update next approval with all necessary fields
        $nextApproval->update([
            'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
            'MsgBody' => $messageBody,
            'MsgBodyEmail' => $messageBodyEmail,
            'DayLimit' => 3,
            'DayLimitP1Notif' => $dayLimitNotifsForNext['dayLimitP1Notif'],
            'DayLimitP2Notif' => $dayLimitNotifsForNext['dayLimitP2Notif'],
            'DayLimitP3Notif' => $dayLimitNotifsForNext['dayLimitP3Notif'],
            'UpdatedBy' => 'SYS',
        ]);

        // Process next approval
        $this->notificationService->sendNextApprovalNotification(
            $nextApproval,
            $project,
            $beritaAcara,
            $baAppWfs
        );

        return ResponseFormatter::success(
            ['message' => 'DeptHead approval processed, moving to next approver'],
            'Approval processed'
        );
    }

    /**
     * Process DivHead approval
     */
    private function processDivHeadApproval(
        BaApp $baApps,
        BaAppWf $baAppWfs,
        BeritaAcara $beritaAcara,
        Project $project,
        $checkApprovalList
    ) {
        // For ProjectType = "Project", ALWAYS create Finance Div Head after Divhead
        // Finance position is AFTER Divhead, BEFORE Director (if exists)
        if ($project->ProjectType === 'Project') {
            // Create Finance Div Head approval
            $financeApproval = $this->createFinanceDivHeadApproval($baApps, $project);

            if ($financeApproval) {
                $checkApprovalListForNext = MasterMatrixApproval::getByProgressValue(100000)->first();
                $approvalListForNext = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalListForNext->Approval);

                // Get remaining workflows including finance
                $remainingWorkflows = BaAppWf::where('ba_app_id', $baApps->id)
                    ->whereNull('Action')
                    ->orderBy('id', 'asc')
                    ->get();

                // Calculate day limit notifications for finance approval
                $dayLimitNotifsForFinance = $this->calculateDayLimitNotifs(
                    $remainingWorkflows,
                    $financeApproval,
                    $approvalListForNext
                );

                // Construct message body
                $messageBody = $this->notificationService->constructApprovalMessage(
                    $financeApproval,
                    $beritaAcara,
                    $project
                );

                $messageBodyEmail = $this->notificationService->constructApprovalMessageHtml(
                    $financeApproval,
                    $beritaAcara,
                    $project
                );

                // Update finance approval with all necessary fields
                $financeApproval->update([
                    'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
                    'MsgBody' => $messageBody,
                    'MsgBodyEmail' => $messageBodyEmail,
                    'DayLimit' => 3,
                    'DayLimitP1Notif' => $dayLimitNotifsForFinance['dayLimitP1Notif'],
                    'DayLimitP2Notif' => $dayLimitNotifsForFinance['dayLimitP2Notif'],
                    'DayLimitP3Notif' => $dayLimitNotifsForFinance['dayLimitP3Notif'],
                    'UpdatedBy' => 'SYS',
                ]);

                // Send notification to Finance Div Head
                $this->notificationService->sendNextApprovalNotification(
                    $financeApproval,
                    $project,
                    $beritaAcara,
                    $baAppWfs
                );

                return ResponseFormatter::success(
                    ['message' => 'DivHead approval processed, moving to Finance Div Head'],
                    'Approval processed'
                );
            }

            // If Finance creation failed, complete
            return $this->completeFinalApproval($baApps, $beritaAcara, $project, $baAppWfs);
        }

        // If ProjectType is "Non Project", check if there's Director
        $nextApprovals = BaAppWf::where('ba_app_id', $baApps->id)
            ->whereNull('Action')
            ->orderBy('id', 'asc')
            ->get();

        if ($nextApprovals->isNotEmpty()) {
            // There's Director next, process normally
            $nextApproval = $nextApprovals->first();

        $checkApprovalListForNext = MasterMatrixApproval::getByProgressValue(100000)->first();
        $approvalListForNext = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalListForNext->Approval);

        // Get remaining workflows for next approval
        $remainingWorkflows = BaAppWf::where('ba_app_id', $baApps->id)
            ->whereNull('Action')
            ->orderBy('id', 'asc')
            ->get();

        // Calculate day limit notifications for next approval
        $dayLimitNotifsForNext = $this->calculateDayLimitNotifs(
            $remainingWorkflows,
            $nextApproval,
            $approvalListForNext
        );

        // Construct message body for next approval
        $messageBody = $this->notificationService->constructApprovalMessage(
            $nextApproval,
            $beritaAcara,
            $project
        );

        $messageBodyEmail = $this->notificationService->constructApprovalMessageHtml(
            $nextApproval,
            $beritaAcara,
            $project
        );

        // Update next approval with all necessary fields
        $nextApproval->update([
            'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
            'MsgBody' => $messageBody,
            'MsgBodyEmail' => $messageBodyEmail,
            'DayLimit' => 3,
            'DayLimitP1Notif' => $dayLimitNotifsForNext['dayLimitP1Notif'],
            'DayLimitP2Notif' => $dayLimitNotifsForNext['dayLimitP2Notif'],
            'DayLimitP3Notif' => $dayLimitNotifsForNext['dayLimitP3Notif'],
            'UpdatedBy' => 'SYS',
        ]);

        // Process next approval (usually Director)
        $this->notificationService->sendNextApprovalNotification(
            $nextApproval,
            $project,
            $beritaAcara,
            $baAppWfs
        );

        return ResponseFormatter::success(
            ['message' => 'DivHead approval processed, moving to next approver'],
            'Approval processed'
        );
        } else {
            // No Director, ProjectType is Non Project - complete directly
            return $this->completeFinalApproval($baApps, $beritaAcara, $project, $baAppWfs);
        }
    }

    /**
     * Process FinanceDivhead approval
     */
    private function processFinanceDivHeadApproval(
        BaApp $baApps,
        BaAppWf $baAppWfs,
        BeritaAcara $beritaAcara,
        Project $project
    ) {
        // Check if there's Director after Finance
        $nextApprovals = BaAppWf::where('ba_app_id', $baApps->id)
            ->whereNull('Action')
            ->orderBy('id', 'asc')
            ->get();

        if ($nextApprovals->isNotEmpty()) {
            $nextApproval = $nextApprovals->first();

            // Get approval list for calculating day limit notifications
            $checkApprovalListForNext = MasterMatrixApproval::getByProgressValue(100000)->first();
            $approvalListForNext = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalListForNext->Approval);

            // Get remaining workflows for next approval
            $remainingWorkflows = BaAppWf::where('ba_app_id', $baApps->id)
                ->whereNull('Action')
                ->orderBy('id', 'asc')
                ->get();

            // Calculate day limit notifications for next approval
            $dayLimitNotifsForNext = $this->calculateDayLimitNotifs(
                $remainingWorkflows,
                $nextApproval,
                $approvalListForNext
            );

            // Construct message body for next approval (Director)
            $messageBody = $this->notificationService->constructApprovalMessage(
                $nextApproval,
                $beritaAcara,
                $project
            );

            $messageBodyEmail = $this->notificationService->constructApprovalMessageHtml(
                $nextApproval,
                $beritaAcara,
                $project
            );

            // Update next approval with all necessary fields
            $nextApproval->update([
                'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
                'MsgBody' => $messageBody,
                'MsgBodyEmail' => $messageBodyEmail,
                'DayLimit' => 3,
                'DayLimitP1Notif' => $dayLimitNotifsForNext['dayLimitP1Notif'],
                'DayLimitP2Notif' => $dayLimitNotifsForNext['dayLimitP2Notif'],
                'DayLimitP3Notif' => $dayLimitNotifsForNext['dayLimitP3Notif'],
                'UpdatedBy' => 'SYS',
            ]);

            // Process next approval (Director)
            $this->notificationService->sendNextApprovalNotification(
                $nextApproval,
                $project,
                $beritaAcara,
                $baAppWfs
            );

            return ResponseFormatter::success(
                ['message' => 'FinanceDivhead approval processed, moving to Director'],
                'Approval processed'
            );
        }

        // No Director after Finance - complete final approval
        return $this->completeFinalApproval($baApps, $beritaAcara, $project, $baAppWfs);
    }

    /**
     * Process Director approval (usually final)
     */
    private function processDirectorApproval(
        BaApp $baApps,
        BeritaAcara $beritaAcara,
        Project $project
    ) {
        // Director is always final approval - complete directly
        // Finance Div Head (if needed) was already created after Divhead
        return $this->completeFinalApproval($baApps, $beritaAcara, $project, null);
    }

    /**
     * Check and process next approval or finalize
     */
    private function checkAndProcessNextOrFinal(
        BaApp $baApps,
        BeritaAcara $beritaAcara,
        Project $project,
        BaAppWf $baAppWfs
    ) {
        $nextApprovals = BaAppWf::where('ba_app_id', $baApps->id)
            ->whereNull('Action')
            ->orderBy('id', 'asc')
            ->get();

        if ($nextApprovals->isEmpty()) {
            return $this->completeFinalApproval($baApps, $beritaAcara, $project, $baAppWfs);
        }

        $nextApproval = $nextApprovals->first();

        // Get approval list for calculating day limit notifications
        $checkApprovalList = MasterMatrixApproval::getByProgressValue(100000)->first();
        $approvalList = $this->getApprovalListByDeptLevel($project->DeptId, $checkApprovalList->Approval);

        // Calculate day limit notifications for next approval
        $dayLimitNotifs = $this->calculateDayLimitNotifs(
            $nextApprovals,
            $nextApproval,
            $approvalList
        );

        // Construct message body
        $messageBody = $this->notificationService->constructApprovalMessage(
            $nextApproval,
            $beritaAcara,
            $project
        );

        $messageBodyEmail = $this->notificationService->constructApprovalMessageHtml(
            $nextApproval,
            $beritaAcara,
            $project
        );

        // Update next approval with all necessary fields
        $nextApproval->update([
            'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
            'MsgBody' => $messageBody,
            'MsgBodyEmail' => $messageBodyEmail,
            'DayLimit' => 3,
            'DayLimitP1Notif' => $dayLimitNotifs['dayLimitP1Notif'],
            'DayLimitP2Notif' => $dayLimitNotifs['dayLimitP2Notif'],
            'DayLimitP3Notif' => $dayLimitNotifs['dayLimitP3Notif'],
            'UpdatedBy' => 'SYS',
        ]);

        $this->notificationService->sendNextApprovalNotification(
            $nextApproval,
            $project,
            $beritaAcara,
            $baAppWfs
        );

        return ResponseFormatter::success(
            ['message' => 'Approval processed, moving to next step'],
            'Workflow updated'
        );
    }

    /**
     * Create Finance Div Head approval workflow
     */
    private function createFinanceDivHeadApproval(BaApp $baApps, Project $project)
    {
        \Log::info('createFinanceDivHeadApproval called', [
            'ba_app_id' => $baApps->id,
            'project_id' => $project->id,
            'project_type' => $project->ProjectType
        ]);

        // Get Finance Div Head email from master approval or hardcode
        // You can adjust this based on your business logic
        $financeDivHeadEmail = $this->getFinanceDivHeadEmail($project);

        if (!$financeDivHeadEmail) {
            \Log::warning('Finance Div Head email not found for project', ['project_id' => $project->id]);
            return null;
        }

        \Log::info('Finance email found', ['email' => $financeDivHeadEmail]);

        // Check if Finance Div Head approval already exists
        $existing = BaAppWf::where('ba_app_id', $baApps->id)
            ->where('ApprovalLevel', 'FinanceDivhead')
            ->first();

        if ($existing) {
            \Log::info('Finance approval already exists', ['id' => $existing->id]);
            // Update DateSend if it's null (hasn't been sent yet)
            if (is_null($existing->DateSend)) {
                $existing->update([
                    'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
                    'Approver' => $financeDivHeadEmail,
                ]);
            }
            return $existing;
        }

        // Create new Finance Div Head approval
        try {
            \Log::info('Creating NEW Finance approval record');

            $financeApproval = BaAppWf::create([
                'ba_app_id' => $baApps->id,
                'ApprovalLevel' => 'FinanceDivhead',
                'Approver' => $financeDivHeadEmail,
                'ApprovalType' => 'FIRST RESPONSE',
                'CreatedBy' => auth('api')->user()->name ?? 'system',
                'DayLimit' => 3,
                'DateSend' => Carbon::now()->format('Y-m-d H:i:s'),
            ]);

            \Log::info('Finance approval created successfully', ['id' => $financeApproval->id]);

            return $financeApproval;
        } catch (\Exception $e) {
            \Log::error('Error creating Finance Div Head approval', [
                'error' => $e->getMessage(),
                'ba_app_id' => $baApps->id,
                'project_id' => $project->id,
            ]);
            return null;
        }
    }

    /**
     * Get Finance Div Head email
     */
    private function getFinanceDivHeadEmail(Project $project)
    {
        // Hardcode Finance Div Head email karena tidak ada di master_approvals
        return 'demo.user12@example.com';
    }

    private function getApprovalListByDeptLevel($deptId, $approvalLevel)
    {
        $dbName = config('database.connections.mysql.database') ?: env('DB_DATABASE') ?: 'db_docapp';
        return DB::select("CALL `{$dbName}`.SP_GetApprovalByDeptLevel(?, ?)", [$deptId, $approvalLevel]);
    }
}
