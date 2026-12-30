<?php

namespace App\Http\Controllers\API;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\BeritaAcara;
use App\Models\MasterMatrixApproval;
use App\Models\Project;
use App\Traits\ModelLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;

class SendApprovalController extends Controller
{
    use ModelLog;

    public function sendReviewer(Request $request)
    {
        $id = $request->id;

        $beritaAcara = BeritaAcara::with(['project', 'beritaAcaraApp', 'beritaAcaraApp.baAppWfs'])->find($id);

        if (! $beritaAcara) {
            return ResponseFormatter::error('BeritaAcara not found', 404);
        }

        $project = $beritaAcara->project;

        if (! $project) {
            return ResponseFormatter::error('Project not found for this BeritaAcara', 404);
        }
        $reviewerEmails = $request->reviewer_emails
            ? explode(';', $request->reviewer_emails)
            : [];

        $currency = \App\Models\Currency::where('CursExchange', $project->Currency)->first();
        $progressValue = $currency
            ? $beritaAcara->ProgressValue / $currency->Value
            : $beritaAcara->ProgressValue;

        $checkApprovalList = MasterMatrixApproval::getByProgressValue($progressValue, $project->ProjectName)->first();

        $dbName = config('database.connections.mysql.database', env('DB_DATABASE', 'db_docapp'));
        $approvalList = DB::select("CALL `{$dbName}`.SP_GetApprovalByDeptLevel(?, ?)", [
            $project->DeptId,
            $checkApprovalList->Approval ?? 'DeptHead',
        ]);

        $checkerApprovals = array_filter($approvalList, function ($item) {
            return isset($item->AppLevel) && $item->AppLevel === 'Checker';
        });

        $checkerEmails = array_map(function ($item) {
            return $item->EmailApproval ?? null;
        }, $checkerApprovals);

        $checkerEmails = array_filter($checkerEmails);

        $checkerEmailsString = implode(';', $checkerEmails);

        // Gunakan reviewer_emails dari request jika ada, fallback ke checker dari SP
        $resolvedReviewerEmails = !empty($reviewerEmails)
            ? implode(';', $reviewerEmails)
            : $checkerEmailsString;

        $emailData = [
            'doc_num' => $beritaAcara->DocNum,
            'ba_type' => $beritaAcara->BAType,
            'project_name' => $project->ProjectName,
            'vendor_name' => $project->vendor?->VendorName ?? 'Unknown Vendor',
            'progress_value' => $beritaAcara->ProgressValue,
            'work_progress_percent' => $beritaAcara->WorkProgressPercent,
            'reviewer_emails' => $resolvedReviewerEmails,
            'reviewer_name' => $request->reviewer_name ?? '',
            'url' => rtrim(config('app.url'), '/') . '/detail-bast-check/' . $beritaAcara->id . '/' . $project->key_protect,
        ];

        $url = setting('power_automate_email');
        $msgBody = View::make('email.review_bapp_bast', [
            'emailData' => $emailData,
        ])->render();

        $data = [
            'Title' => 'Review Request for '.$beritaAcara->DocNum,
            'AttchmentPath' => '',
            'AttchmentName' => '',
            'MsgBody' => $msgBody,
            'SendTo' => $resolvedReviewerEmails ?: '',
            'SendCC' => '',
            'Key' => setting('power_automate_notification_key'), // Key for security
        ];

        if (! app()->environment('production')) {
            \Illuminate\Support\Facades\Log::info('SendApprovalController: skip review notification (non-production)', [
                'env' => app()->environment(),
                'berita_acara_id' => $beritaAcara->id,
                'doc_num' => $beritaAcara->DocNum,
                'reviewer_emails' => $resolvedReviewerEmails,
            ]);
        } else {
            try {
                $response = Http::post($url, $data);

                if ($response->successful()) {
                    \Illuminate\Support\Facades\Log::info('SendApprovalController: review notification sent successfully', [
                        'berita_acara_id' => $beritaAcara->id,
                        'doc_num' => $beritaAcara->DocNum,
                        'reviewer_emails' => $resolvedReviewerEmails,
                        'status' => $response->status(),
                    ]);
                } else {
                    \Illuminate\Support\Facades\Log::error('SendApprovalController: failed to send review notification to Power Automate', [
                        'berita_acara_id' => $beritaAcara->id,
                        'doc_num' => $beritaAcara->DocNum,
                        'reviewer_emails' => $resolvedReviewerEmails,
                        'url' => $url,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('SendApprovalController: exception while sending review notification', [
                    'berita_acara_id' => $beritaAcara->id,
                    'doc_num' => $beritaAcara->DocNum,
                    'reviewer_emails' => $resolvedReviewerEmails,
                    'url' => $url,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return ResponseFormatter::success($data, 'Success');
    }

    public function sendApproval(Request $request)
    {
        $id = $request->id;
        $key = $request->input('key') ?? $request->query('key');

        // Allow either JWT (internal) or signed link key (checker via email)
        $authUser = null;
        try {
            $authUser = \Tymon\JWTAuth\Facades\JWTAuth::parseToken()->authenticate();
        } catch (\Exception $e) {}
        if (!$authUser && !auth('api')->user() && !auth('vendor')->user() && !auth()->user()) {
            $tmpBa = BeritaAcara::with('project')->find($id);
            $expectedKey = $tmpBa?->project?->key_protect;
            if (!$expectedKey || !$key || !hash_equals((string)$expectedKey, (string)$key)) {
                return ResponseFormatter::error('Unauthorized: valid login or key_protect required', 401);
            }
        }

        $beritaAcara = BeritaAcara::with(['worksheetBa' => function ($query) {
            $query->select('berita_acara_id', DB::raw('GROUP_CONCAT(PONum SEPARATOR ", ") as concatenated_PONum'));
        }])->find($id);

        if (! $beritaAcara) {
            return;
        }

        $project = Project::with('projectPos')->where('id', $beritaAcara->project_id)->first();

        if (! $project) {
            // Handle the case where Project is not found
            return;
        }

        // Cek DocNum duplikat, jika ya tambahkan +1 dan update
        $isDuplicate = BeritaAcara::where('DocNum', $beritaAcara->DocNum)
            ->where('id', '!=', $beritaAcara->id)
            ->exists();
        if ($isDuplicate) {
            $lastDoc = BeritaAcara::where('project_id', $project->id)
                ->where('BAType', $beritaAcara->BAType)
                ->orderByDesc('id')
                ->first();
            if ($lastDoc) {
                preg_match('/'.preg_quote($beritaAcara->BAType, '/').'-(\d+)/', $lastDoc->DocNum, $matches);
                $lastNumber = isset($matches[1]) ? intval($matches[1]) : 1;
                $AutoNumberBAPP = $lastNumber + 1;
                $projectName = collect(explode(' ', $project->ProjectName))
                    ->map(function ($word) {
                        return substr($word, 0, 1);
                    })
                    ->implode('');
                $newDocNum = $project->Company.'/'.$beritaAcara->BAType.'-'.$AutoNumberBAPP.'/'.strtoupper($project->Abbreviation).'/'.strtoupper($projectName).'/'.date('m').'/'.date('y');
                $beritaAcara->DocNum = $newDocNum;
                $beritaAcara->save();
            }
        }

        $baApp = BaApp::where('berita_acara_id', $beritaAcara->id)->first();

        if (! $baApp) {
            return ResponseFormatter::error('BaApp not found', 404);
        }

        // Ambil semua workflow terurut untuk evaluasi urutan persetujuan
        $allBaAppWfs = BaAppWf::where('ba_app_id', $baApp->id)->orderby('id', 'asc')->get();

        if ($allBaAppWfs->isEmpty()) {
            return ResponseFormatter::error('No approval workflow found', 404);
        }

        // Cari level approval aktif pertama yang belum selesai (Action !== 'APP')
        $activeWf = $allBaAppWfs->first(fn ($wf) => $wf->Action !== 'APP');

        if (! $activeWf) {
            return ResponseFormatter::error('All approval workflows have already been completed', 400);
        }

        // Jika level approval aktif saat ini sudah 'ONP', jangan melompati ke level berikutnya
        if ($activeWf->Action === 'ONP' && ! $request->boolean('allow_resend', false)) {
            return ResponseFormatter::error(
                'Current approval level (' . $activeWf->ApprovalLevel . ') is already in progress.',
                409
            );
        }

        $firstIdBaAppWfs = $activeWf;
        $baAppWfs = $allBaAppWfs->filter(fn ($wf) => $wf->id >= $activeWf->id && $wf->Action !== 'APP')->values();

$url = setting('power_automate_approval');

        $currency = \App\Models\Currency::where('CursExchange', $project->Currency)->first();
        $progressValue = $currency
            ? $beritaAcara->ProgressValue / $currency->Value
            : $beritaAcara->ProgressValue;

        $checkApprovalList = MasterMatrixApproval::getByProgressValue(100000, $project->ProjectName)->first();

        $dbName = config('database.connections.mysql.database', env('DB_DATABASE', 'db_docapp'));
        $approvalList = DB::select("CALL `{$dbName}`.SP_GetApprovalByDeptLevel(?, ?)", [
            $project->DeptId,
            $checkApprovalList->Approval ?? 'DeptHead',
        ]);

        // dd($approvalList);

        $dayLimitP1Notif = '';
        $dayLimitP2Notif = '';
        $dayLimitP3Notif = '';

        // Index SP: [0]=Checker, [1]=Depthead, [2]=Checker(opsional), [3]=Divhead, [4]=Director
        // Untuk count==5: Depthead=[1], Divhead=[3], Director=[4]
        // Untuk count<=4: Depthead=[1], Divhead=[2], Director=[3]
        $idxDepthead = 1;
        $idxDivhead  = count($approvalList) == 5 ? 3 : 2;
        $idxDirector = count($approvalList) == 5 ? 4 : 3;

        if (isset($approvalList[$idxDepthead]->EmailApproval)) {
            $dayLimitP1Notif = $approvalList[$idxDepthead]->EmailApproval;
        }

        if (isset($approvalList[$idxDepthead]->EmailApproval)) {
            $dayLimitP2Notif .= trim($approvalList[$idxDepthead]->EmailApproval) . '; ';
        }
        if (isset($approvalList[$idxDivhead]->EmailApproval)) {
            $dayLimitP2Notif .= trim($approvalList[$idxDivhead]->EmailApproval) . '; ';
        }

        if (isset($approvalList[$idxDepthead]->EmailApproval)) {
            $dayLimitP3Notif .= trim($approvalList[$idxDepthead]->EmailApproval) . '; ';
        }
        if (isset($approvalList[$idxDivhead]->EmailApproval)) {
            $dayLimitP3Notif .= trim($approvalList[$idxDivhead]->EmailApproval) . '; ';
        }
        if (isset($approvalList[$idxDirector]->EmailApproval)) {
            $dayLimitP3Notif .= trim($approvalList[$idxDirector]->EmailApproval) . '; ';
        }

        // Trim any extra spaces
        $dayLimitP1Notif = trim($dayLimitP1Notif);
        $dayLimitP2Notif = trim($dayLimitP2Notif);
        $dayLimitP3Notif = trim($dayLimitP3Notif);

        //start date
        $startDate = Carbon::now()->format('Y-m-d H:i:s');

        // dd($dayLimitP1Notif, $dayLimitP2Notif, $dayLimitP3Notif);

        $messageBody = $this->messageBody($baApp, $allBaAppWfs, $project, $beritaAcara);
        $messageBodyEmail = $this->messageBodyEmail($baApp, $allBaAppWfs, $project, $beritaAcara);

        if ($firstIdBaAppWfs->ApprovalLevel == 'Checker' && $firstIdBaAppWfs->ApprovalType == 'CHECK') {
            //update messagebody
            $mid = $firstIdBaAppWfs->id;
            // dd($mid);
            $mBaAppWfs = BaAppWf::find($mid);
            $mBaAppWfs->DateSend = $startDate;
            $mBaAppWfs->MsgBody = $messageBody;
            $mBaAppWfs->MsgBodyEmail = $messageBodyEmail;
            $mBaAppWfs->DayLimitP1Notif = $dayLimitP1Notif;
            $mBaAppWfs->DayLimitP2Notif = $dayLimitP2Notif;
            $mBaAppWfs->DayLimitP3Notif = $dayLimitP3Notif;
            $mBaAppWfs->DayLimit = 3;
            $mBaAppWfs->UpdatedBy = 'SYS';
            $mBaAppWfs->save();
        }

        $VendorName = $project->vendor?->VendorName ?? 'Unknown Vendor';
        $baType = $beritaAcara->BAType;
        $DocNum = $beritaAcara->DocNum;
        $PONum = $beritaAcara->project->getConcatenatedPONums();
        $createdBy = $project->vendor?->Email ?? '';
        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        //attachment
        $attacment = Attachment::where('berita_acara_id', $beritaAcara->id)->where('AttchName', 'like', '%'.$modifiedString.'_AllAttachment.pdf'.'%')->first();

        $data = [
            'Title' => $baType.' No.'.$DocNum.'PT '.$VendorName.' - PO '.$PONum,
            'StartDate' => $startDate,
            'ApprovalName' => 'BAST',
            'ApprovalType' => $baAppWfs[0]->ApprovalLevel == 'Checker' ? 'CHECK' : 'FIRST RESPONSE',
            'ApprovalId' => $baApp->id,
            'WfId' => $baAppWfs[0]->id,
            'AttchmentPath' => $baApp ? 'AppDigDat/'.$baApp->AttachmentPath.'/'.$baApp->AttachmentName : '',
            'Attchment1Name' => $attacment?->AttchName ?? '',
            'Approver' => $baAppWfs[0]->Approver,
            'MsgBody' => $messageBody,
            'MsgBodyHtml' => $messageBodyEmail,
            'ApprovalHistory' => '',
            'UrlCallback' => rtrim(config('app.url'), '/') . '/api/updateWf',
            'CreatedBy' => $createdBy,
            'DayLimit' => 3,
            'DayLimitP1Notif' => $dayLimitP1Notif,
            'DayLimitP2Notif' => $dayLimitP2Notif,
            'DayLimitP3Notif' => $dayLimitP3Notif,
            'LastApproval' => $baAppWfs->count() === 1, // true jika hanya 1 approver tersisa (final)
            'Key' => setting('power_automate_notification_key'),
        ];

        if (! app()->environment('production')) {
            \Illuminate\Support\Facades\Log::info('SendApprovalController: skip approval notification (non-production)', [
                'env' => app()->environment(),
                'ba_app_id' => $baApp->id,
                'wf_id' => $baAppWfs[0]->id,
                'approver' => $data['Approver'],
            ]);

            return ResponseFormatter::success($data, 'Success (non-production, skipped)');
        }

        $response = Http::post($url, $data);
        if ($response->successful()) {
            \Illuminate\Support\Facades\Log::info('SendApprovalController: approval notification sent successfully', [
                'ba_app_id' => $baApp->id,
                'wf_id' => $baAppWfs[0]->id,
                'approver' => $data['Approver'],
                'status' => $response->status(),
            ]);
        } else {
            \Illuminate\Support\Facades\Log::error('SendApprovalController: failed to send approval notification to Power Automate', [
                'ba_app_id' => $baApp->id,
                'wf_id' => $baAppWfs[0]->id,
                'approver' => $data['Approver'],
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }

        return ResponseFormatter::success($data, 'Success');
    }

    private function messageBody($baApp, $baAppWfs, $project, $beritaAcara)
    {
        $approvalLevelDescription = '';

        $currency = $project->Currency ?? 'IDR';
        $currencyPrefix = str_starts_with(strtoupper((string) $currency), 'USD') ? '$' : 'Rp';
        $rawProgressValue = (float) $beritaAcara->ProgressValue;
        $rawProjectValue = (float) $project->ProjectValue;

        $nilaiTagihan = number_format($rawProgressValue, 0, ',', '.');
        $terbilangNilaiTagihan = convertCurrencyToWords($rawProgressValue, $currency);

        $nilaiPekerjaan = number_format($rawProjectValue, 0, ',', '.');
        $terbilangNilaPekerjaan = convertCurrencyToWords($rawProjectValue, $currency);

        $messageBody = "Mohon dapat dilakukan proses persetujuan {ba_type} atas:\n\n";
        $messageBody .= "Nama Pekerjaan : {nama_pekerjaan}\n";
        $messageBody .= "Nilai Pekerjaan : {$currencyPrefix} {nilai_pekerjaan} ({$terbilangNilaPekerjaan})\n";
        $messageBody .= "Progres :  {progres} % \n";
        $messageBody .= "Contrac Period : {Execution_start} - {Execution_end}\n";
        $messageBody .= "Masa Berlaku Jaminan Uang Muka : {dp_validation_start} - {dp_validation_end}\n";
        $messageBody .= "Masa Berlaku Jaminan Pelaksanaan : {validation_date_start} - {validation_date_end}\n";
        $messageBody .= "Nilai Tagihan :  {$currencyPrefix} {nilai_tagihan} ({$terbilangNilaiTagihan})\n";

        $messageBody .= "Dokumen telah dilakukan verifikasi dan/atau persetujuan:\n\n";
        $messageBody .= "| Approval            | Status | Tanggal |\n";
        $messageBody .= "|---------------------|--------|---------|\n";

        foreach ($baAppWfs as $approval) {
            $approvalDate = $approval->ActionDate != null ? date('d-m-Y', strtotime($approval->ActionDate)) : '-';
            switch ($approval->ApprovalLevel) {
                case 'Checker':
                    $approvalLevelDescription = 'Reviewer';
                    break;
                case 'Depthead':
                    $approvalLevelDescription = 'Department Head';
                    break;
                case 'Divhead':
                    $approvalLevelDescription = 'Division Head';
                    break;
                case 'Director':
                    $approvalLevelDescription = 'Director';
                    break;
                default:
                    $approvalLevelDescription = $approval->ApprovalLevel ?? '-';
                    break;
            }

            $actionLabel = match($approval->Action) {
                'APP' => 'Approved',
                'REJ' => 'Rejected',
                'ONP' => 'On Progress',
                default => 'Pending',
            };

            // Append the approval details to the message body
            $messageBody .= '| '.$approvalLevelDescription.' | '.$actionLabel.' | '.$approvalDate." |\n";
        }

        $messageBody .= '[Click this for detail information BAST/BAPP]('.rtrim(config('app.url'), '/').'/detail-bast/'.$beritaAcara->id.'/'.$project->key_protect.')';

        $ApprovalLevel = $baAppWfs[0]->ApprovalLevel;
        $namaPekerjaan = $project->ProjectName;
        $progres = $beritaAcara->WorkProgressPercent;
        $kumulatifProgres = $beritaAcara->WorkProgressPercent;
        $namaPengirim = $project->PICName;
        $jabatanPengirim = $project->PICPosition;
        $namaPerusahaan = $project->vendor?->VendorName ?? 'Unknown Vendor';
        $createdBy = $project->vendor?->Email ?? '';

        //validty
        $dpValidationStart = Carbon::parse($project->DpValidityPeriodStart)->format('d-M-Y');
        $dpValidationEnd = Carbon::parse($project->DpValidityPeriodEnd)->format('d-M-Y');
        $executionStart = Carbon::parse($project->ExecutionTimeStart)->format('d-M-Y');
        $executionEnd = Carbon::parse($project->ExecutionTimeEnd)->format('d-M-Y');
        $validationDateStart = Carbon::parse($project->ValidityPeriodGuaranteeStart)->format('d-M-Y');
        $validationDateEnd = Carbon::parse($project->ValidityPeriodGuaranteeEnd)->format('d-M-Y');

        //title
        $VendorName = $project->vendor?->VendorName ?? 'Unknown Vendor';
        $baType = $beritaAcara->BAType;

        // Replace placeholders with actual data
        $messageBody = str_replace(
            ['{Execution_start}', '{Execution_end}', '{dp_validation_start}', '{dp_validation_end}', '{validation_date_start}', '{validation_date_end}', '{ba_type}', '{approval_level}', '{nama_pekerjaan}', '{nilai_pekerjaan}', '{vendor_name}', '{progres}', '{nilai_tagihan}', '{kumulatif_progres}',  '{nama_pengirim}', '{jabatan_pengirim}', '{nama_perusahaan}'],
            [$executionStart, $executionEnd, $dpValidationStart, $dpValidationEnd, $validationDateStart, $validationDateEnd, $baType, $ApprovalLevel, $namaPekerjaan, $nilaiPekerjaan, $VendorName, $progres, $nilaiTagihan, $kumulatifProgres, $namaPengirim, $jabatanPengirim, $namaPerusahaan],
            $messageBody
        );

        return $messageBody;
    }

    private function messageBodyEmail($baApp, $baAppWfs, $project, $beritaAcara)
    {
        $approvalLevelDescription = '';

        $currency = $project->Currency ?? 'IDR';
        $currencyPrefix = str_starts_with(strtoupper((string) $currency), 'USD') ? '$' : 'Rp';
        $rawProgressValue = (float) $beritaAcara->ProgressValue;
        $rawProjectValue = (float) $project->ProjectValue;

        $nilaiTagihan = number_format($rawProgressValue, 0, ',', '.');
        $terbilangNilaiTagihan = convertCurrencyToWords($rawProgressValue, $currency);

        $nilaiPekerjaan = number_format($rawProjectValue, 0, ',', '.');
        $terbilangNilaPekerjaan = convertCurrencyToWords($rawProjectValue, $currency);

        $ApprovalLevel = $baAppWfs[0]->ApprovalLevel;
        $namaPekerjaan = $project->ProjectName;
        $progres = $beritaAcara->WorkProgressPercent;
        $kumulatifProgres = $beritaAcara->WorkProgressPercent;
        $namaPengirim = $project->PICName;
        $jabatanPengirim = $project->PICPosition;
        $namaPerusahaan = $project->vendor?->VendorName ?? 'Unknown Vendor';
        $createdBy = $project->vendor?->Email ?? '';

        //validty
        $dpValidationStart = Carbon::parse($project->DpValidityPeriodStart)->format('d-M-Y');
        $dpValidationEnd = Carbon::parse($project->DpValidityPeriodEnd)->format('d-M-Y');
        $executionStart = Carbon::parse($project->ExecutionTimeStart)->format('d-M-Y');
        $executionEnd = Carbon::parse($project->ExecutionTimeEnd)->format('d-M-Y');
        $validationDateStart = Carbon::parse($project->ValidityPeriodGuaranteeStart)->format('d-M-Y');
        $validationDateEnd = Carbon::parse($project->ValidityPeriodGuaranteeEnd)->format('d-M-Y');

        //title
        $VendorName = $project->vendor?->VendorName ?? 'Unknown Vendor';
        $baType = $beritaAcara->BAType;

        $messageBodyEmail = View::make('email.checker_message_body', [
            'terbilangNilaiTagihan' => $terbilangNilaiTagihan,
            'nilaiTagihan' => $nilaiTagihan,
            'terbilangNilaPekerjaan' => $terbilangNilaPekerjaan,
            'nilaiPekerjaan' => $nilaiPekerjaan,
            'ApprovalLevel' => $ApprovalLevel,
            'namaPekerjaan' => $namaPekerjaan,
            'progres' => $progres,
            'kumulatifProgres' => $kumulatifProgres,
            'namaPengirim' => $namaPengirim,
            'jabatanPengirim' => $jabatanPengirim,
            'namaPerusahaan' => $namaPerusahaan,
            'createdBy' => $createdBy,
            'dpValidationStart' => $dpValidationStart,
            'dpValidationEnd' => $dpValidationEnd,
            'executionStart' => $executionStart,
            'executionEnd' => $executionEnd,
            'validationDateStart' => $validationDateStart,
            'validationDateEnd' => $validationDateEnd,
            'baType' => $baType,
            'VendorName' => $VendorName,
            'baAppWfs' => $baAppWfs,
            'currencyPrefix' => $currencyPrefix,
        ]);

        return $messageBodyEmail->render();
    }

    public function sendRejectApproval(Request $request)
    {
        $id = $request->id;
        $comment = $request->comment ?? null;
        $approverName = $request->approver_name ?? 'SYS';
        $key = $request->input('key') ?? $request->query('key');
        $authUser = null;
        try {
            $authUser = \Tymon\JWTAuth\Facades\JWTAuth::parseToken()->authenticate();
        } catch (\Exception $e) {}
        if (!$authUser && !auth('api')->user() && !auth('vendor')->user() && !auth()->user()) {
            $tmpBa = BeritaAcara::with('project')->find($id);
            $expectedKey = $tmpBa?->project?->key_protect;
            if (!$expectedKey || !$key || !hash_equals((string)$expectedKey, (string)$key)) {
                return ResponseFormatter::error('Unauthorized: valid login or key_protect required', 401);
            }
        }

        // Ambil BeritaAcara dan BaApp
        $beritaAcara = BeritaAcara::with(['project', 'beritaAcaraApp'])->find($id);
        if (! $beritaAcara || ! $beritaAcara->beritaAcaraApp) {
           return ResponseFormatter::error('Data not found', 404);
        }

        // Ambil SATU BaAppWf untuk Checker yang belum action
        $baAppWf = BaAppWf::where('ba_app_id', $beritaAcara->beritaAcaraApp->id)
            ->where('ApprovalLevel', 'Checker')
            ->whereNull('Action')
            ->orderBy('id', 'asc')
            ->first();

        if (! $baAppWf) {
           return ResponseFormatter::error('No pending Checker approval found', 404);
        }

        // Update langsung tanpa foreach
        $baAppWf->Action = 'REJ';
        $baAppWf->ActionDate = Carbon::now();
        $baAppWf->ApproverName = $approverName;
        $baAppWf->Comment = $comment;
        $baAppWf->UpdatedBy = 'SYS';
        $baAppWf->save();

        // Update status di BaApp jika perlu
        $beritaAcara->beritaAcaraApp->ApprovalStatus = 'Rejected';
        $beritaAcara->beritaAcaraApp->save();

        // Optional: Update status di BeritaAcara
        $beritaAcara->DocStatus = 'Rejected';
        $beritaAcara->save();

        return ResponseFormatter::success('Checker approval rejected successfully');
    }
}
