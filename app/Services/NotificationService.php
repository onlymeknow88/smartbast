<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\BeritaAcara;
use App\Models\MasterMatrixApproval;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service untuk menangani notifikasi approval
 */
class NotificationService
{
    /**
     * Get Power Automate URL from settings
     */
    private function getPowerAutomateUrl(): string
    {
        return setting('power_automate_approval');
    }

    /**
     * Update rejection status
     * Based on updateApprovalStatusReject from UpdateWfsController
     */
    public function updateRejectionStatus(
        BaApp $baApps,
        BeritaAcara $beritaAcara,
        string $comment = ''
    ): bool {
        try {
            $baApps->update(['ApprovalStatus' => 'Reject']);
            $beritaAcara->update([
                'DocStatus' => 'NotCompleted',
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Rejection status update failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send next approval notification
     */
    public function sendNextApprovalNotification(
        $nextApproval,
        Project $project,
        BeritaAcara $beritaAcara,
        $previousApproval
    ): bool {
        try {
            $startDate = Carbon::now()->format('Y-m-d H:i:s');

            $checkApprovalList = MasterMatrixApproval::getByProgressValue(100000)->first();

            $dbName = config('database.connections.mysql.database', env('DB_DATABASE', 'db_docapp'));
            $approvalList = DB::select("CALL `{$dbName}`.SP_GetApprovalByDeptLevel(?, ?)", [
                $project->DeptId,
                $checkApprovalList->Approval,
            ]);

            $dayLimitP1Notif = '';
            $dayLimitP2Notif = '';
            $dayLimitP3Notif = '';

            // Calculate day limit notifications based on approval list count
            if (count($approvalList) == 3) {
                $this->calculateDayLimitFor3Approvals($nextApproval, $approvalList, $dayLimitP1Notif, $dayLimitP2Notif, $dayLimitP3Notif);
            } elseif (count($approvalList) == 4) {
                $this->calculateDayLimitFor4Approvals($nextApproval, $approvalList, $dayLimitP1Notif, $dayLimitP2Notif, $dayLimitP3Notif);
            }

            // Trim any extra spaces
            $dayLimitP1Notif = trim($dayLimitP1Notif);
            $dayLimitP2Notif = trim($dayLimitP2Notif);
            $dayLimitP3Notif = trim($dayLimitP3Notif);

            $messageBody = $this->constructApprovalMessage($nextApproval, $beritaAcara, $project);
            $messageBodyEmail = $this->constructApprovalMessageHtml($nextApproval, $beritaAcara, $project);

            // Prepare data for sending approval notification
            $data = $this->prepareApprovalData($nextApproval, $beritaAcara, $project, $messageBody, $messageBodyEmail, $dayLimitP1Notif, $dayLimitP2Notif, $dayLimitP3Notif);

            if (count($approvalList) == 4 && $nextApproval->ApprovalLevel == 'Director' && $nextApproval->ApprovalType == 'FIRST RESPONSE') {
                $data['LastApproval'] = true;
            } elseif (count($approvalList) == 3 && $nextApproval->ApprovalLevel == 'Divhead' && $nextApproval->ApprovalType == 'FIRST RESPONSE') {
                $data['LastApproval'] = true;
            } elseif (count($approvalList) == 3 && $nextApproval->ApprovalLevel == 'Depthead' && $nextApproval->ApprovalType == 'FIRST RESPONSE') {
                $data['LastApproval'] = true;
            }

            // Update nextApproval with notification details
            $nextApprovalModel = BaAppWf::find($nextApproval->id);
            if ($nextApprovalModel) {
                $nextApprovalModel->update([
                    'DateSend' => $startDate,
                    'MsgBody' => $messageBody,
                    'MsgBodyEmail' => $messageBodyEmail,
                    'DayLimitP1Notif' => $dayLimitP1Notif,
                    'DayLimitP2Notif' => $dayLimitP2Notif,
                    'DayLimitP3Notif' => $dayLimitP3Notif,
                    'DayLimit' => 3,
                    'UpdatedBy' => 'SYS',
                ]);
            }

            // Send the approval notification
            if (! app()->environment('production')) {
                Log::info('Local Environment: Mocking success response for Power Automate approval notification (Service)', [
                    'url' => $this->getPowerAutomateUrl(),
                    'data' => $data,
                ]);
                $response = new \Illuminate\Http\Client\Response(
                    new \GuzzleHttp\Psr7\Response(200, [], json_encode(['status' => 'success']))
                );
            } else {
                $response = Http::post($this->getPowerAutomateUrl(), $data);
            }

            return true;

        } catch (\Exception $e) {
            Log::error('Next approval notification failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Calculate day limit notifications for 3 approvals
     */
    private function calculateDayLimitFor3Approvals($nextApproval, $approvalList, &$dayLimitP1Notif, &$dayLimitP2Notif, &$dayLimitP3Notif)
    {
        if ($nextApproval->ApprovalLevel == 'Depthead' && $nextApproval->ApprovalType == 'FIRST RESPONSE') {
            //divhead
            $dayLimitP1Notif = $approvalList[1]->EmailApproval;

            //divhead + depthead
            if (isset($approvalList[1]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval).'; ';
            }
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval).'; ';
            }

            // depthead +divhead + director
            if (isset($approvalList[1]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval).'; ';
            }
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval).'; ';
            }
        } elseif ($nextApproval->ApprovalLevel == 'Divhead' && $nextApproval->ApprovalType == 'FIRST RESPONSE') {
            //director
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP1Notif = $approvalList[2]->EmailApproval;
            }

            //divhead + director
            if (isset($approvalList[1]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval).'; ';
            }
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval).'; ';
            }

            // divhead + director + depthead
            if (isset($approvalList[1]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval).'; ';
            }
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval).'; ';
            }
        } elseif ($nextApproval->ApprovalLevel == 'Director' && $nextApproval->ApprovalType == 'FIRST RESPONSE') {
            //director
            $dayLimitP1Notif = $approvalList[2]->EmailApproval;

            //divhead + director
            if (isset($approvalList[1]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval).'; ';
            }
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval).'; ';
            }

            // divhead + director + depthead
            if (isset($approvalList[1]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval).'; ';
            }
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval).'; ';
            }
        }
    }

    /**
     * Calculate day limit notifications for 4 approvals
     */
    private function calculateDayLimitFor4Approvals($nextApproval, $approvalList, &$dayLimitP1Notif, &$dayLimitP2Notif, &$dayLimitP3Notif)
    {
        if ($nextApproval->ApprovalLevel == 'Checker' && $nextApproval->ApprovalType == 'CHECK') {
            //divhead
            $dayLimitP1Notif = $approvalList[1]->EmailApproval;

            //divhead + depthead
            if (isset($approvalList[1]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[1]->EmailApproval).'; ';
            }
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval).'; ';
            }

            // depthead +divhead + director
            if (isset($approvalList[1]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[1]->EmailApproval).'; ';
            }
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval).'; ';
            }
            if (isset($approvalList[3]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval).'; ';
            }
        } elseif ($nextApproval->ApprovalLevel == 'Depthead' && $nextApproval->ApprovalType == 'FIRST RESPONSE') {
            //divhead
            $dayLimitP1Notif = $approvalList[2]->EmailApproval;

            //divhead + depthead
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[2]->EmailApproval).'; ';
            }
            if (isset($approvalList[3]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval).'; ';
            }

            // depthead +divhead + director
            if (isset($approvalList[2]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[2]->EmailApproval).'; ';
            }
            if (isset($approvalList[3]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval).'; ';
            }
        } elseif ($nextApproval->ApprovalLevel == 'Divhead' && $nextApproval->ApprovalType == 'FIRST RESPONSE') {
            //director
            if (isset($approvalList[3]->EmailApproval)) {
                $dayLimitP1Notif .= trim($approvalList[3]->EmailApproval).'; ';
            }

            //divhead + director
            if (isset($approvalList[3]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval).'; ';
            }

            // director
            if (isset($approvalList[3]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval).'; ';
            }
        } elseif ($nextApproval->ApprovalLevel == 'Director' && $nextApproval->ApprovalType == 'FIRST RESPONSE') {
            //director
            if (isset($approvalList[3]->EmailApproval)) {
                $dayLimitP1Notif .= trim($approvalList[3]->EmailApproval).'; ';
            }

            //director
            if (isset($approvalList[3]->EmailApproval)) {
                $dayLimitP2Notif .= trim($approvalList[3]->EmailApproval).'; ';
            }

            // director
            if (isset($approvalList[3]->EmailApproval)) {
                $dayLimitP3Notif .= trim($approvalList[3]->EmailApproval).'; ';
            }
        }
    }

    /**
     * Construct approval message (plain text)
     */
    public function constructApprovalMessage(
        $nextApproval,
        BeritaAcara $beritaAcara,
        Project $project
    ): string {
        $listBappApproval = BaAppWf::where('ba_app_id', $nextApproval->ba_app_id)->get();

        $currency = $project->Currency ?? 'IDR';
        $currencyPrefix = str_starts_with(strtoupper((string) $currency), 'USD') ? '$' : 'Rp';
        $rawProgressValue = (float) $beritaAcara->ProgressValue;
        $rawProjectValue = (float) $project->ProjectValue;

        $nilaiTagihan = number_format($rawProgressValue, 0, ',', '.');
        $terbilangNilaiTagihan = convertCurrencyToWords($rawProgressValue, $currency);

        $nilaiPekerjaan = number_format($rawProjectValue, 0, ',', '.');
        $terbilangNilaPekerjaan = convertCurrencyToWords($rawProjectValue, $currency);

        // Construct the message body for the approval notification
        $message = "Mohon dapat dilakukan proses persetujuan {$beritaAcara->BAType} atas:\n\n".
            "Nama Pekerjaan: {$project->ProjectName}\n".
            "Nilai Pekerjaan: {$currencyPrefix} {$nilaiPekerjaan} ({$terbilangNilaPekerjaan})\n".
            "Progres: {$beritaAcara->WorkProgressPercent} %\n".
            "Nilai Tagihan: {$currencyPrefix} {$nilaiTagihan} ({$terbilangNilaiTagihan})\n".
            "Dokumen telah dilakukan verifikasi dan/atau persetujuan:\n\n".
            "| Name               | Approval            | Status | Tanggal |\n".
            "|--------------------|---------------------|--------|---------|\n";

        foreach ($listBappApproval as $approval) {
            $approvalLevelDescription = '';
            $approvalStatus = '';
            $approvalDate = $approval->ActionDate != null ? Carbon::parse($approval->ActionDate)->format('d-m-Y') : '';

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
                    $approvalLevelDescription = '';
                    break;
            }

            switch ($approval->Action) {
                case 'APP':
                    $approvalStatus = 'Approve';
                    break;
                case 'REJ':
                    $approvalStatus = 'Reject';
                    break;
            }

            // Append the approval details to the message body
            $message .= '| '.$approval->ApproverName.'| '.$approvalLevelDescription.' | '.$approvalStatus.' | '.$approvalDate." |\n";
        }

        return $message;
    }

    /**
     * Prepare approval data for notification
     */
    private function prepareApprovalData($nextApproval, BeritaAcara $beritaAcara, Project $project, string $messageBody, string $messageBodyEmail, string $dayLimitP1Notif, string $dayLimitP2Notif, string $dayLimitP3Notif): array
    {
        $baApp = BaApp::where('id', $nextApproval->ba_app_id)->first();

        //title
        $VendorName = $project->vendor?->VendorName ?? '';
        $baType = $beritaAcara->BAType;
        $DocNum = $beritaAcara->DocNum;
        $PONum = $project->getConcatenatedPONums();

        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        //attachment
        $attacment = Attachment::where('berita_acara_id', $beritaAcara->id)->where('AttchName', 'like', '%'.$modifiedString.'_AllAttachment.pdf'.'%')->first();

        // Prepare data for sending approval notification
        return [
            'Title' => $baType.' No.'.$DocNum.'PT '.$VendorName.' - PO '.$PONum,
            'StartDate' => Carbon::now()->format('Y-m-d H:i:s'),
            'ApprovalName' => 'BAST',
            'ApprovalType' => 'FIRST RESPONSE',
            'ApprovalId' => $nextApproval->ba_app_id,
            'WfId' => $nextApproval->id,
            'MsgBody' => $messageBody,
            'MsgBodyHtml' => $messageBodyEmail,
            'AttchmentPath' => '',
            'Attchment1Name' => '',
            'Approver' => $nextApproval->Approver,
            'UrlCallback' => rtrim(config('app.url'), '/') . '/api/updateWf',
            'CreatedBy' => $project->vendor?->Email ?? '',
            'DayLimit' => 3,
            'DayLimitP1Notif' => $dayLimitP1Notif,
            'DayLimitP2Notif' => $dayLimitP2Notif,
            'DayLimitP3Notif' => $dayLimitP3Notif,
            'LastApproval' => false,
            'Key' => setting('power_automate_notification_key'),
        ];
    }

    /**
     * Construct approval message (HTML)
     */
    public function constructApprovalMessageHtml(
        $nextApproval,
        BeritaAcara $beritaAcara,
        Project $project
    ): string {
        $listBappWfsApproval = BaAppWf::where('ba_app_id', $nextApproval->ba_app_id)->get();

        $ApprovalLevel = $nextApproval->ApprovalLevel;
        $namaPekerjaan = $project->ProjectName;
        $progres = $beritaAcara->WorkProgressPercent;
        $kumulatifProgres = $beritaAcara->WorkProgressPercent;
        $namaPengirim = $project->PICName;
        $jabatanPengirim = $project->PICPosition;
        $namaPerusahaan = $project->vendor?->VendorName ?? '';

        $currency = $project->Currency ?? 'IDR';
        $currencyPrefix = str_starts_with(strtoupper((string) $currency), 'USD') ? '$' : 'Rp';
        $rawProgressValue = (float) $beritaAcara->ProgressValue;
        $rawProjectValue = (float) $project->ProjectValue;

        $nilaiTagihan = number_format($rawProgressValue, 0, ',', '.');
        $terbilangNilaiTagihan = convertCurrencyToWords($rawProgressValue, $currency);

        $nilaiPekerjaan = number_format($rawProjectValue, 0, ',', '.');
        $terbilangNilaiPekerjaan = convertCurrencyToWords($rawProjectValue, $currency);

        $VendorName = $project->vendor?->VendorName ?? '';
        $baType = $beritaAcara->BAType;

        $messageBodyEmail = '
            <div><font color="#000000" style="">Dear Bapak/Ibu {approval_level},</font></div>
            <div><font color="#000000" style=""><br></font></div>
            <div><font color="#000000" style="">Mohon dapat dilakukan proses persetujuan BAPP atas:</font></div>
            <div><font color="#000000" style=""><br></font></div>
            <table>
                <tr>
                    <td>Nama Pekerjaan</td>
                    <td>:</td>
                    <td>{nama_pekerjaan}</td>
                </tr>
                <tr>
                    <td>Nilai Pekerjaan</td>
                    <td>:</td>
                    <td>'.$currencyPrefix.' {nilai_pekerjaan} ('.$terbilangNilaiPekerjaan.')</td>
                </tr>
                <tr>
                    <td>Nama Vendor</td>
                    <td>:</td>
                    <td>{vendor_name}</td>
                </tr>
                <tr>
                    <td>Progres</td>
                    <td>:</td>
                    <td>{progres} %</td>
                </tr>
                <tr>
                    <td>Nilai Tagihan</td>
                    <td>:</td>
                    <td>'.$currencyPrefix.' {nilai_tagihan} ('.$terbilangNilaiTagihan.')</td>
                </tr>
                <tr>
                    <td>Kumulatif Progres</td>
                    <td>:</td>
                    <td>{kumulatif_progres} %</td>
                </tr>
            </table>
            <div><font color="#000000" style=""><br></font></div>
            <div><font color="#000000" style="">Dokumen telah dilakukan verifikasi dan/atau persetujuan:</font></div>
            <div><font color="#000000" style=""><br></font></div>
            <div>
                <table style="width:100%" cellpadding="0" cellspacing="0">
                    <tr style="background-color:#e6f1fe">
                        <th align="center"
                    style="font-size: 13px; font-weight:bold;color: #000000;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">Name</th>
                        <th align="center"
                    style="font-size: 13px; font-weight:bold;color: #000000;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">Approval</th>
                        <th align="center"
                    style="font-size: 13px; font-weight:bold;color: #000000;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">Status</th>
                        <th align="center"
                    style="font-size: 13px; font-weight:bold;color: #000000;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">Tanggal</th>
                    </tr>';

        foreach ($listBappWfsApproval as $approval) {
            $approvalLevelDescription = '';
            $approvalStatus = '';
            $approvalDate = $approval->ActionDate != null ? \Carbon\Carbon::parse($approval->ActionDate)->format('d-m-Y') : '';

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
                    $approvalLevelDescription = 'Unknown Approval Level';
                    break;
            }

            switch ($approval->Action) {
                case 'APP':
                    $approvalStatus = 'Approve';
                    break;
                case 'REJ':
                    $approvalStatus = 'Reject';
                    break;
            }

            $messageBodyEmail .= '
                            <tr>
                                <td style="padding: 8px;">'.$approval->ApproverName.'</td>
                                <td style="padding: 8px;">'.$approvalLevelDescription.'</td>
                                <td style="padding: 8px;">'.$approvalStatus.'</td>
                                <td style="padding: 8px;">'.$approvalDate.'</td>
                            </tr>';
        }

        $messageBodyEmail .= '</table>
            </div>';

        $messageBodyEmail = str_replace(
            ['{ba_type}', '{approval_level}', '{nama_pekerjaan}', '{nilai_pekerjaan}', '{vendor_name}', '{progres}', '{nilai_tagihan}', '{kumulatif_progres}',  '{nama_pengirim}', '{jabatan_pengirim}', '{nama_perusahaan}'],
            [$baType, $ApprovalLevel, $namaPekerjaan, $nilaiPekerjaan, $VendorName, $progres, $nilaiTagihan, $kumulatifProgres, $namaPengirim, $jabatanPengirim, $namaPerusahaan],
            $messageBodyEmail
        );

        return $messageBodyEmail;
    }

    /**
     * Send rejection notification
     */
    public function sendRejectionNotification(
        BeritaAcara $beritaAcara,
        Project $project,
        ?string $comment,
        ?string $approverName
    ): bool {
        try {
            $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
            $url = setting('power_automate_email');

            $msgBody = "Mohon maaf, pengajuan BAST Anda (No. Dokumen: " . $beritaAcara->DocNum . ") telah ditolak oleh " . ($approverName ?? 'Approver') . ".\n\n";
            if ($comment) {
                $msgBody .= "Alasan Penolakan: " . $comment . "\n\n";
            }
            $msgBody .= "Silakan login ke aplikasi untuk melihat detail dokumen dan melakukan revisi jika diperlukan.";

            $msgBodyHtml = "
                <div>Dear Bapak/Ibu,</div>
                <div><br></div>
                <div>Mohon maaf, pengajuan BAST Anda dengan nomor dokumen <strong>" . htmlspecialchars($beritaAcara->DocNum) . "</strong> telah <strong>DITOLAK</strong> oleh <strong>" . htmlspecialchars($approverName ?? 'Approver') . "</strong>.</div>
                <div><br></div>";
            if ($comment) {
                $msgBodyHtml .= "<div><strong>Alasan Penolakan:</strong> " . htmlspecialchars($comment) . "</div><br>";
            }
            $msgBodyHtml .= "
                <div>Silakan login ke aplikasi untuk melihat detail dokumen dan melakukan revisi.</div>
                <div><br></div>
                <div>Terima kasih.</div>
            ";

            $sendTo = $project->vendor?->Email ?? '';
            $sendCC = $project->vendor?->EmailPIC ?? '';

            $data = [
                'Title' => 'REJECT: BAST ' . strtoupper($project->ProjectName) . ' - ' . strtoupper($modifiedString),
                'MsgBody' => $msgBody,
                'MsgBodyHtml' => $msgBodyHtml,
                'SendTo' => $sendTo,
                'SendCC' => $sendCC,
                'Key' => setting('power_automate_notification_key'),
            ];

            if (! app()->environment('production')) {
                Log::info('Local Environment: Mocking success response for Power Automate rejection email notification (Service)', [
                    'url' => $url,
                    'data' => $data,
                ]);
                $response = new \Illuminate\Http\Client\Response(
                    new \GuzzleHttp\Psr7\Response(200, [], json_encode(['status' => 'success']))
                );
            } else {
                $response = Http::post($url, $data);
            }

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('Rejection notification failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send final approval notification
     */
    public function sendFinalApprovalNotification(
        BeritaAcara $beritaAcara,
        Project $project,
        string $folderPath,
        string $filename,
        $baAppWfs
    ): bool {
        try {
            $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
            $url = setting('power_automate_email');

            // Generate HTML message body using email.notif view
            $msgBody = view('email.notif', [
                'project' => $project,
                'beritaAcara' => $beritaAcara,
                'baAppWfs' => $baAppWfs
            ])->render();

            $groupCC = [
                $project->vendor?->Email ?? '',
                isset($baAppWfs[0]) ? $baAppWfs[0]->Approver : ''
            ];
            $groupCC = array_filter($groupCC);
            $sendCC = implode(';', $groupCC);

            $sendTo = isset($baAppWfs[1]) ? $baAppWfs[1]->Approver : ($project->vendor?->Email ?? '');

            $data = [
                'Title' => 'BAST ' . strtoupper($project->ProjectName) . ' - ' . strtoupper($modifiedString),
                'AttchmentPath' => $folderPath,
                'AttchmentName' => $filename,
                'MsgBody' => $msgBody,
                'SendTo' => $sendTo,
                'SendCC' => $sendCC,
                'Key' => setting('power_automate_notification_key'),
            ];

            if (! app()->environment('production')) {
                Log::info('Local Environment: Mocking success response for Power Automate final email notification (Service)', [
                    'url' => $url,
                    'data' => $data,
                ]);
                $response = new \Illuminate\Http\Client\Response(
                    new \GuzzleHttp\Psr7\Response(200, [], json_encode(['status' => 'success']))
                );
            } else {
                $response = Http::post($url, $data);
            }

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('Final approval notification failed: ' . $e->getMessage());
            return false;
        }
    }
}
